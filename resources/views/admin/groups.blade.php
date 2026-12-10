@extends('layouts.app')

@section('title', 'Monitoring Grup')
@section('page', 'admin-groups')

@section('content')
    <h1 class="h4 mb-3">Monitoring Grup</h1>
    <form class="mb-3" id="groupFilter" role="search">
        <div class="input-group">
            <input class="form-control" type="search" name="search" placeholder="Cari nama grup" aria-label="Cari nama grup" maxlength="100">
            <button class="btn btn-outline-secondary" type="submit">Cari</button>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white">
            <thead><tr><th>Grup</th><th>Owner</th><th class="text-end">Anggota</th><th class="text-end">Total</th><th>Dibuat</th></tr></thead>
            <tbody id="groupRows"></tbody>
        </table>
    </div>
    <nav id="groupPager" aria-label="Halaman grup"></nav>
@endsection
