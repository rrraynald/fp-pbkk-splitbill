@props(['chart', 'title'])
<div class="card h-100 border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h6">{{ $title }}</h2>
        <div data-chart="{{ $chart }}" data-label="{{ $title }}" style="height: 260px;">
            <p class="text-muted text-center py-5 mb-0">Memuat...</p>
        </div>
    </div>
</div>
