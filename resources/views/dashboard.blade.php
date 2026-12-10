@extends('layouts.app')

@section('title', 'Dashboard')
@section('page', 'dashboard')

@section('content')
    <h1 class="h4 mb-3">Dashboard</h1>
    <div id="dashboard">
        <div class="row g-3 mb-3">
            <x-stat field="group_count" label="Grup diikuti" icon="people" />
            <x-stat field="total_to_receive" label="Total diutangi" icon="arrow-down-circle" tone="text-success" />
            <x-stat field="total_to_pay" label="Total utang" icon="arrow-up-circle" tone="text-danger" />
            <x-stat field="total_my_share" label="Total bagian saya" icon="wallet2" />
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-5"><x-chart-card chart="category" title="Bagian saya per kategori" /></div>
            <div class="col-lg-7"><x-chart-card chart="monthly" title="Bagian saya per bulan (6 bulan terakhir)" /></div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6">Pengeluaran terbaru</h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th>Judul</th><th>Grup</th><th class="text-end">Nominal</th></tr></thead>
                        <tbody id="recentRows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
