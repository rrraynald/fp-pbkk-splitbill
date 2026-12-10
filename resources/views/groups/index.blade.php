@extends('layouts.app')

@section('title', 'Grup')
@section('page', 'groups')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Grup Saya</h1>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#createGroup">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Buat Grup
        </button>
    </div>

    <form class="mb-3" id="searchForm" role="search">
        <div class="input-group">
            <input class="form-control" type="search" name="search" placeholder="Cari nama grup" aria-label="Cari nama grup" maxlength="100">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Cari</button>
        </div>
    </form>

    <div class="row g-3" id="groupList"></div>
    <nav class="mt-3" id="groupPager" aria-label="Halaman grup"></nav>

    <x-modal id="createGroup" title="Buat Grup">
        <x-field name="name" label="Nama grup" required maxlength="100" />
        <x-field name="description" label="Deskripsi (opsional)" type="textarea" maxlength="255" />
    </x-modal>
@endsection
