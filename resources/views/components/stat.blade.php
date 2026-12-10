@props(['field', 'label', 'icon', 'tone' => ''])
<div class="col-6 col-lg">
    <div class="card h-100 border-0 shadow-sm">
        <div class="card-body">
            <div class="text-muted small"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }}</div>
            <div class="fs-5 fw-semibold {{ $tone }}" data-field="{{ $field }}">-</div>
        </div>
    </div>
</div>
