<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | EcoWaste Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --eco-green: #198754;
            --eco-dark: #123c2d;
        }

        body {
            min-height: 100vh;
        }

        .brand-mark {
            display: inline-grid;
            width: 2rem;
            height: 2rem;
            place-items: center;
            border-radius: .65rem;
            background: rgba(255, 255, 255, .16);
            font-weight: 700;
        }

        .navbar .nav-link {
            border-radius: .5rem;
            color: rgba(255, 255, 255, .78);
            padding-inline: .85rem;
        }

        .navbar .nav-link:hover,
        .navbar .nav-link.active {
            background: rgba(255, 255, 255, .14);
            color: #fff;
        }

        .page-content {
            min-height: calc(100vh - 9rem);
        }

        .card {
            --bs-card-border-color: #e8eee9;
        }
    </style>
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="{{ route('user.index') }}">
            <span class="brand-mark">E</span>
            <span>EcoWaste <small class="d-block fw-normal text-white-50" style="font-size: .68rem; letter-spacing: .12em;">ADMIN PANEL</small></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavigation" aria-controls="adminNavigation" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavigation">
            <div class="navbar-nav me-auto mt-3 mt-lg-0">
                <a class="nav-link {{ request()->routeIs('user.*') ? 'active' : '' }}" href="{{ route('user.index') }}">Pengguna</a>
                <a class="nav-link {{ request()->routeIs('kategori.*') ? 'active' : '' }}" href="{{ route('kategori.index') }}">Kategori</a>
                <a class="nav-link {{ request()->routeIs('produk.*') ? 'active' : '' }}" href="{{ route('produk.index') }}">Produk</a>
            </div>
            <div class="d-flex align-items-center gap-3 py-3 py-lg-0">
                <span class="text-white small">{{ session('admin_nama') }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="btn btn-sm btn-outline-light">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>
<main class="container page-content py-4 py-lg-5">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger shadow-sm" role="alert">
            <div class="fw-semibold mb-1">Periksa kembali data yang dimasukkan:</div>
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    @yield('content')
</main>
<footer class="border-top bg-white py-3">
    <div class="container d-flex flex-column flex-sm-row justify-content-between gap-1 text-secondary small">
        <span>EcoWaste Admin</span>
        <span>Kelola data dan operasional dengan mudah.</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
