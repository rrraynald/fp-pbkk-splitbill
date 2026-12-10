{{-- Mandiri (tanpa layouts.app) agar tetap tampil walau session/DB bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-light">
    <main class="container py-5 text-center">
        <p class="display-4 fw-semibold text-secondary mb-0">{{ $code }}</p>
        <h1 class="h4">{{ $title }}</h1>
        <p class="text-muted">{{ $message }}</p>
        <a class="btn btn-primary" href="{{ url('/') }}"><i class="bi bi-house" aria-hidden="true"></i> Kembali ke beranda</a>
        <button class="btn btn-outline-secondary" type="button" onclick="history.back()">Kembali</button>
    </main>
</body>
</html>
