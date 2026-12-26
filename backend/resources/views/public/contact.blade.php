@extends('layouts.public')
@section('title', 'Contact Us')
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Contact</div>
        <h1>Get in touch</h1>
        <p class="mb-0 mt-2" style="color:#cbd5e1">Looking for a site, or want to sell your property? We usually reply within one working day.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="s-card s-card-body p-lg-5">
                <div class="s-card-title">Send us a message</div>
                <div class="s-card-sub">Fields marked <span class="text-danger">*</span> are required.</div>
                <form method="POST" action="{{ route('contact.submit') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Full name <span class="req">*</span></label><div class="input-icon"><i class="bi bi-person"></i><input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Your name" required></div></div>
                        <div class="col-md-6"><label class="form-label">Mobile number <span class="req">*</span></label><div class="input-icon"><i class="bi bi-telephone"></i><input type="tel" name="mobile" value="{{ old('mobile') }}" class="form-control" placeholder="10-digit mobile" required></div></div>
                        <div class="col-md-6"><label class="form-label">Email</label><div class="input-icon"><i class="bi bi-envelope"></i><input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@example.com"></div></div>
                        <div class="col-md-6"><label class="form-label">Subject <span class="req">*</span></label><input type="text" name="subject" value="{{ old('subject') }}" class="form-control" placeholder="e.g. Plot near GKD School" required></div>
                        <div class="col-12"><label class="form-label">Message <span class="req">*</span></label><textarea name="message" rows="5" class="form-control" placeholder="Tell us what you are looking for…" required>{{ old('message') }}</textarea></div>
                    </div>
                    <button class="btn btn-brand btn-lg mt-4">Send message <i class="bi bi-send ms-1"></i></button>
                </form>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="s-card s-card-body mb-4">
                <div class="s-card-title mb-3">Office details</div>
                <ul class="list-unstyled d-grid gap-3 mb-0">
                    <li class="d-flex gap-3"><div class="feature-icon" style="flex-basis:44px;height:44px"><i class="bi bi-geo-alt"></i></div><div><div class="small text-muted">Address</div><div class="fw-semibold">{{ setting('contact_address', '—') }}</div></div></li>
                    <li class="d-flex gap-3"><div class="feature-icon" style="flex-basis:44px;height:44px"><i class="bi bi-telephone"></i></div><div><div class="small text-muted">Phone</div><div class="fw-semibold">{{ setting('contact_phone', '—') }}</div></div></li>
                    <li class="d-flex gap-3"><div class="feature-icon" style="flex-basis:44px;height:44px"><i class="bi bi-envelope"></i></div><div><div class="small text-muted">Email</div><div class="fw-semibold text-break">{{ setting('contact_email', '—') }}</div></div></li>
                    @if(setting('office_hours'))<li class="d-flex gap-3"><div class="feature-icon" style="flex-basis:44px;height:44px"><i class="bi bi-clock"></i></div><div><div class="small text-muted">Office hours</div><div class="fw-semibold">{{ setting('office_hours') }}</div></div></li>@endif
                </ul>
            </div>
            @if(setting('map_embed_url'))
                <iframe src="{{ setting('map_embed_url') }}" width="100%" height="260" class="rounded-4 border-0" loading="lazy"></iframe>
            @else
                <iframe src="https://maps.google.com/maps?q={{ urlencode(setting('contact_address', 'Coimbatore')) }}&z=13&output=embed" width="100%" height="260" class="rounded-4 border-0" loading="lazy"></iframe>
            @endif
        </div>
    </div>
</div>
@endsection
