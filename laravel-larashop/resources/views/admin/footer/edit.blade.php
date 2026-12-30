<x-layouts.admin title="Footer">
    <x-page-header title="Teks Footer" description="Tampil di bagian paling bawah semua halaman toko, segera setelah disimpan." />

    @error('version')
        @php
            // Nilai terbaru dari admin lain, supaya bisa dibandingkan dengan isian yang belum tersimpan.
            $latest = collect(['about' => 'Teks perkenalan', 'email' => 'Email', 'phone' => 'Telepon', 'hours' => 'Jam layanan'])
                ->filter(fn ($label, $field) => (string) old($field) !== (string) $footer[$field]);
        @endphp
        <div role="alert" class="max-w-2xl rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-600/20">
            <p class="font-semibold">{{ $message }}</p>
            @if ($latest->isNotEmpty())
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($latest as $field => $label)
                        <li>{{ $label }}: {{ $footer[$field] ?? '(kosong)' }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @enderror

    <form method="POST" action="{{ route('admin.footer.update') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ $version }}">

        <x-form.textarea name="about" label="Teks Perkenalan" :value="$footer['about']" rows="3" maxlength="300" required />
        <p class="text-sm text-slate-600">Kontak di bawah hanya tampil di toko jika diisi.</p>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-form.input name="email" type="email" label="Email" :value="$footer['email']" maxlength="100" />
            <x-form.input name="phone" type="tel" label="Telepon" :value="$footer['phone']" maxlength="20" />
        </div>
        <x-form.input name="hours" label="Jam Layanan" :value="$footer['hours']" placeholder="Senin sampai Jumat, 09.00 sampai 17.00" maxlength="100" />

        <div class="flex justify-end border-t border-slate-100 pt-5">
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
