@extends('layouts.app')

@section('title', 'Detail Pengeluaran')
@section('page', 'expense')

@section('content')
    <a href="/groups/{{ $groupId }}" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke grup</a>
    <div id="expense" data-group-id="{{ $groupId }}" data-expense-id="{{ $expenseId }}">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h1 class="h4 mb-0" data-field="title">Memuat...</h1>
                <div class="fs-5 fw-semibold" data-field="amount"></div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm d-none" id="editButton" href="/groups/{{ $groupId }}/expenses/{{ $expenseId }}/edit"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</a>
                <button class="btn btn-outline-danger btn-sm d-none" type="button" id="deleteButton"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <dl class="card-body mb-0">
                        <dt>Tanggal</dt><dd data-field="expense_date"></dd>
                        <dt>Kategori</dt><dd id="category"></dd>
                        <dt>Pembayar</dt><dd data-field="paid_by"></dd>
                        <dt>Metode bagi</dt><dd data-field="split_type"></dd>
                        <dt>Catatan</dt><dd class="mb-0" data-field="notes"></dd>
                    </dl>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6">Rincian bagian per peserta</h2>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead><tr><th>Peserta</th><th class="text-end">Persentase</th><th class="text-end">Bagian</th></tr></thead>
                                <tbody id="splitRows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
