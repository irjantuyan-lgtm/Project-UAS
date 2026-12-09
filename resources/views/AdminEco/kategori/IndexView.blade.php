@extends('layout')

@section('title', 'Kategori')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <div class="text-success fw-semibold small text-uppercase mb-1">Katalog</div>
        <h1 class="h3 fw-bold mb-1">Kategori sampah</h1>
        <p class="text-secondary mb-0">Atur jenis sampah yang diterima EcoWaste.</p>
    </div>
    <a href="{{ route('kategori.create') }}" class="btn btn-success">
        <span class="me-1" aria-hidden="true">+</span> Tambah kategori
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="h6 fw-semibold mb-0">Daftar kategori</h2>
        <span class="badge text-bg-success rounded-pill">{{ $data->count() }} kategori</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" scope="col">Jenis sampah</th>
                    <th scope="col">Deskripsi</th>
                    <th class="text-end pe-4" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $item->nama_kategori }}</td>
                        <td class="text-secondary">{{ $item->deskripsi ?: '—' }}</td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('kategori.edit', $item) }}" class="btn btn-sm btn-outline-success">Edit</a>
                                <form action="{{ route('kategori.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center py-5">
                            <div class="fw-semibold">Belum ada kategori</div>
                            <div class="text-secondary small mt-1">Tambahkan kategori pertama untuk mulai mengelola produk.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
