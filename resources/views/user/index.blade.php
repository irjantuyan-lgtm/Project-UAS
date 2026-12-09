@extends('layout')

@section('content')
<h3>Data nasabah dan pengguna</h3>
<a href="{{ route('user.create') }}" class="btn btn-success mb-3">Tambah</a>
<table class="table table-bordered">
    <tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Role</th><th>Aksi</th></tr>
    @forelse ($data as $item)
    <tr>
        <td>{{ $item->nama }}</td><td>{{ $item->email }}</td><td>{{ $item->no_hp }}</td><td>{{ $item->role }}</td>
        <td>
            <a href="{{ route('user.edit', $item) }}" class="btn btn-sm btn-warning">Edit</a>
            <form action="{{ route('user.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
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
