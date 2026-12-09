@extends('layout')

@section('title', 'Pengguna')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <div class="text-success fw-semibold small text-uppercase mb-1">Manajemen akun</div>
        <h1 class="h3 fw-bold mb-1">Pengguna</h1>
        <p class="text-secondary mb-0">Kelola akun admin dan nasabah EcoWaste.</p>
    </div>
    <a href="{{ route('user.create') }}" class="btn btn-success">
        <span class="me-1" aria-hidden="true">+</span> Tambah pengguna
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="h6 fw-semibold mb-0">Daftar pengguna</h2>
        <span class="badge text-bg-success rounded-pill">{{ $data->count() }} akun</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">No. HP</th>
                    <th scope="col">Peran</th>
                    <th class="text-end pe-4" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $item->nama }}</td>
                        <td>{{ $item->email }}</td>
                        <td class="text-secondary">{{ $item->no_hp ?: '—' }}</td>
                        <td>
                            <span class="badge {{ $item->role === 'admin' ? 'text-bg-success' : 'text-bg-light border text-dark' }}">
                                {{ ucfirst($item->role) }}
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('user.edit', $item) }}" class="btn btn-sm btn-outline-success">Edit</a>
                                <form action="{{ route('user.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus akun ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="fw-semibold">Belum ada pengguna</div>
                            <div class="text-secondary small mt-1">Tambahkan akun untuk mulai mengelola pengguna.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
