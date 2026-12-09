<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | EcoWaste Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: radial-gradient(circle at top left, #d9f3e5, transparent 38%), #f4f7f5;
        }

        .login-card {
            max-width: 430px;
            border: 0;
            border-radius: 1.25rem;
        }

        .brand-mark {
            display: inline-grid;
            width: 3rem;
            height: 3rem;
            place-items: center;
            border-radius: 1rem;
            background: #198754;
            color: #fff;
            font-size: 1.35rem;
            font-weight: 700;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-5">
<main class="container">
    <div class="card login-card shadow-lg mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="brand-mark mb-3">E</span>
                <h1 class="h3 fw-bold mb-1">EcoWaste</h1>
                <p class="text-secondary mb-0">Masuk ke panel administrator</p>
            </div>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label fw-medium">Email</label>
                    <input id="email" type="email" name="email" class="form-control form-control-lg @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="username" required autofocus>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label fw-medium">Kata sandi</label>
                    <input id="password" type="password" name="password" class="form-control form-control-lg @error('password') is-invalid @enderror" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                </div>
                <button class="btn btn-success btn-lg w-100">Masuk</button>
            </form>
            <p class="text-center text-secondary small mt-4 mb-0">Akses khusus administrator EcoWaste</p>
        </div>
    </div>
</div>
</body>
</html>
