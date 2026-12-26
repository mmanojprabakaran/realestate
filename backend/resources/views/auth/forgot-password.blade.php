@extends('layouts.public')
@section('title', 'Reset password')
@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4 align-items-stretch auth-wrap">
        <div class="col-lg-6 d-none d-lg-block">
            @include('auth._side', ['image' => 'house-3.jpg', 'heading' => 'Reset your password', 'text' => 'We will send a one-time password to your registered email or mobile number.'])
        </div>
        <div class="col-lg-6 d-flex align-items-center">
            <div class="w-100 mx-auto" style="max-width:460px">
                <h2 class="fw-800 ls-tight mb-1">Forgot password?</h2>
                <p class="text-muted mb-4">Verify with OTP, then choose a new password.</p>
                <form method="POST" action="{{ route('password.reset') }}" class="s-card s-card-body p-4">
                    @csrf
                    <input type="hidden" name="otp_token" id="otp_token">
                    <div class="mb-3">
                        <label class="form-label">Email or mobile number</label>
                        <div class="d-flex gap-2">
                            <input type="text" name="identifier" id="identifier" value="{{ old('identifier') }}" class="form-control" required>
                            <button type="button" id="btnSend" class="btn btn-ghost text-nowrap">Send OTP</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">OTP</label>
                        <div class="d-flex gap-2">
                            <input type="text" id="otp" class="form-control" maxlength="6" placeholder="6-digit OTP" inputmode="numeric">
                            <button type="button" id="btnVerify" class="btn btn-brand">Verify</button>
                        </div>
                        <div id="otpMsg" class="small mt-1"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirm new password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button class="btn btn-brand btn-lg w-100">Reset password</button>
                </form>
                <div class="text-center mt-3 small"><a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const msg = document.getElementById('otpMsg');
    document.getElementById('btnSend').addEventListener('click', async () => {
        const r = await fetch(@json(route('otp.send')), {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},body:JSON.stringify({identifier:document.getElementById('identifier').value.trim(),purpose:'PASSWORD_RESET'})});
        const j = await r.json();
        msg.className = 'small mt-1 ' + (j.success ? 'text-success' : 'text-danger');
        msg.textContent = j.message + (j.data?.debug_otp ? ' (Dev OTP: ' + j.data.debug_otp + ')' : '');
    });
    document.getElementById('btnVerify').addEventListener('click', async () => {
        const r = await fetch(@json(route('otp.verify')), {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},body:JSON.stringify({identifier:document.getElementById('identifier').value.trim(),purpose:'PASSWORD_RESET',otp:document.getElementById('otp').value.trim()})});
        const j = await r.json();
        msg.className = 'small mt-1 ' + (j.success ? 'text-success fw-semibold' : 'text-danger');
        msg.textContent = j.message;
        if (j.success && j.data?.otp_token) document.getElementById('otp_token').value = j.data.otp_token;
    });
})();
</script>
@endpush
