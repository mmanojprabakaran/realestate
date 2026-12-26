@extends('layouts.admin')
@section('title', 'Admin Dashboard')
@section('heading', 'Dashboard & Analytics')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="range" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','this_month'=>'This Month','last_month'=>'Last Month','all'=>'All Time'] as $k=>$v)
                <option value="{{ $k }}" @selected($range === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </form>
    @if($stats['enquiries_no_followup'] > 0)
        <a href="{{ route('admin.enquiries.index', ['no_followup' => 1]) }}" class="badge bg-warning text-dark text-decoration-none p-2">
            <i class="bi bi-exclamation-triangle me-1"></i>{{ $stats['enquiries_no_followup'] }} open enquiry(s) without a follow-up date
        </a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Pending Approvals</div><div class="fs-3 fw-bold text-warning">{{ $stats['properties_pending'] }}</div><a href="{{ route('admin.properties.index', ['status'=>'PENDING_APPROVAL']) }}" class="small">Review &rarr;</a></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Published Properties</div><div class="fs-3 fw-bold text-success">{{ $stats['properties_published'] }}</div><div class="small text-muted">Total: {{ $stats['properties_total'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">New Enquiries</div><div class="fs-3 fw-bold text-primary">{{ $stats['enquiries_new'] }}</div><div class="small text-muted">Total: {{ $stats['enquiries_total'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Follow-ups Today / Overdue</div><div class="fs-3 fw-bold"><span class="text-primary">{{ $stats['followups_today'] }}</span> / <span class="text-danger">{{ $stats['followups_overdue'] }}</span></div><a href="{{ route('admin.followups.index') }}" class="small">Open queue &rarr;</a></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Won / Lost Deals</div><div class="fs-4 fw-bold"><span class="text-success">{{ $stats['enquiries_won'] }}</span> / <span class="text-danger">{{ $stats['enquiries_lost'] }}</span></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Scheduled Site Visits</div><div class="fs-4 fw-bold">{{ $stats['site_visits_scheduled'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Sold Properties</div><div class="fs-4 fw-bold">{{ $stats['properties_sold'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">Unread Contact Messages</div><div class="fs-4 fw-bold">{{ $stats['contact_messages'] }}</div></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Monthly Enquiries (Last 6 Months)</div><div class="card-body"><canvas id="enqChart" height="120"></canvas></div></div></div>
    <div class="col-lg-5"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Properties by Category</div><div class="card-body"><canvas id="catChart" height="120"></canvas></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between"><span>Recent Enquiries</span><a href="{{ route('admin.enquiries.index') }}" class="small">View all</a></div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th>#</th><th>Buyer</th><th>Property</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($recentEnquiries as $e)
                    <tr><td><a href="{{ route('admin.enquiries.show', $e) }}"><code>{{ $e->enquiry_number }}</code></a></td><td class="small">{{ $e->buyer_name }}</td><td class="small">{{ $e->property?->property_code ?? '—' }}</td><td><span class="badge bg-primary">{{ $e->status->label() }}</span></td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No enquiries yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between"><span>Pending Property Approvals</span><a href="{{ route('admin.properties.index', ['status'=>'PENDING_APPROVAL']) }}" class="small">View all</a></div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th>Code</th><th>Title</th><th>Seller</th><th>Price</th></tr></thead>
                <tbody>
                @forelse($pendingProperties as $p)
                    <tr><td><a href="{{ route('admin.properties.show', $p) }}"><code>{{ $p->property_code }}</code></a></td><td class="small">{{ $p->title }}</td><td class="small">{{ $p->seller?->name }}</td><td class="small">{{ short_money($p->expected_price) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No pending approvals.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('enqChart'), {
    type: 'bar',
    data: { labels: @json($monthlyEnquiries->keys()), datasets: [{ label: 'Enquiries', data: @json($monthlyEnquiries->values()), backgroundColor: '#0f3d5e' }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: { labels: @json($categoryProps->keys()), datasets: [{ data: @json($categoryProps->values()), backgroundColor: ['#0f3d5e','#d97706','#10b981','#6366f1','#ef4444'] }] }
});
</script>
@endpush
