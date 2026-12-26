@extends('layouts.admin')
@section('title', 'Deals')
@section('heading', 'Won & Lost Deals')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Date</th><th>Enquiry</th><th>Property</th><th>Buyer</th><th>Outcome</th><th>Final Price</th><th>Commission</th><th>Closed By</th></tr></thead>
            <tbody>
            @forelse($deals as $d)
                <tr>
                    <td class="small">{{ $d->closure_date?->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.enquiries.show', $d->enquiry_id) }}"><code>{{ $d->enquiry?->enquiry_number }}</code></a></td>
                    <td class="small">{{ $d->property?->property_code }} — {{ $d->property?->title }}</td>
                    <td class="small">{{ $d->buyer?->name }}</td>
                    <td><span class="badge bg-{{ $d->outcome==='WON' ? 'success' : 'danger' }}">{{ $d->outcome }}</span></td>
                    <td class="small fw-semibold">{{ $d->outcome==='WON' ? money($d->final_price) : ($d->lostReason?->name ?? '—') }}</td>
                    <td class="small">{{ money($d->commission_amount) }}</td>
                    <td class="small">{{ $d->closer?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No deals recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $deals->links() }}</div>
@endsection
