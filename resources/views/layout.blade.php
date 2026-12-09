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
        <span class="navbar-brand">Admin EcoWaste</span>
        <a class="nav-link text-white" href="{{ route('user.index') }}">Nasabah &amp; pengguna</a>
        <a class="nav-link text-white" href="{{ route('kategori.index') }}">Jenis sampah</a>
        <a class="nav-link text-white" href="{{ route('produk.index') }}">Harga &amp; stok</a>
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
        <div class="alert alert-danger">@foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach</div>
    @endif
    @yield('content')
</main>
</body>
</html>
