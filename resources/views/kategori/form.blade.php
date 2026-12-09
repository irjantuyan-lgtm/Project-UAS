@extends('layout')

@section('content')
<h3>{{ $item->exists ? 'Edit' : 'Tambah' }} jenis sampah</h3>
<form method="POST" action="{{ $item->exists ? route('kategori.update', $item) : route('kategori.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <label class="form-label">Nama jenis sampah (mis. plastik, kertas, logam)</label>
    <input type="text" name="nama_kategori" class="form-control mb-3" value="{{ old('nama_kategori', $item->nama_kategori) }}">
    <label class="form-label">Deskripsi</label>
    <input type="text" name="deskripsi" class="form-control mb-3" value="{{ old('deskripsi', $item->deskripsi) }}">
    <button class="btn btn-success">Simpan</button>
    <a href="{{ route('kategori.index') }}" class="btn btn-secondary">Batal</a>
</form>
@endsection
