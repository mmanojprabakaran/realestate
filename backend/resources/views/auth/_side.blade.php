<div class="auth-side h-100 p-4 p-lg-5 d-flex flex-column justify-content-end" style="background-image:url('{{ asset('images/demo/'.($image ?? 'house-1.jpg')) }}')">
    <span class="eyebrow mb-3 align-self-start" style="display:inline-flex;gap:.4rem;background:rgba(200,155,60,.2);color:#f3d79a;border:1px solid rgba(200,155,60,.45);border-radius:999px;padding:.35rem .85rem;font-size:.78rem;font-weight:600"><i class="bi bi-award"></i>15+ years of trust</span>
    <h2 class="fw-800 ls-tight mb-2">{{ $heading ?? 'Your trusted real estate partner in Coimbatore' }}</h2>
    <p class="mb-4" style="color:#dbe3ee">{{ $text ?? 'Buying, selling, lease and rental of all kinds of land and buildings.' }}</p>
    <div class="d-flex flex-wrap gap-3 small">
        <span><i class="bi bi-patch-check-fill text-accent me-1"></i>Verified listings</span>
        <span><i class="bi bi-shield-lock-fill text-accent me-1"></i>Private seller details</span>
        <span><i class="bi bi-headset text-accent me-1"></i>Personal support</span>
    </div>
</div>
