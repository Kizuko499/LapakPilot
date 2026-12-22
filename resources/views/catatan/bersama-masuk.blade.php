<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title }} · LapakPilot</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
<main class="mx-auto flex min-h-screen max-w-md items-center p-4">
    <form method="POST" action="/catatan-bersama/{{ $token }}" class="w-full rounded-3xl bg-white p-6 shadow-sm sm:p-8">@csrf
        <p class="font-display text-xl font-bold text-lp-deep">Catatan ini terkunci</p>
        <p class="mt-1 text-sm text-slate-500">Masukkan kata sandi dari pemilik catatan untuk membacanya.</p>
        @if (session('galat'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="alert">{{ session('galat') }}</p>@endif
        <input type="password" name="password" required autofocus placeholder="Kata sandi" class="mt-4 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
        <button class="mt-3 w-full rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Buka catatan</button>
    </form>
</main>
</body>
</html>
