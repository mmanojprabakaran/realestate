@extends('layouts.public')
@section('title', $property->exists ? 'Edit property' : 'Add property')
@section('content')
<div class="container pb-4">
    @if($property->exists && $property->change_request_notes)
        <div class="alert alert-warning mt-3 mb-0"><i class="bi bi-chat-left-text me-2"></i><strong>Changes requested:</strong> {{ $property->change_request_notes }}</div>
    @endif
    @if($property->exists && $property->rejection_reason)
        <div class="alert alert-danger mt-3 mb-0"><i class="bi bi-x-octagon me-2"></i><strong>Rejected:</strong> {{ $property->rejection_reason }}</div>
    @endif
    @include('properties._wizard', [
        'mode' => 'seller',
        'action' => $property->exists ? route('seller.properties.update', $property) : route('seller.properties.store'),
        'cancelUrl' => route('seller.properties.index'),
    ])
</div>
@endsection
