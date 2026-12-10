@extends('layouts.app')

@section('title', 'Daftar')
@section('page', 'auth')

@section('content')
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Daftar</h1>
                    <form id="authForm" data-action="register">
                        <x-field name="name" label="Nama" required maxlength="100" autocomplete="name" autofocus />
                        <x-field name="email" label="Email" type="email" required maxlength="150" autocomplete="email" />
                        <x-field name="password" label="Password" type="password" required minlength="8" autocomplete="new-password" />
                        <x-field name="password_confirmation" label="Ulangi Password" type="password" required minlength="8" autocomplete="new-password" />
                        <button class="btn btn-primary w-100" type="submit">Daftar</button>
                    </form>
                    <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="/login">Masuk</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
