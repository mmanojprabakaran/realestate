@extends('layouts.public')
@section('title', 'My Dashboard')
@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Welcome, {{ $user->name }}</h3>
            <div class="text-muted small">{{ ucfirst(strtolower($user->user_type->value)) }} Portal</div>
        </div>
        <div class="d-flex gap-2">
            @if($user->isSeller() && Route::has('seller.properties.create'))
                <a href="{{ route('seller.properties.create') }}" class="btn btn-brand btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Property</a>
                <a href="{{ route('seller.properties.index') }}" class="btn btn-outline-primary btn-sm">My Properties</a>
            @elseif($user->isBuyer() && Route::has('buyer.enquiries.index'))
                <a href="{{ route('properties.index') }}" class="btn btn-brand btn-sm"><i class="bi bi-search me-1"></i>Browse Properties</a>
                <a href="{{ route('buyer.enquiries.index') }}" class="btn btn-outline-primary btn-sm">My Enquiries</a>
                <a href="{{ route('buyer.favorites.index') }}" class="btn btn-outline-secondary btn-sm">Saved Properties</a>
            @endif
            <a href="{{ route('account.profile') }}" class="btn btn-outline-secondary btn-sm">Profile</a>
        </div>
    </div>

    @yield('portal_content')

    @if(!View::hasSection('portal_content'))
        <div class="card border-0 shadow-sm"><div class="card-body">Use the navigation buttons above to manage your account.</div></div>
    @endif
</div>
@endsection
