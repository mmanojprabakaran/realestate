@extends('account.dashboard')
@section('title', 'Seller Dashboard')
@section('portal_content')
<div class="row g-3 mb-4">
    @foreach(['total'=>'Total','draft'=>'Draft','pending'=>'Pending Approval','approved'=>'Approved','published'=>'Published','rejected'=>'Rejected','sold'=>'Sold'] as $k => $l)
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">{{ $l }}</div><div class="fs-3 fw-bold">{{ $stats[$k] }}</div></div></div></div>
    @endforeach
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><span class="fw-semibold">Recent Submissions</span><a href="{{ route('seller.properties.index') }}" class="small">View all</a></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light"><tr><th>Code</th><th>Title</th><th>Category</th><th>Price</th><th>Approval</th><th>Publication</th><th></th></tr></thead>
            <tbody>
            @forelse($recent as $p)
                <tr>
                    <td><code>{{ $p->property_code }}</code></td>
                    <td class="fw-medium">{{ $p->title }}</td>
                    <td class="small">{{ $p->category?->name }}</td>
                    <td>{{ short_money($p->expected_price) }}</td>
                    <td><span class="badge bg-{{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                    <td><span class="badge bg-{{ $p->publication_status->color() }}">{{ $p->publication_status->label() }}</span></td>
                    <td class="text-end"><a href="{{ route('seller.properties.edit', $p) }}" class="btn btn-outline-primary btn-sm py-0">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No properties yet. <a href="{{ route('seller.properties.create') }}">Add your first property</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
