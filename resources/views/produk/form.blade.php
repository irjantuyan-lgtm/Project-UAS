@extends('layout')

@section('content')
<h3>{{ $item->exists ? 'Edit' : 'Tambah' }} sampah</h3>
<form method="POST" action="{{ $item->exists ? route('produk.update', $item) : route('produk.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <label class="form-label">Jenis sampah</label>
    <select name="kategori_id" class="form-select mb-3">
        @foreach ($kategori as $k)
            <option value="{{ $k->id }}" @selected(old('kategori_id', $item->kategori_id) == $k->id)>{{ $k->nama_kategori }}</option>
        @endforeach
    </select>
    <label class="form-label">Nama sampah (mis. botol PET, kardus)</label>
    <input type="text" name="nama_produk" class="form-control mb-3" value="{{ old('nama_produk', $item->nama_produk) }}">
    <label class="form-label">Harga per kg (Rp)</label>
    <input type="number" name="harga_per_kg" class="form-control mb-3" value="{{ old('harga_per_kg', $item->harga_per_kg) }}">
    <label class="form-label">Stok (kg)</label>
    <input type="number" step="0.01" name="stok_kg" class="form-control mb-3" value="{{ old('stok_kg', $item->stok_kg ?? 0) }}">
    <button class="btn btn-success">Simpan</button>
    <a href="{{ route('produk.index') }}" class="btn btn-secondary">Batal</a>
</form>
@endsection
