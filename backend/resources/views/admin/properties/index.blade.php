@extends('layouts.admin')
@section('title', 'Property Management')
@section('heading', 'Property Management')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="text-muted small">{{ $properties->total() }} properties</div>
    @can('properties.create')
        <a href="{{ route('admin.properties.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i>Add property</a>
    @endcan
</div>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form class="row g-2 align-items-end">
            <div class="col-md-3"><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Code or title…"></div>
            <div class="col-md-2"><select name="status" class="form-select form-select-sm"><option value="">All Approval Statuses</option>@foreach(['DRAFT','PENDING_APPROVAL','APPROVED','REJECTED','CHANGES_REQUESTED','SUSPENDED','ARCHIVED'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="publication_status" class="form-select form-select-sm"><option value="">Publication</option>@foreach(['UNPUBLISHED','SCHEDULED','PUBLISHED','EXPIRED'] as $s)<option value="{{ $s }}" @selected(request('publication_status')===$s)>{{ $s }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="category_id" class="form-select form-select-sm"><option value="">All Categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex gap-1"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.properties.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
        </form>
    </div>
</div>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th></th><th>Code</th><th>Title</th><th>Seller</th><th>Category / Type</th><th>Location</th><th>Price</th><th>Approval</th><th>Publication</th><th></th></tr></thead>
            <tbody>
            @forelse($properties as $p)
                <tr>
                    <td style="width:64px"><img src="{{ $p->mainImageUrl() }}" alt="" class="rounded-2" style="width:56px;height:42px;object-fit:cover"></td>
                    <td><code>{{ $p->property_code }}</code></td>
                    <td class="fw-medium">{{ $p->title }} @if($p->is_featured)<span class="badge bg-warning text-dark">Featured</span>@endif</td>
                    <td class="small">{{ $p->seller?->name }}<div class="text-muted">{{ $p->seller?->mobile }}</div></td>
                    <td class="small">{{ $p->category?->name }} / {{ $p->type?->name }}</td>
                    <td class="small">{{ $p->displayLocation() }}</td>
                    <td class="small fw-semibold">{{ short_money($p->expected_price) }}</td>
                    <td><span class="badge bg-{{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                    <td><span class="badge bg-{{ $p->publication_status->color() }}">{{ $p->publication_status->label() }}</span></td>
                    <td class="text-end text-nowrap">
                        @can('properties.edit')<a href="{{ route('admin.properties.edit', $p) }}" class="btn btn-ghost btn-sm py-0" title="Edit"><i class="bi bi-pencil"></i></a>@endcan
                        <a href="{{ route('admin.properties.show', $p) }}" class="btn btn-soft btn-sm py-0">Review</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted py-4">No properties found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $properties->links() }}</div>
@endsection
