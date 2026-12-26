@extends('layouts.admin')
@section('title', 'Buyers')
@section('heading', 'Buyer Management')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Name</th><th>Mobile</th><th>Email</th><th>City / State</th><th>Status</th><th>Joined</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse($buyers as $b)
                <tr>
                    <td class="fw-medium">{{ $b->name }}</td>
                    <td class="small">{{ $b->mobile }}</td>
                    <td class="small">{{ $b->email }}</td>
                    <td class="small">{{ $b->buyerProfile?->city }}, {{ $b->buyerProfile?->state?->name }}</td>
                    <td><span class="badge bg-{{ $b->status->color() }}">{{ $b->status->label() }}</span></td>
                    <td class="small text-muted">{{ local_time($b->created_at) }}</td>
                    <td class="text-end">
                        @can('buyers.manage')
                        <form method="POST" action="{{ route('admin.users.status', $b) }}" class="d-inline">
                            @csrf <input type="hidden" name="status" value="{{ $b->status->value==='BLOCKED' ? 'ACTIVE' : 'BLOCKED' }}">
                            <button class="btn btn-outline-{{ $b->status->value==='BLOCKED' ? 'success' : 'danger' }} btn-sm py-0">{{ $b->status->value==='BLOCKED' ? 'Unblock' : 'Block' }}</button>
                        </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No buyers registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $buyers->links() }}</div>
@endsection
