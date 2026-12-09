@extends('layout')

@section('title', $item->exists ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="mb-4">
    <a href="{{ route('user.index') }}" class="link-success text-decoration-none small">&larr; Kembali ke pengguna</a>
    <h1 class="h3 fw-bold mt-2 mb-1">{{ $item->exists ? 'Edit pengguna' : 'Tambah pengguna' }}</h1>
    <p class="text-secondary mb-0">Lengkapi informasi akun pengguna EcoWaste.</p>
</div>

<div class="card shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="{{ $item->exists ? route('user.update', $item) : route('user.store') }}">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama" class="form-label fw-medium">Nama lengkap</label>
                    <input id="nama" type="text" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $item->nama) }}" maxlength="100" required>
                    @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label fw-medium">Email</label>
                    <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $item->email) }}" maxlength="100" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label fw-medium">Kata sandi</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                    <div class="form-text">{{ $item->exists ? 'Kosongkan jika tidak ingin mengganti kata sandi.' : 'Minimal 8 karakter; wajib untuk akun admin.' }}</div>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="no_hp" class="form-label fw-medium">Nomor HP <span class="text-secondary fw-normal">(opsional)</span></label>
                    <input id="no_hp" type="text" name="no_hp" class="form-control @error('no_hp') is-invalid @enderror" value="{{ old('no_hp', $item->no_hp) }}" maxlength="20">
                    @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-8">
                    <label for="alamat" class="form-label fw-medium">Alamat <span class="text-secondary fw-normal">(opsional)</span></label>
                    <input id="alamat" type="text" name="alamat" class="form-control @error('alamat') is-invalid @enderror" value="{{ old('alamat', $item->alamat) }}" maxlength="255">
                    @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="role" class="form-label fw-medium">Peran</label>
                    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                        @foreach (['admin', 'nasabah'] as $role)
                            <option value="{{ $role }}" @selected(old('role', $item->role) === $role)>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                <button class="btn btn-success">{{ $item->exists ? 'Simpan perubahan' : 'Simpan pengguna' }}</button>
                <a href="{{ route('user.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
