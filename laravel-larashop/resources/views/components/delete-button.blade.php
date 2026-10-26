@props(['action', 'message' => 'Yakin ingin menghapus data ini?'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus">
        <i data-lucide="trash-2" class="size-4"></i>
    </button>
</form>
