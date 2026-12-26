@extends('layouts.admin')
@section('title', 'Site Visits')
@section('heading', 'Site Visit Management')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Code</th><th>Scheduled</th><th>Enquiry / Buyer</th><th>Property</th><th>Employee</th><th>Location</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse($visits as $v)
                <tr>
                    <td><code>{{ $v->visit_code }}</code></td>
                    <td class="small">{{ local_time($v->scheduled_at) }}</td>
                    <td class="small"><a href="{{ route('admin.enquiries.show', $v->enquiry_id) }}">{{ $v->enquiry?->enquiry_number }}</a><div class="text-muted">{{ $v->enquiry?->buyer_name }} ({{ $v->enquiry?->buyer_mobile }})</div></td>
                    <td class="small">{{ $v->property?->property_code }} — {{ $v->property?->title }}</td>
                    <td class="small">{{ $v->employee?->name }}</td>
                    <td class="small">{{ $v->meeting_location ?: '—' }}</td>
                    <td><span class="badge bg-{{ $v->status->value==='COMPLETED' ? 'success' : ($v->status->value==='SCHEDULED' ? 'primary' : 'secondary') }}">{{ $v->status->value }}</span></td>
                    <td class="text-end">
                        @if($v->status->value === 'SCHEDULED')
                            <form method="POST" action="{{ route('admin.site-visits.complete', $v) }}" class="d-inline">
                                @csrf <input type="hidden" name="employee_remarks" value="Site visit completed">
                                <button class="btn btn-success btn-sm py-0">Complete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No site visits scheduled.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $visits->links() }}</div>
@endsection
