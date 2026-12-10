@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page', 'admin-dashboard')

@section('content')
    <h1 class="h4 mb-3">Dashboard Admin</h1>
    <div id="adminDashboard">
        <div class="row g-3 mb-3">
            <x-stat field="total_users" label="Total user" icon="people" />
            <x-stat field="active_users" label="User aktif" icon="person-check" />
            <x-stat field="total_groups" label="Total grup" icon="collection" />
            <x-stat field="total_expenses" label="Total transaksi" icon="receipt" />
            <x-stat field="total_amount" label="Total pengeluaran" icon="cash-stack" />
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-5"><x-chart-card chart="category" title="Pengeluaran per kategori" /></div>
            <div class="col-lg-7"><x-chart-card chart="monthly" title="Pengeluaran per bulan (6 bulan terakhir)" /></div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6">Grup dengan pengeluaran terbesar</h2>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Grup</th><th class="text-end">Total</th></tr></thead>
                        <tbody id="topGroupRows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
