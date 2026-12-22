<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title }} · Catatan bersama LapakPilot</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
<main class="mx-auto max-w-3xl p-4 sm:p-8">
    <article class="rounded-3xl bg-white p-6 shadow-sm sm:p-10">
        <p class="text-xs font-bold tracking-wide text-slate-400 uppercase">Catatan bersama, hanya-baca</p>
        <h1 class="font-display mt-2 text-3xl font-bold text-lp-deep">{{ $catatan->judul }}</h1>
        <p class="mt-2 text-sm text-slate-400">Diperbarui {{ $catatan->updated_at->translatedFormat('d M Y H:i') }}
            @if ($share->expires_at) · tautan kedaluwarsa {{ $share->expires_at->translatedFormat('d M Y') }} @endif
        </p>
        <div class="isi-catatan mt-5">{!! $html !!}</div>
        @if ($catatan->lampirans->where('jenis', 'foto')->isNotEmpty())
            <h2 class="font-display mt-8 text-lg font-bold text-lp-deep">Galeri</h2>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($catatan->lampirans->where('jenis', 'foto') as $l)
                    <figure>
                        <img src="/catatan-bersama/{{ $token }}/lampiran/{{ $l->id }}" alt="{{ $l->keterangan ?? $l->nama }}" class="h-36 w-full rounded-2xl object-cover" loading="lazy">
                        @if ($l->keterangan)<figcaption class="mt-1 text-xs text-slate-500">{{ $l->keterangan }}</figcaption>@endif
                    </figure>
                @endforeach
            </div>
        @endif
    </article>
    <p class="mt-4 text-center text-xs text-slate-400">Dibagikan lewat LapakPilot. Pemilik bisa mencabut tautan ini kapan saja.</p>
</main>
</body>
</html>
