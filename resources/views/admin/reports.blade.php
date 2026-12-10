@extends('layouts.app')

@section('title', 'Laporan Global')

@section('content')
    <h1 class="h4 mb-3">Laporan Global</h1>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <p class="text-muted">Rekap pengeluaran semua grup: total per grup, total per kategori, dan grand total.</p>
            <form class="row g-2 align-items-end" method="GET" action="/admin/reports/expenses/pdf">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="reportFrom">Dari tanggal</label>
                    <input class="form-control" type="date" id="reportFrom" name="date_from" required value="{{ now()->startOfMonth()->toDateString() }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="reportTo">Sampai tanggal</label>
                    <input class="form-control" type="date" id="reportTo" name="date_to" required value="{{ now()->toDateString() }}">
                </div>
                <div class="col-12 col-md-3 d-grid">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Unduh PDF</button>
                </div>
            </form>
        </div>
    </div>
@endsection
