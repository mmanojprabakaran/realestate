<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Login — {{ setting('site_name', config('app.name')) }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/sanveen.css') }}?v=2" rel="stylesheet">
</head>
<body class="min-vh-100 d-flex align-items-center" style="background:linear-gradient(rgba(8,22,43,.88),rgba(8,22,43,.94)),url('{{ asset('images/demo/hero.jpg') }}') center/cover">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="s-card s-card-body p-4 p-lg-5 shadow-lg">
                <div class="text-center mb-4">
                    @if(setting('site_logo'))
                        <img src="{{ asset('storage/'.setting('site_logo')) }}" alt="Logo" style="height:86px;width:auto;object-fit:contain">
                    @else
                        <i class="bi bi-houses-fill text-accent fs-1"></i>
                    @endif
                    <h5 class="fw-800 mt-2 mb-0">{{ setting('site_name', config('app.name')) }}</h5>
                    <div class="text-muted small">Admin &amp; CRM portal</div>
                </div>
                @if(session('error'))<div class="alert alert-danger small">{{ session('error') }}</div>@endif
                @if(session('success'))<div class="alert alert-success small">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger small mb-3">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('admin.login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email or mobile</label>
                        <div class="input-icon"><i class="bi bi-person"></i><input type="text" name="identifier" value="{{ old('identifier') }}" class="form-control" required autofocus></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" required></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4 small">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" value="1" id="rem">
                            <label class="form-check-label" for="rem">Remember me</label>
                        </div>
                        <a href="{{ route('admin.password.request') }}" class="text-decoration-none">Forgot password?</a>
                    </div>
                    <button class="btn btn-brand btn-lg w-100">Sign in</button>
                </form>
                <div class="text-center mt-4 small"><a href="{{ route('home') }}" class="text-decoration-none text-muted"><i class="bi bi-arrow-left me-1"></i>Back to website</a></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
