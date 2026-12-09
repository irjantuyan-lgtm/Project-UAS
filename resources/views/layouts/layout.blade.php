<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin EcoWaste</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-success mb-4">
    <div class="container justify-content-start gap-3">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('user.index') }}">
            <img src="{{ asset('images/logo-bank-sampah-hijau.png') }}" alt="Logo Bank Sampah Hijau" width="36" height="36" class="rounded bg-white object-fit-contain">
            <span>Admin EcoWaste</span>
        </a>
        <a class="nav-link text-white" href="{{ route('user.index') }}">Nasabah & pengguna</a>
        <a class="nav-link text-white" href="{{ route('kategori.index') }}">Jenis sampah</a>
        <a class="nav-link text-white" href="{{ route('produk.index') }}">Harga & stok</a>
        <form action="{{ route('logout') }}" method="POST" class="ms-auto">
            @csrf
            <span class="text-white me-2">{{ session('admin_nama') }}</span>
            <button class="btn btn-sm btn-light">Logout</button>
        </form>
    </div>
</nav>
<main class="container">
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if (session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
    @endif
    @yield('content')
</main>
</body>
</html>
