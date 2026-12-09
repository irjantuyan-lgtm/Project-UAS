@extends('layout')

@section('content')
<h3>Data harga dan stok sampah</h3>
<a href="{{ route('produk.create') }}" class="btn btn-success mb-3">Tambah</a>
<table class="table table-bordered">
    <tr><th>Sampah</th><th>Jenis</th><th>Harga/kg</th><th>Stok (kg)</th><th>Aksi</th></tr>
    @forelse ($data as $item)
    <tr>
        <td>{{ $item->nama_produk }}</td><td>{{ $item->kategori->nama_kategori }}</td><td>{{ number_format($item->harga_per_kg, 0, ',', '.') }}</td><td>{{ $item->stok_kg + 0 }}</td>
        <td>
            <a href="{{ route('produk.edit', $item) }}" class="btn btn-sm btn-warning">Edit</a>
            <form action="{{ route('produk.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Hapus</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="5">Belum ada data.</td></tr>
    @endforelse
</table>
@endsection
