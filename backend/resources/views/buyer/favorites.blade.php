@extends('layouts.public')
@section('title', 'Saved Properties')
@section('content')
<div class="container py-4">
    <h3 class="fw-bold mb-3">Saved Properties</h3>
    <div class="row g-4">
        @forelse($favorites as $fav)
            @if($fav->property)
                <div class="col-md-6 col-lg-4">@include('public.properties._card', ['property' => $fav->property, 'favoriteIds' => [$fav->property->id]])</div>
            @endif
        @empty
            <div class="col-12"><div class="alert alert-light border text-center py-5">No saved properties yet.</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $favorites->links() }}</div>
</div>
@endsection
