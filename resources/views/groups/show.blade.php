@extends('layouts.app')

@section('title', 'Detail Grup')
@section('page', 'group')

@section('content')
    <div id="group" data-group-id="{{ $groupId }}">
        <a href="/groups" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Daftar grup</a>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h1 class="h4 mb-0"><span data-field="name">Memuat...</span> <span class="badge text-bg-secondary fs-6 align-middle" data-field="my_role"></span></h1>
                <p class="text-muted mb-0" data-field="description"></p>
            </div>
            <div class="d-flex gap-2 d-none" id="ownerActions">
                <button class="btn btn-outline-secondary btn-sm" type="button" id="editGroupButton"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</button>
                <button class="btn btn-outline-danger btn-sm" type="button" id="deleteGroupButton"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
            </div>
        </div>

        <ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto text-nowrap" role="tablist">
            @foreach (['expenses' => 'Pengeluaran', 'members' => 'Anggota', 'balances' => 'Saldo', 'settlements' => 'Pelunasan', 'report' => 'Laporan'] as $tab => $label)
                <li class="nav-item" role="presentation">
                    <button @class(['nav-link', 'active' => $loop->first]) id="{{ $tab }}-tab" data-bs-toggle="tab" data-bs-target="#tab-{{ $tab }}"
                            type="button" role="tab" aria-controls="tab-{{ $tab }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            <section class="tab-pane fade show active" id="tab-expenses" role="tabpanel" aria-labelledby="expenses-tab">
                <form class="row g-2 mb-3" id="expenseFilter" role="search">
                    <div class="col-12 col-md-3"><input class="form-control" type="search" name="search" placeholder="Kata kunci" aria-label="Kata kunci" maxlength="150"></div>
                    <div class="col-6 col-md-2"><select class="form-select" name="category_id" aria-label="Kategori"></select></div>
                    <div class="col-6 col-md-2"><select class="form-select" name="paid_by" aria-label="Pembayar"></select></div>
                    <div class="col-6 col-md-2"><input class="form-control" type="date" name="date_from" aria-label="Dari tanggal"></div>
                    <div class="col-6 col-md-2"><input class="form-control" type="date" name="date_to" aria-label="Sampai tanggal"></div>
                    <div class="col-12 col-md-1 d-grid"><button class="btn btn-outline-secondary" type="submit">Filter</button></div>
                </form>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>Total hasil filter: <strong data-field="expense_total">-</strong></div>
                    <a class="btn btn-primary btn-sm" href="/groups/{{ $groupId }}/expenses/create"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Pengeluaran</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle bg-white">
                        <thead><tr><th>Tanggal</th><th>Judul</th><th>Kategori</th><th>Pembayar</th><th class="text-end">Nominal</th></tr></thead>
                        <tbody id="expenseRows"></tbody>
                    </table>
                </div>
                <nav id="expensePager" aria-label="Halaman pengeluaran"></nav>
            </section>

            <section class="tab-pane fade" id="tab-members" role="tabpanel" aria-labelledby="members-tab">
                <form class="row g-2 mb-3 d-none" id="memberForm">
                    <div class="col-12 col-md-3">
                        <select class="form-select" id="memberType" aria-label="Jenis anggota">
                            <option value="email">User terdaftar (email)</option>
                            <option value="name">Tamu (nama saja)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <input class="form-control" type="email" name="email" id="memberInput" placeholder="Email user terdaftar" aria-label="Email atau nama anggota" required maxlength="150">
                    </div>
                    <div class="col-12 col-md-3 d-grid"><button class="btn btn-primary" type="submit"><i class="bi bi-person-plus" aria-hidden="true"></i> Tambah Anggota</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table align-middle bg-white">
                        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th class="text-end">Saldo</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody id="memberRows"></tbody>
                    </table>
                </div>
            </section>

            <section class="tab-pane fade" id="tab-balances" role="tabpanel" aria-labelledby="balances-tab">
                <div class="table-responsive">
                    <table class="table align-middle bg-white">
                        <thead><tr><th>Anggota</th><th class="text-end">Dibayar</th><th class="text-end">Bagian</th><th class="text-end">Dikirim</th><th class="text-end">Diterima</th><th class="text-end">Saldo</th></tr></thead>
                        <tbody id="balanceRows"></tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="h6 mb-0">Saran pelunasan</h2>
                    <button class="btn btn-outline-primary btn-sm" type="button" id="newSettlementButton"><i class="bi bi-cash" aria-hidden="true"></i> Catat Pelunasan</button>
                </div>
                <ul class="list-group" id="suggestionList"></ul>
            </section>

            <section class="tab-pane fade" id="tab-settlements" role="tabpanel" aria-labelledby="settlements-tab">
                <div class="table-responsive">
                    <table class="table align-middle bg-white">
                        <thead><tr><th>Tanggal</th><th>Dari</th><th>Ke</th><th class="text-end">Nominal</th><th>Catatan</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody id="settlementRows"></tbody>
                    </table>
                </div>
                <nav id="settlementPager" aria-label="Halaman pelunasan"></nav>
            </section>

            <section class="tab-pane fade" id="tab-report" role="tabpanel" aria-labelledby="report-tab">
                <form class="row g-2 align-items-end" method="GET" action="/groups/{{ $groupId }}/report/pdf">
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
            </section>
        </div>
    </div>

    <x-modal id="editGroup" title="Ubah Grup">
        <x-field name="name" id="editGroupName" label="Nama grup" required maxlength="100" />
        <x-field name="description" id="editGroupDescription" label="Deskripsi (opsional)" type="textarea" maxlength="255" />
    </x-modal>

    <x-modal id="editMember" title="Ubah Nama Tamu">
        <x-field name="name" id="editMemberName" label="Nama tamu" required maxlength="100" />
    </x-modal>

    <x-modal id="settlement" title="Catat Pelunasan" submit="Tandai Lunas">
        <div class="mb-3">
            <label class="form-label" for="settlementFrom">Pengirim (yang berutang)</label>
            <select class="form-select" id="settlementFrom" name="from_member_id" required></select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="settlementTo">Penerima</label>
            <select class="form-select" id="settlementTo" name="to_member_id" required></select>
        </div>
        <x-field name="amount" id="settlementAmount" label="Nominal (Rp)" type="number" required min="1" step="1" />
        <x-field name="paid_at" id="settlementDate" label="Tanggal bayar" type="date" required />
        <x-field name="note" id="settlementNote" label="Catatan (opsional)" maxlength="255" />
    </x-modal>
@endsection
