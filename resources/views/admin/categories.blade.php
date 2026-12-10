@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('page', 'admin-categories')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Kelola Kategori</h1>
        <button class="btn btn-primary" type="button" id="addCategoryButton"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kategori</button>
    </div>

    <form class="mb-3" id="categoryFilter" role="search">
        <div class="input-group">
            <input class="form-control" type="search" name="search" placeholder="Cari kategori" aria-label="Cari kategori" maxlength="50">
            <button class="btn btn-outline-secondary" type="submit">Cari</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle bg-white">
            <thead><tr><th>Kategori</th><th>Warna</th><th>Status</th><th class="text-end">Dipakai</th><th class="text-end">Aksi</th></tr></thead>
            <tbody id="categoryRows"></tbody>
        </table>
    </div>
    <nav id="categoryPager" aria-label="Halaman kategori"></nav>

    <x-modal id="category" title="Tambah Kategori">
        <x-field name="name" label="Nama" required maxlength="50" />
        <x-field name="icon" label="Ikon Bootstrap Icons (opsional)" maxlength="50" placeholder="mis. cup-hot" pattern="[a-z0-9-]+" />
        <x-field name="color" label="Warna" type="color" required />
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="f-is_active" name="is_active" value="1" checked>
            <label class="form-check-label" for="f-is_active">Aktif</label>
        </div>
    </x-modal>
@endsection
