@extends('layouts.app')

@section('title', 'Detail Grup (Admin)')
@section('page', 'admin-group')

@section('content')
    <a href="/admin/groups" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Monitoring grup</a>
    <div id="adminGroup" data-group-id="{{ $groupId }}">
        <h1 class="h4 mb-0"><span data-field="name">Memuat...</span> <span class="badge text-bg-light border fs-6 align-middle">read-only</span></h1>
        <p class="text-muted" data-field="description"></p>

        <div class="row g-3">
            <div class="col-lg-6">
                <h2 class="h6">Anggota</h2>
                <div class="table-responsive">
                    <table class="table bg-white">
                        <thead><tr><th>Nama</th><th>Email</th><th>Role</th></tr></thead>
                        <tbody id="memberRows"></tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-6">
                <h2 class="h6">Saldo</h2>
                <div class="table-responsive">
                    <table class="table bg-white">
                        <thead><tr><th>Anggota</th><th class="text-end">Dibayar</th><th class="text-end">Bagian</th><th class="text-end">Saldo</th></tr></thead>
                        <tbody id="balanceRows"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <h2 class="h6">20 pengeluaran terbaru</h2>
        <div class="table-responsive">
            <table class="table bg-white">
                <thead><tr><th>Tanggal</th><th>Judul</th><th>Kategori</th><th>Pembayar</th><th class="text-end">Nominal</th></tr></thead>
                <tbody id="expenseRows"></tbody>
            </table>
        </div>
    </div>
@endsection
