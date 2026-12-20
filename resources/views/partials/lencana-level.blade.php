{{-- Lencana level pembeli dari pesanan selesai dan hemat nego (data server). Ketuk untuk tab peringkat. --}}
@php $latarGelapLevel = \App\Support\LevelPembeli::latarGelap($level['tingkat']); @endphp
<a href="/toko/pengaturan/level" class="relative block overflow-hidden rounded-3xl border border-transparent p-4 shadow-sm transition hover:ring-2 hover:ring-lp-sky/60" aria-label="Lihat peringkat Level Pembeli">
    <img src="{{ \App\Support\LevelPembeli::latar($level['tingkat']) }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover">
    <span aria-hidden="true" class="pointer-events-none absolute inset-0" style="background:linear-gradient(90deg,{{ $latarGelapLevel ? 'rgba(11,18,38,.55)' : 'rgba(255,255,255,.45)' }},transparent 75%)"></span>
    <div class="relative flex flex-wrap items-center gap-3">
        <img src="{{ \App\Support\LencanaLevelGambar::untuk($level['tingkat']) }}" alt="Lencana {{ $level['nama'] }}" class="ikon-lingkaran h-12 w-12 shrink-0 rounded-full">
        <div class="min-w-0 flex-1 basis-40 leading-tight">
            <p class="text-[11px] font-bold tracking-[0.14em]" style="color:{{ $latarGelapLevel ? '#7dd3fc' : '#1e40af' }}">LEVEL PEMBELI {{ $level['tingkat'] }}</p>
            <p class="font-display break-words text-base font-semibold leading-snug" style="color:{{ $latarGelapLevel ? '#ffffff' : '#172554' }}">{{ $level['nama'] }}</p>
        </div>
        <span class="tnum order-3 w-full shrink-0 rounded-full px-2.5 py-1 text-center text-xs font-semibold backdrop-blur sm:order-none sm:w-auto" style="background:{{ $latarGelapLevel ? 'rgba(255,255,255,.14)' : 'rgba(255,255,255,.65)' }};color:{{ $latarGelapLevel ? '#ffffff' : '#172554' }}">{{ $level['selesai'] }} selesai · hemat Rp{{ number_format($level['hemat'], 0, ',', '.') }}</span>
        <span class="hidden shrink-0 sm:block" style="color:{{ $latarGelapLevel ? 'rgba(255,255,255,.7)' : '#94a3b8' }}" aria-hidden="true">›</span>
    </div>
    @if ($level['berikutnya'])
        <div class="relative mt-3 h-2 overflow-hidden rounded-full" style="background:{{ $latarGelapLevel ? 'rgba(255,255,255,.18)' : 'rgba(30,64,175,.18)' }}">
            <div class="h-full rounded-full {{ $latarGelapLevel ? 'bg-lp-sky' : 'bg-lp-primary' }}" style="width: {{ $level['progres'] }}%"></div>
        </div>
        <p class="relative mt-1.5 text-xs leading-relaxed" style="color:{{ $latarGelapLevel ? 'rgba(255,255,255,.85)' : '#475569' }}">Menuju <b style="color:{{ $latarGelapLevel ? '#ffffff' : '#1e40af' }}">{{ $level['berikutnya'] }}</b>: {{ $level['syarat'] }}. Ketuk untuk melihat semua peringkat dan benefitnya.</p>
    @else
        <p class="relative mt-2 text-xs leading-relaxed" style="color:{{ $latarGelapLevel ? 'rgba(255,255,255,.85)' : '#475569' }}">Level tertinggi. Ketuk untuk melihat semua peringkat dan benefitnya.</p>
    @endif
</a>
