<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 400px; margin-top: 12vh;">
    <div class="card shadow-sm"><div class="card-body">
        <h4 class="mb-3">Login admin EcoWaste</h4>
        @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control mb-3" value="{{ old('email') }}" autofocus>
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control mb-3">
            <button class="btn btn-success w-100">Masuk</button>
        </form>
    </div></div>
</div>
</body>
</html>
