@extends('layouts.public')
@section('title', 'My Profile')
@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Profile Information</div>
                <div class="card-body">
                    @php($profile = $user->isBuyer() ? $user->buyerProfile : $user->sellerProfile)
                    <form method="POST" action="{{ route('account.profile.update') }}">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Mobile</label><input type="text" value="{{ $user->mobile }}" class="form-control" disabled></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="text" value="{{ $user->email }}" class="form-control" disabled></div>
                            <div class="col-md-6">
                                <label class="form-label">State *</label>
                                <select name="state_id" class="form-select" required>
                                    @foreach($states as $s)
                                        <option value="{{ $s->id }}" @selected(old('state_id', $profile?->state_id) == $s->id)>{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label">City *</label><input type="text" name="city" value="{{ old('city', $profile?->city) }}" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Pincode</label><input type="text" name="pincode" value="{{ old('pincode', $profile?->pincode) }}" class="form-control" maxlength="6"></div>
                            <div class="col-12"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $profile?->address) }}</textarea></div>
                        </div>
                        <button class="btn btn-brand mt-3">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Change Password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('account.password.update') }}">
                        @csrf @method('PUT')
                        <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                        <button class="btn btn-outline-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
