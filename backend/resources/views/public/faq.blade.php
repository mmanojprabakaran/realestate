@extends('layouts.public')
@section('title', 'FAQ')
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / FAQ</div>
        <h1>Frequently asked questions</h1>
    </div>
</section>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="accordion d-grid gap-3" id="faqAcc">
                @forelse($faqs as $i => $f)
                    <div class="accordion-item s-card overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button fw-semibold {{ $i > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $f->id }}">{{ $f->question }}</button>
                        </h2>
                        <div id="faq{{ $f->id }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#faqAcc">
                            <div class="accordion-body text-secondary">{{ $f->answer }}</div>
                        </div>
                    </div>
                @empty
                    <div class="s-card s-card-body text-center text-muted">No FAQs yet.</div>
                @endforelse
            </div>
            <div class="s-card s-card-body mt-5 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div><div class="fw-bold">Still have a question?</div><div class="text-muted small">Our team is happy to help.</div></div>
                <a href="{{ route('contact.show') }}" class="btn btn-brand">Contact us</a>
            </div>
        </div>
    </div>
</div>
@endsection
