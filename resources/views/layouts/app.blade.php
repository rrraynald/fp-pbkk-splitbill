<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SplitBill') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light" data-page="@yield('page')">
    <nav class="navbar navbar-expand-lg bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ url('/') }}"><i class="bi bi-receipt" aria-hidden="true"></i> {{ config('app.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                @auth
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item"><a @class(['nav-link', 'active' => request()->is('dashboard')]) href="/dashboard">Dashboard</a></li>
                        <li class="nav-item"><a @class(['nav-link', 'active' => request()->is('groups*')]) href="/groups">Grup</a></li>
                        @if (auth()->user()->isAdmin())
                            <li class="nav-item dropdown">
                                <a @class(['nav-link dropdown-toggle', 'active' => request()->is('admin*')]) href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Admin</a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/admin/dashboard">Dashboard Admin</a></li>
                                    <li><a class="dropdown-item" href="/admin/users">Kelola User</a></li>
                                    <li><a class="dropdown-item" href="/admin/categories">Kelola Kategori</a></li>
                                    <li><a class="dropdown-item" href="/admin/groups">Monitoring Grup</a></li>
                                    <li><a class="dropdown-item" href="/admin/reports">Laporan Global</a></li>
                                </ul>
                            </li>
                        @endif
                    </ul>
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle" aria-hidden="true"></i> {{ auth()->user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/profile">Profil</a></li>
                                <li><button class="dropdown-item" type="button" id="logoutButton">Keluar</button></li>
                            </ul>
                        </li>
                    </ul>
                @else
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="/login">Masuk</a></li>
                        <li class="nav-item"><a class="nav-link" href="/register">Daftar</a></li>
                    </ul>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>

    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="confirmModalLabel">Konfirmasi Hapus</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" data-field="message"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" data-confirm>Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>
</body>
</html>
