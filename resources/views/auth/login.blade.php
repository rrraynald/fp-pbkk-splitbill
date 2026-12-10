@extends('layouts.app')

@section('title', 'Masuk')
@section('page', 'auth')

@section('content')
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Masuk</h1>
                    <form id="authForm" data-action="login">
                        <x-field name="email" label="Email" type="email" required maxlength="150" autocomplete="email" autofocus />
                        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Masuk</button>
                    </form>
                    <p class="text-center small mt-3 mb-0">Belum punya akun? <a href="/register">Daftar</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
