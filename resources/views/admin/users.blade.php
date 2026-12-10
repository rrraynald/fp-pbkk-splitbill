@extends('layouts.app')

@section('title', 'Kelola User')
@section('page', 'admin-users')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Kelola User</h1>
        <button class="btn btn-primary" type="button" id="addUserButton"><i class="bi bi-person-plus" aria-hidden="true"></i> Tambah User</button>
    </div>

    <form class="row g-2 mb-3" id="userFilter" role="search">
        <div class="col-12 col-md-6"><input class="form-control" type="search" name="search" placeholder="Cari nama atau email" aria-label="Cari nama atau email" maxlength="150"></div>
        <div class="col-6 col-md-2">
            <select class="form-select" name="role" aria-label="Role">
                <option value="">Semua role</option><option value="admin">admin</option><option value="user">user</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select class="form-select" name="is_active" aria-label="Status">
                <option value="">Semua status</option><option value="1">Aktif</option><option value="0">Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-grid"><button class="btn btn-outline-secondary" type="submit">Cari</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle bg-white">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Grup</th><th>Terdaftar</th><th class="text-end">Aksi</th></tr></thead>
            <tbody id="userRows"></tbody>
        </table>
    </div>
    <nav id="userPager" aria-label="Halaman user"></nav>

    <x-modal id="user" title="Tambah User">
        <x-field name="name" label="Nama" required maxlength="100" />
        <x-field name="email" label="Email" type="email" required maxlength="150" />
        <x-field name="password" label="Password" type="password" minlength="8" autocomplete="new-password" />
        <div class="mb-3">
            <label class="form-label" for="f-role">Role</label>
            <select class="form-select" id="f-role" name="role" required><option value="user">user</option><option value="admin">admin</option></select>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="f-is_active" name="is_active" value="1" checked>
            <label class="form-check-label" for="f-is_active">Aktif</label>
        </div>
    </x-modal>
@endsection
