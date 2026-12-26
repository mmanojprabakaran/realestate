@extends('layouts.public')
@section('title', ucfirst($type).' registration')
@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-5 d-none d-lg-block">
            @if($type === 'seller')
                @include('auth._side', ['image' => 'house-5.jpg', 'heading' => 'Sell, rent or lease your property', 'text' => 'Post your land or building for free. Our team verifies every listing and connects you with genuine buyers — your contact details stay private.'])
            @else
                @include('auth._side', ['image' => 'interior-1.jpg', 'heading' => 'Find your next property', 'text' => 'Create a free account to save properties, send enquiries and book site visits with our team.'])
            @endif
        </div>
        <div class="col-lg-7">
            <div class="d-flex gap-2 mb-3">
                <a href="{{ route('register.buyer') }}" class="btn btn-sm {{ $type === 'buyer' ? 'btn-brand' : 'btn-ghost' }}">I want to buy / rent</a>
                <a href="{{ route('register.seller') }}" class="btn btn-sm {{ $type === 'seller' ? 'btn-brand' : 'btn-ghost' }}">I want to sell / let out</a>
            </div>
            <h2 class="fw-800 ls-tight mb-1">Create your {{ $type }} account</h2>
            <p class="text-muted mb-4">Verify your {{ $otpChannel === 'EMAIL' ? 'email' : 'mobile number' }} with a one-time password to get started.</p>

            <form method="POST" action="{{ $type === 'seller' ? route('register.seller') : route('register.buyer') }}" id="regForm" class="s-card s-card-body p-4">
                @csrf
                <input type="hidden" name="otp_token" id="otp_token" value="{{ old('otp_token') }}">
                <div class="s-card-title">First, tell us about yourself</div>
                <div class="s-card-sub">Provide some basic information.</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full name <span class="req">*</span></label>
                        <div class="input-icon"><i class="bi bi-person"></i><input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Type full name" required></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mobile number <span class="req">*</span></label>
                        <div class="input-icon"><i class="bi bi-telephone"></i><input type="tel" name="mobile" id="mobile" value="{{ old('mobile') }}" class="form-control" placeholder="10-digit mobile" required></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email address <span class="req">*</span></label>
                        <div class="input-icon"><i class="bi bi-envelope"></i><input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control" placeholder="Enter email address" required></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">State <span class="req">*</span></label>
                        <select name="state_id" class="form-select" required>
                            <option value="">Select state</option>
                            @foreach($states as $s)<option value="{{ $s->id }}" @selected(old('state_id') == $s->id || (! old('state_id') && $s->name === 'Tamil Nadu'))>{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">City <span class="req">*</span></label>
                        <input type="text" name="city" value="{{ old('city') }}" class="form-control" placeholder="e.g. Coimbatore" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pincode @if($type === 'seller')<span class="req">*</span>@endif</label>
                        <input type="text" name="pincode" value="{{ old('pincode') }}" class="form-control" maxlength="6" placeholder="6-digit pincode" {{ $type === 'seller' ? 'required' : '' }}>
                    </div>
                    @if($type === 'seller')
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" rows="2" class="form-control" placeholder="Door no, street, area">{{ old('address') }}</textarea>
                        </div>
                    @endif
                    <div class="col-md-6">
                        <label class="form-label">Password <span class="req">*</span></label>
                        <div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" required></div>
                        <div class="form-text">At least 8 characters with uppercase, lowercase and a number.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm password <span class="req">*</span></label>
                        <div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password_confirmation" class="form-control" required></div>
                    </div>

                    <div class="col-12">
                        <div class="rounded-3 p-3 bg-brand-soft">
                            <label class="form-label mb-2"><i class="bi bi-shield-check me-1"></i>Verify your {{ $otpChannel === 'EMAIL' ? 'email' : 'mobile' }} <span class="req">*</span></label>
                            <div class="d-flex flex-wrap gap-2">
                                <input type="text" id="otp_input" class="form-control flex-grow-1" style="max-width:220px" placeholder="6-digit OTP" maxlength="6" inputmode="numeric">
                                <button type="button" id="btnSendOtp" class="btn btn-ghost">Send OTP</button>
                                <button type="button" id="btnVerifyOtp" class="btn btn-brand">Verify</button>
                            </div>
                            <div id="otpMsg" class="small mt-2"></div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="terms" value="1" id="terms" required>
                            <label class="form-check-label small" for="terms">I agree to the <a href="{{ route('page.show', 'terms-and-conditions') }}" target="_blank">Terms &amp; Conditions</a> and <a href="{{ route('page.show', 'privacy-policy') }}" target="_blank">Privacy Policy</a>.</label>
                        </div>
                    </div>
                </div>
                <button class="btn btn-brand btn-lg mt-4">Create account</button>
                <span class="small text-muted ms-2">Already registered? <a href="{{ route('login') }}">Sign in</a></span>
            </form>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const channel = @json($otpChannel);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const msg = document.getElementById('otpMsg');
    const getIdentifier = () => (channel === 'EMAIL' ? document.getElementById('email').value : document.getElementById('mobile').value).trim();

    document.getElementById('btnSendOtp').addEventListener('click', async () => {
        const res = await fetch(@json(route('otp.send')), {
            method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            body: JSON.stringify({ identifier: getIdentifier(), purpose: 'REGISTRATION' })
        });
        const j = await res.json();
        msg.className = 'small mt-2 ' + (j.success ? 'text-success' : 'text-danger');
        msg.textContent = j.message + (j.data?.debug_otp ? ' (Dev OTP: ' + j.data.debug_otp + ')' : '');
    });

    document.getElementById('btnVerifyOtp').addEventListener('click', async () => {
        const res = await fetch(@json(route('otp.verify')), {
            method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            body: JSON.stringify({ identifier: getIdentifier(), purpose: 'REGISTRATION', otp: document.getElementById('otp_input').value.trim() })
        });
        const j = await res.json();
        msg.className = 'small mt-2 ' + (j.success ? 'text-success fw-semibold' : 'text-danger');
        msg.textContent = j.message;
        if (j.success && j.data?.otp_token) document.getElementById('otp_token').value = j.data.otp_token;
    });
})();
</script>
@endpush
