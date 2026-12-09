@extends('layout')

@section('title', $item->exists ? 'Edit Kategori' : 'Tambah Kategori')

@section('content')
<div class="mb-4">
    <a href="{{ route('kategori.index') }}" class="link-success text-decoration-none small">&larr; Kembali ke kategori</a>
    <h1 class="h3 fw-bold mt-2 mb-1">{{ $item->exists ? 'Edit kategori' : 'Tambah kategori' }}</h1>
    <p class="text-secondary mb-0">Lengkapi informasi jenis sampah di bawah ini.</p>
</div>

<div class="card shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="{{ $item->exists ? route('kategori.update', $item) : route('kategori.store') }}">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif
            <div class="mb-3">
                <label for="nama_kategori" class="form-label fw-medium">Nama kategori</label>
                <input id="nama_kategori" type="text" name="nama_kategori" class="form-control @error('nama_kategori') is-invalid @enderror" value="{{ old('nama_kategori', $item->nama_kategori) }}" placeholder="Contoh: Plastik" maxlength="100" required>
                @error('nama_kategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-4">
                <label for="deskripsi" class="form-label fw-medium">Deskripsi <span class="text-secondary fw-normal">(opsional)</span></label>
                <textarea id="deskripsi" name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="4" placeholder="Tambahkan keterangan kategori">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                @error('deskripsi') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button class="btn btn-success">{{ $item->exists ? 'Simpan perubahan' : 'Simpan kategori' }}</button>
                <a href="{{ route('kategori.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
