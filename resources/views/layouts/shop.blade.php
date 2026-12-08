<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $store->name }} · LapakPilot</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
<div class="mx-auto min-h-screen w-full max-w-md bg-white shadow-sm">
    <header class="bg-lp-sidebar px-5 py-4 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="font-bold">{{ $store->name }}</p>
                <p class="text-xs text-lp-sky">{{ $store->city }} · Toko online</p>
            </div>
            <a href="/toko/pesanan" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium">Pesanan Saya</a>
        </div>
        <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs">
            <span class="h-2 w-2 rounded-full bg-lp-green"></span> Agen AI aktif · balas ±8 detik
        </p>
    </header>
    <main class="px-5 py-4">
        @yield('content')
    </main>
    <footer class="px-5 pb-6 text-center text-[11px] text-slate-400">Ditenagai LapakPilot · Agen AI toko ini bisa membuat pesanan, keputusan sensitif selalu oleh pemilik.</footer>
</div>
</body>
</html>
