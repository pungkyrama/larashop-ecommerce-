@props(['action', 'message' => 'Yakin ingin menghapus data ini?'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="icon-btn hover:bg-rose-50 hover:text-rose-700" title="Hapus" aria-label="Hapus">
        <i data-lucide="trash-2" class="size-4"></i>
    </button>
</form>
