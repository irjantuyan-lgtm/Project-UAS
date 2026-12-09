@extends('layout')

@section('title', 'Produk')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <div class="text-success fw-semibold small text-uppercase mb-1">Katalog</div>
        <h1 class="h3 fw-bold mb-1">Produk dan harga</h1>
        <p class="text-secondary mb-0">Kelola harga beli dan ketersediaan sampah.</p>
    </div>
    <a href="{{ route('produk.create') }}" class="btn btn-success">
        <span class="me-1" aria-hidden="true">+</span> Tambah produk
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="h6 fw-semibold mb-0">Daftar produk</h2>
        <span class="badge text-bg-success rounded-pill">{{ $data->count() }} produk</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" scope="col">Nama produk</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Harga / kg</th>
                    <th scope="col">Stok</th>
                    <th class="text-end pe-4" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $item->nama_produk }}</td>
                        <td><span class="badge text-bg-light border">{{ $item->kategori?->nama_kategori ?? 'Tanpa kategori' }}</span></td>
                        <td>Rp {{ number_format($item->harga_per_kg, 0, ',', '.') }}</td>
                        <td>{{ number_format((float) $item->stok_kg, 2, ',', '.') }} kg</td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('produk.edit', $item) }}" class="btn btn-sm btn-outline-success">Edit</a>
                                <form action="{{ route('produk.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">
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
                            <div class="fw-semibold">Belum ada produk</div>
                            <div class="text-secondary small mt-1">Tambahkan produk untuk mengatur harga dan stok.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
