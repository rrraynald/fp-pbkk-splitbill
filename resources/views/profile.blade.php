@extends('layouts.app')

@section('title', 'Profil')
@section('page', 'profile')

@section('content')
    <h1 class="h4 mb-3">Profil</h1>
    <div class="row g-3">
        <div class="col-lg-6">
            <form class="card border-0 shadow-sm" id="profileForm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Data diri</h2>
                    <x-field name="name" label="Nama" required maxlength="100" value="{{ auth()->user()->name }}" />
                    <x-field name="email" label="Email" type="email" required maxlength="150" value="{{ auth()->user()->email }}" />
                    <button class="btn btn-primary" type="submit">Simpan</button>
                </div>
            </form>
        </div>
        <div class="col-lg-6">
            <form class="card border-0 shadow-sm" id="passwordForm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Ubah password</h2>
                    <x-field name="current_password" label="Password saat ini" type="password" required autocomplete="current-password" />
                    <x-field name="password" label="Password baru" type="password" required minlength="8" autocomplete="new-password" />
                    <x-field name="password_confirmation" label="Ulangi password baru" type="password" required minlength="8" autocomplete="new-password" />
                    <button class="btn btn-primary" type="submit">Ubah Password</button>
                </div>
            </form>
        </div>
    </div>
@endsection
