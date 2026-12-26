@extends('layouts.public')
@section('title', $page->title)
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / {{ $page->title }}</div>
        <h1>{{ $page->title }}</h1>
    </div>
</section>
<div class="container py-5">
    <div class="s-card s-card-body p-4 p-lg-5" style="line-height:1.8">{!! $page->content !!}</div>
</div>
@endsection
