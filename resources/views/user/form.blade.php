@extends('layout')

@section('content')
<h3>{{ $item->exists ? 'Edit' : 'Tambah' }} nasabah atau pengguna</h3>
<form method="POST" action="{{ $item->exists ? route('user.update', $item) : route('user.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <label class="form-label">Nama</label>
    <input type="text" name="nama" class="form-control mb-3" value="{{ old('nama', $item->nama) }}">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control mb-3" value="{{ old('email', $item->email) }}">
    <label class="form-label">Password (wajib untuk admin; saat edit kosongkan jika tidak diganti)</label>
    <input type="password" name="password" class="form-control mb-3">
    <label class="form-label">No. HP</label>
    <input type="text" name="no_hp" class="form-control mb-3" value="{{ old('no_hp', $item->no_hp) }}">
    <label class="form-label">Alamat</label>
    <input type="text" name="alamat" class="form-control mb-3" value="{{ old('alamat', $item->alamat) }}">
    <label class="form-label">Role</label>
    <select name="role" class="form-select mb-3">
        @foreach (['admin', 'nasabah'] as $r)
            <option value="{{ $r }}" @selected(old('role', $item->role) === $r)>{{ ucfirst($r) }}</option>
        @endforeach
    </select>
    <button class="btn btn-success">Simpan</button>
    <a href="{{ route('user.index') }}" class="btn btn-secondary">Batal</a>
</form>
@endsection
