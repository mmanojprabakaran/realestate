@extends('account.dashboard')
@section('title', 'Buyer Dashboard')
@section('portal_content')
<div class="row g-3 mb-4">
    @foreach(['total'=>'Total Enquiries','pending'=>'Pending','contacted'=>'Contacted','site_visits'=>'Site Visits','negotiation'=>'Negotiation','won'=>'Won','lost'=>'Lost','saved'=>'Saved Properties'] as $k => $l)
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">{{ $l }}</div><div class="fs-3 fw-bold">{{ $stats[$k] }}</div></div></div></div>
    @endforeach
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><span class="fw-semibold">Recent Enquiries</span><a href="{{ route('buyer.enquiries.index') }}" class="small">View all</a></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light"><tr><th>Enquiry #</th><th>Property</th><th>Type</th><th>Budget</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($recent as $e)
                <tr>
                    <td><code>{{ $e->enquiry_number }}</code></td>
                    <td>@if($e->property)<a href="{{ route('properties.show', $e->property->slug) }}">{{ $e->property->property_code }} — {{ $e->property->title }}</a>@else — @endif</td>
                    <td class="small">{{ $e->enquiry_type }}</td>
                    <td>{{ short_money($e->budget) }}</td>
                    <td><span class="badge bg-primary">{{ $e->status->label() }}</span></td>
                    <td class="small text-muted">{{ local_time($e->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No enquiries yet. <a href="{{ route('properties.index') }}">Browse properties</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
