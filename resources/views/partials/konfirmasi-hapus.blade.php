{{-- Dialog konfirmasi hapus yang menyebut nama record secara eksplisit --}}
<form method="POST" action="{{ $aksi }}" class="inline"
      onsubmit="return confirm('Hapus {{ addslashes($nama) }}? Data dipindahkan ke Data Terhapus dan dapat dipulihkan oleh Superadmin.')">
    @csrf @method('DELETE')
    <button type="submit" class="text-red-700 hover:underline text-[13px] font-medium">Hapus</button>
</form>
