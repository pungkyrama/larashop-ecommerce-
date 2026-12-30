<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;
use ZipArchive;

#[Signature('shop:backup {--verify : Pulihkan ke database sementara, lalu bandingkan isinya}')]
#[Description('Cadangkan database dan berkas unggahan, lalu hapus cadangan yang sudah lama')]
class BackupShop extends Command
{
    /**
     * Isinya berubah terus atau bisa dibuat ulang, jadi tidak ikut dibandingkan.
     */
    private const VOLATILE_TABLES = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'personal_access_tokens'];

    public function handle(): int
    {
        $folder = config('shop.backup.path').'/'.now()->format('Ymd-His');
        $unfinished = "{$folder}.belum-selesai";

        try {
            if (DB::connection()->getConfig('driver') !== 'mysql') {
                throw new RuntimeException('Perintah ini hanya untuk database MySQL.');
            }

            File::ensureDirectoryExists($unfinished, 0700);
            $this->dumpDatabase("{$unfinished}/database.sql.gz");
            $files = $this->zipUploads("{$unfinished}/unggahan.zip");

            if ($this->option('verify')) {
                $this->verify("{$unfinished}/database.sql.gz");
            }

            // Nama akhir baru dipakai setelah semuanya berhasil, jadi cadangan yang terputus tidak dikira utuh
            File::moveDirectory($unfinished, $folder);
        } catch (Throwable $e) {
            File::deleteDirectory($unfinished);
            report($e);
            $this->components->error("Cadangan gagal: {$e->getMessage()}");

            return self::FAILURE;
        }

        $removed = $this->removeOldBackups();
        $this->components->info("Cadangan tersimpan di {$folder} ({$files} berkas unggahan). {$removed} cadangan lama dihapus.");

        return self::SUCCESS;
    }

    private function dumpDatabase(string $target): void
    {
        $sql = "{$target}.tmp";

        $this->mysql('mysqldump', [
            '--single-transaction', '--routines', '--triggers', '--no-tablespaces', '--set-gtid-purged=OFF',
            "--result-file={$sql}",
            DB::connection()->getConfig('database'),
        ]);

        $input = fopen($sql, 'rb');
        $output = gzopen($target, 'wb6');
        stream_copy_to_stream($input, $output);
        fclose($input);
        gzclose($output);
        File::delete($sql);
    }

    /**
     * Foto toko dan berkas pribadi seperti bukti bayar. Folder "small" bisa dibuat ulang dengan photos:small.
     */
    private function zipUploads(string $target): int
    {
        $zip = new ZipArchive;

        if ($zip->open($target, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Berkas zip tidak bisa dibuat.');
        }

        $zip->addEmptyDir('public');

        foreach (['public', 'private'] as $disk) {
            $root = storage_path("app/{$disk}");

            foreach (File::isDirectory($root) ? File::allFiles($root) : [] as $file) {
                $path = str_replace('\\', '/', $file->getRelativePathname());

                if ($disk === 'private' || ! str_starts_with($path, 'small/')) {
                    $zip->addFile($file->getPathname(), "{$disk}/{$path}");
                }
            }
        }

        $files = $zip->numFiles - 1;

        if (! $zip->close()) {
            throw new RuntimeException('Berkas unggahan tidak bisa disimpan ke zip.');
        }

        return $files;
    }

    private function verify(string $dump): void
    {
        $original = DB::connection()->getConfig('database');
        $restored = "{$original}_uji_pulih";

        // Gagal jika database itu sudah ada, supaya tidak ada database lain yang tertimpa
        DB::statement("CREATE DATABASE `{$restored}`");

        try {
            $this->mysql('mysql', [$restored], fopen("compress.zlib://{$dump}", 'rb'));

            $tables = collect(DB::select('SHOW TABLES'))->map(fn (object $row) => array_values((array) $row)[0])->diff(self::VOLATILE_TABLES);
            $different = $tables->reject(fn (string $table) => $this->checksum($original, $table) === $this->checksum($restored, $table));

            if ($different->isNotEmpty()) {
                throw new RuntimeException('Isi hasil pemulihan berbeda di tabel: '.$different->implode(', ').'. Ulangi saat toko tidak sedang dipakai.');
            }

            $this->components->info("Cadangan bisa dipulihkan: {$tables->count()} tabel sama persis.");
        } finally {
            DB::statement("DROP DATABASE `{$restored}`");
        }
    }

    private function checksum(string $database, string $table): string
    {
        return (string) DB::selectOne("CHECKSUM TABLE `{$database}`.`{$table}`")->Checksum;
    }

    /**
     * Kata sandi dikirim lewat environment, jadi tidak terlihat di daftar proses.
     *
     * @param  resource|null  $input
     */
    private function mysql(string $program, array $arguments, $input = null): void
    {
        $database = DB::connection()->getConfig();
        $folder = config('shop.backup.mysql_bin');

        Process::env(['MYSQL_PWD' => (string) $database['password']])
            ->timeout(1800)
            ->input($input)
            ->run([
                $folder ? "{$folder}/{$program}" : $program,
                "--host={$database['host']}", "--port={$database['port']}", "--user={$database['username']}",
                ...$arguments,
            ])
            ->throw();
    }

    private function removeOldBackups(): int
    {
        $oldest = now()->subDays(config('shop.backup.keep_days'))->format('Ymd-His');

        return collect(File::directories(config('shop.backup.path')))
            ->filter(fn (string $folder) => preg_match('~^\d{8}-\d{6}$~', basename($folder)) && basename($folder) < $oldest)
            ->each(fn (string $folder) => File::deleteDirectory($folder))
            ->count();
    }
}
