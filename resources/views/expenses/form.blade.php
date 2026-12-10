@extends('layouts.app')

@section('title', $expenseId ? 'Ubah Pengeluaran' : 'Tambah Pengeluaran')
@section('page', 'expense-form')

@section('content')
    <a href="/groups/{{ $groupId }}" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke grup</a>
    <h1 class="h4 mb-3">{{ $expenseId ? 'Ubah Pengeluaran' : 'Tambah Pengeluaran' }}</h1>

    <form class="card border-0 shadow-sm" id="expenseForm" data-group-id="{{ $groupId }}" data-expense-id="{{ $expenseId }}">
        <div class="card-body">
            <div class="row gx-3">
                <div class="col-md-8"><x-field name="title" label="Judul" required maxlength="150" placeholder="mis. Makan malam" /></div>
                <div class="col-md-4"><x-field name="amount" label="Nominal (Rp)" type="number" required min="1" max="1000000000" step="1" /></div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label" for="f-category_id">Kategori</label>
                        <select class="form-select" id="f-category_id" name="category_id" required></select>
                    </div>
                </div>
                <div class="col-md-4"><x-field name="expense_date" label="Tanggal" type="date" required /></div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label" for="f-paid_by_member_id">Pembayar</label>
                        <select class="form-select" id="f-paid_by_member_id" name="paid_by_member_id" required></select>
                    </div>
                </div>
            </div>
            <x-field name="notes" label="Catatan (opsional)" type="textarea" maxlength="500" />

            <fieldset class="mb-3">
                <legend class="form-label fs-6">Metode bagi</legend>
                <div class="btn-group flex-wrap" role="group">
                    @foreach (['equal' => 'Rata', 'exact' => 'Nominal pasti', 'percentage' => 'Persentase'] as $value => $label)
                        <input type="radio" class="btn-check" name="split_type" id="split-{{ $value }}" value="{{ $value }}" @checked($loop->first)>
                        <label class="btn btn-outline-primary" for="split-{{ $value }}">{{ $label }}</label>
                    @endforeach
                </div>
            </fieldset>

            <div class="table-responsive" data-field="participants">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th style="width: 3rem;"><span class="visually-hidden">Ikut</span></th>
                            <th>Peserta</th>
                            <th style="width: 11rem;" id="valueHead">-</th>
                            <th class="text-end">Bagian (pratinjau)</th>
                        </tr>
                    </thead>
                    <tbody id="participantRows"></tbody>
                </table>
            </div>
            <p class="small mb-3" id="previewSummary" aria-live="polite"></p>
            <p class="small text-muted">Pratinjau dihitung di browser. Angka yang disimpan selalu hasil hitung server.</p>

            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline-secondary" href="/groups/{{ $groupId }}">Batal</a>
            </div>
        </div>
    </form>
@endsection
