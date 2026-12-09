@extends('layout')

@section('content')
<h3>Data jenis sampah</h3>
<a href="{{ route('kategori.create') }}" class="btn btn-success mb-3">Tambah</a>
<table class="table table-bordered">
    <tr><th>Jenis sampah</th><th>Deskripsi</th><th>Aksi</th></tr>
    @forelse ($data as $item)
    <tr>
        <td>{{ $item->nama_kategori }}</td><td>{{ $item->deskripsi }}</td>
        <td>
            <a href="{{ route('kategori.edit', $item) }}" class="btn btn-sm btn-warning">Edit</a>
            <form action="{{ route('kategori.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Hapus</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="3">Belum ada data.</td></tr>
    @endforelse
</table>
@endsection
