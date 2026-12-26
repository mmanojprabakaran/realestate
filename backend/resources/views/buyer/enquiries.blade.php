@extends('layouts.public')
@section('title', 'My Enquiries')
@section('content')
<div class="container py-4">
    <h3 class="fw-bold mb-3">My Enquiries</h3>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light"><tr><th>Enquiry #</th><th>Property</th><th>Type</th><th>Budget</th><th>Status</th><th>Submitted</th></tr></thead>
                <tbody>
                @forelse($enquiries as $e)
                    <tr>
                        <td><code>{{ $e->enquiry_number }}</code></td>
                        <td>@if($e->property)<a href="{{ route('properties.show', $e->property->slug) }}">{{ $e->property->property_code }} — {{ $e->property->title }}</a>@else — @endif</td>
                        <td class="small">{{ $e->enquiry_type }}</td>
                        <td>{{ short_money($e->budget) }}</td>
                        <td><span class="badge bg-primary">{{ $e->status->label() }}</span></td>
                        <td class="small text-muted">{{ local_time($e->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">You haven't submitted any enquiries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $enquiries->links() }}</div>
</div>
@endsection
