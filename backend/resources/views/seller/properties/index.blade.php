@extends('layouts.public')
@section('title', 'My Properties')
@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">My Properties</h3>
        <a href="{{ route('seller.properties.create') }}" class="btn btn-brand btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Property</a>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th>Code</th><th>Title</th><th>Location</th><th>Price</th><th>Approval Status</th><th>Remarks</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse($properties as $p)
                    <tr>
                        <td><code>{{ $p->property_code }}</code></td>
                        <td class="fw-medium">{{ $p->title }}<div class="small text-muted">{{ $p->type?->name }} &bull; {{ $p->listing_type }}</div></td>
                        <td class="small">{{ $p->displayLocation() }}</td>
                        <td>{{ short_money($p->expected_price) }}</td>
                        <td>
                            <span class="badge bg-{{ $p->status->color() }}">{{ $p->status->label() }}</span>
                            <span class="badge bg-{{ $p->publication_status->color() }}">{{ $p->publication_status->label() }}</span>
                        </td>
                        <td class="small text-danger">{{ $p->rejection_reason ?: $p->change_request_notes ?: '—' }}</td>
                        <td class="text-end text-nowrap">
                            @if($p->status->isSellerEditable())
                                <a href="{{ route('seller.properties.edit', $p) }}" class="btn btn-outline-primary btn-sm py-0">Edit / Resubmit</a>
                            @endif
                            @if($p->isPubliclyVisible())
                                <form method="POST" action="{{ route('seller.properties.request', $p) }}" class="d-inline" onsubmit="return confirm('Request admin to mark this property as SOLD?')">
                                    @csrf <input type="hidden" name="request_type" value="MARK_SOLD">
                                    <button class="btn btn-outline-secondary btn-sm py-0">Mark Sold</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">No properties submitted yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $properties->links() }}</div>
</div>
@endsection
