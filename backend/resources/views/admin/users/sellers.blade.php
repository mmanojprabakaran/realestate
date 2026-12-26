@extends('layouts.admin')
@section('title', 'Sellers')
@section('heading', 'Seller Management')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Name</th><th>Mobile</th><th>Email</th><th>City</th><th>Verification</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($sellers as $s)
                <tr>
                    <td class="fw-medium">{{ $s->name }}</td>
                    <td class="small">{{ $s->mobile }}</td>
                    <td class="small">{{ $s->email }}</td>
                    <td class="small">{{ $s->sellerProfile?->city }}</td>
                    <td><span class="badge bg-{{ $s->sellerProfile?->verification_status==='VERIFIED' ? 'success' : 'warning text-dark' }}">{{ $s->sellerProfile?->verification_status ?? 'UNVERIFIED' }}</span></td>
                    <td><span class="badge bg-{{ $s->status->color() }}">{{ $s->status->label() }}</span></td>
                    <td class="text-end text-nowrap">
                        @can('sellers.verify')
                        <form method="POST" action="{{ route('admin.sellers.verify', $s) }}" class="d-inline">
                            @csrf <input type="hidden" name="verification_status" value="VERIFIED">
                            <button class="btn btn-outline-success btn-sm py-0">Verify</button>
                        </form>
                        @endcan
                        @can('sellers.manage')
                        <form method="POST" action="{{ route('admin.users.status', $s) }}" class="d-inline">
                            @csrf <input type="hidden" name="status" value="{{ $s->status->value==='BLOCKED' ? 'ACTIVE' : 'BLOCKED' }}">
                            <button class="btn btn-outline-{{ $s->status->value==='BLOCKED' ? 'success' : 'danger' }} btn-sm py-0">{{ $s->status->value==='BLOCKED' ? 'Unblock' : 'Block' }}</button>
                        </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No sellers registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $sellers->links() }}</div>
@endsection
