@extends('layout')

@section('title', $item->exists ? 'Edit Produk' : 'Tambah Produk')

@section('content')
<div class="mb-4">
    <a href="{{ route('produk.index') }}" class="link-success text-decoration-none small">&larr; Kembali ke produk</a>
    <h1 class="h3 fw-bold mt-2 mb-1">{{ $item->exists ? 'Edit produk' : 'Tambah produk' }}</h1>
    <p class="text-secondary mb-0">Atur kategori, harga, dan stok produk.</p>
</div>

<div class="card shadow-sm">
    <div class="card-body p-4">
        @if ($kategori->isEmpty())
            <div class="alert alert-warning">
                Belum ada kategori. <a href="{{ route('kategori.create') }}" class="alert-link">Tambahkan kategori terlebih dahulu</a>.
            </div>
        @endif
        <form method="POST" action="{{ $item->exists ? route('produk.update', $item) : route('produk.store') }}">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif
            <div class="mb-3">
                <label for="kategori_id" class="form-label fw-medium">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="form-select @error('kategori_id') is-invalid @enderror" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected((string) old('kategori_id', $item->kategori_id) === (string) $k->id)>{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
                @error('kategori_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="nama_produk" class="form-label fw-medium">Nama produk</label>
                <input id="nama_produk" type="text" name="nama_produk" class="form-control @error('nama_produk') is-invalid @enderror" value="{{ old('nama_produk', $item->nama_produk) }}" placeholder="Contoh: Botol PET" maxlength="100" required>
                @error('nama_produk') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="harga_per_kg" class="form-label fw-medium">Harga per kg</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input id="harga_per_kg" type="number" name="harga_per_kg" class="form-control @error('harga_per_kg') is-invalid @enderror" value="{{ old('harga_per_kg', $item->harga_per_kg) }}" min="0" step="1" required>
                        @error('harga_per_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="stok_kg" class="form-label fw-medium">Stok (kg)</label>
                    <div class="input-group">
                        <input id="stok_kg" type="number" name="stok_kg" class="form-control @error('stok_kg') is-invalid @enderror" value="{{ old('stok_kg', $item->stok_kg ?? 0) }}" min="0" step="0.01" required>
                        <span class="input-group-text">kg</span>
                        @error('stok_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button class="btn btn-success">{{ $item->exists ? 'Simpan perubahan' : 'Simpan produk' }}</button>
                <a href="{{ route('produk.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
