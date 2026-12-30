<?php

use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->folder = storage_path('framework/testing/backups-'.Str::random(8));
    config(['shop.backup' => ['path' => $this->folder, 'keep_days' => 14, 'mysql_bin' => '']]);
});

afterEach(fn () => File::deleteDirectory($this->folder));

/**
 * Koneksi MySQL yang tidak pernah dibuka, dan mysqldump tiruan yang menulis isi berkasnya.
 */
function fakeMysqlDump(int $exitCode = 0): void
{
    config(['database.connections.backup' => ['driver' => 'mysql', 'host' => 'db.test', 'port' => 3306, 'database' => 'toko', 'username' => 'pemilik', 'password' => 'sandi-rahasia']]);
    DB::setDefaultConnection('backup');

    Process::fake(function (PendingProcess $process) use ($exitCode) {
        $target = Str::after(collect($process->command)->first(fn (string $part) => str_starts_with($part, '--result-file=')), '=');
        File::put($target, 'CREATE TABLE orders;');

        return Process::result(errorOutput: 'Access denied', exitCode: $exitCode);
    });
}

it('saves the database and the uploads in a folder named after the time', function () {
    fakeMysqlDump();
    $this->travelTo('2026-12-30 02:00:00');

    $this->artisan('shop:backup')->assertSuccessful();

    $backup = "{$this->folder}/20261230-020000";
    expect(gzdecode(File::get("{$backup}/database.sql.gz")))->toBe('CREATE TABLE orders;')
        ->and(collect(File::files($backup))->map->getFilename()->all())->toBe(['database.sql.gz', 'unggahan.zip']);
});

it('keeps the database password out of the command line', function () {
    fakeMysqlDump();

    $this->artisan('shop:backup')->assertSuccessful();

    Process::assertRan(fn (PendingProcess $process) => $process->environment === ['MYSQL_PWD' => 'sandi-rahasia']
        && ! str_contains(implode(' ', $process->command), 'sandi-rahasia'));
});

it('deletes only its own backups that are older than the limit', function () {
    fakeMysqlDump();
    $this->travelTo('2026-12-30 02:00:00');
    collect(['20261210-020000', '20261217-020000', 'catatan'])->each(fn (string $name) => File::ensureDirectoryExists("{$this->folder}/{$name}"));

    $this->artisan('shop:backup')->assertSuccessful();

    expect(collect(File::directories($this->folder))->map(fn (string $path) => basename($path))->sort()->values()->all())
        ->toBe(['20261217-020000', '20261230-020000', 'catatan']);
});

it('reports a failed dump, leaves nothing behind, and keeps the old backups', function () {
    Exceptions::fake();
    fakeMysqlDump(exitCode: 2);
    File::ensureDirectoryExists("{$this->folder}/20200101-020000");

    $this->artisan('shop:backup')->assertFailed();

    expect(File::directories($this->folder))->toHaveCount(1)
        ->and(File::isDirectory("{$this->folder}/20200101-020000"))->toBeTrue();
    Exceptions::assertReported(ProcessFailedException::class);
});

it('refuses a database other than MySQL', function () {
    Exceptions::fake();
    Process::fake();

    $this->artisan('shop:backup')->expectsOutputToContain('hanya untuk database MySQL')->assertFailed();

    Process::assertNothingRan();
});
