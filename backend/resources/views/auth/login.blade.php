@extends('layouts.public')
@section('title', 'Sign in')
@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4 align-items-stretch auth-wrap">
        <div class="col-lg-6 d-none d-lg-block">
            @include('auth._side', ['image' => 'house-1.jpg', 'heading' => 'Welcome back', 'text' => 'Sign in to save properties, track your enquiries or manage your listings.'])
        </div>
        <div class="col-lg-6 d-flex align-items-center">
            <div class="w-100 mx-auto" style="max-width:440px">
                <h2 class="fw-800 ls-tight mb-1">Sign in</h2>
                <p class="text-muted mb-4">For buyers and sellers. Use your registered email or mobile number.</p>
                <form method="POST" action="{{ route('login') }}" class="s-card s-card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email or mobile number</label>
                        <div class="input-icon"><i class="bi bi-person"></i><input type="text" name="identifier" value="{{ old('identifier') }}" class="form-control" placeholder="you@example.com or 98xxxxxxxx" required autofocus></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" placeholder="Your password" required></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                            <label class="form-check-label small" for="remember">Remember me</label>
                        </div>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
                    </div>
                    <button class="btn btn-brand btn-lg w-100">Sign in</button>
                </form>
                <div class="row g-2 mt-3">
                    <div class="col-6"><a href="{{ route('register.buyer') }}" class="btn btn-ghost w-100"><i class="bi bi-house-heart me-1"></i>Join as buyer</a></div>
                    <div class="col-6"><a href="{{ route('register.seller') }}" class="btn btn-ghost w-100"><i class="bi bi-house-add me-1"></i>Join as seller</a></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
