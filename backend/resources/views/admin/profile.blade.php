@extends('layouts.admin')
@section('title', 'My Profile')
@section('heading', 'My Profile')
@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Profile Details</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.profile.update') }}">
                    @csrf @method('PUT')
                    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label">Email</label><input type="text" value="{{ $user->email }}" class="form-control" disabled></div>
                        <div class="col-md-6"><label class="form-label">Mobile</label><input type="text" value="{{ $user->mobile }}" class="form-control" disabled></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $user->employeeProfile?->address) }}</textarea></div>
                    <button class="btn btn-primary">Save Profile</button>
                </form>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Change Password</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.password.update') }}">
                    @csrf @method('PUT')
                    <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                    <button class="btn btn-outline-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Recent Login History</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Event</th><th>Channel</th><th>IP</th><th>Time</th></tr></thead>
                    <tbody>
                    @foreach($logins as $l)
                        <tr><td><span class="badge bg-secondary">{{ $l->event }}</span></td><td>{{ $l->channel }}</td><td>{{ $l->ip_address }}</td><td class="small">{{ local_time($l->created_at) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
