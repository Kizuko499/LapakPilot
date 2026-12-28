@php
    $produkPantau = $product ?? $produk ?? null;
    $konteksPantau = $konteks ?? 'produk';
    $pantauHarga = $pantauHarga ?? ($produkPantau ? \App\Support\PantauHarga::untukProduk(auth()->user(), $produkPantau) : null);
    $aktifPantau = $pantauHarga && $pantauHarga->pantauHargaAktif();
    $targetAwal = $aktifPantau && $pantauHarga->harga_target
        ? (int) $pantauHarga->harga_target
        : \App\Support\PantauHarga::targetPersen((int) $produkPantau->price, 10);
    $persenAwal = $aktifPantau && $pantauHarga->persen_target ? (int) $pantauHarga->persen_target : 10;
    $idPantau = 'pantau-harga-' . $konteksPantau . '-' . $produkPantau->id;
    $relAwal = $produkPantau->price > 0 ? max(4, min(96, (int) round($targetAwal / $produkPantau->price * 100))) : 72;
@endphp
@if ($produkPantau && auth()->check() && ! auth()->user()->akunPenjual() && ! auth()->user()->adminPlatform())
<section id="{{ $idPantau }}" data-pantau-harga class="lp-pantau-kartu mt-3" aria-label="Pantau Harga {{ $produkPantau->name }}">
    <div class="flex items-start gap-3.5">
        @include('partials.bila-avatar', ['ukuran' => 52])
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h3 class="font-display text-lg font-bold text-lp-ink sm:text-xl">{{ $aktifPantau ? 'Pantauan aktif' : 'Jangan lewatkan harga terbaiknya' }}</h3>
                @if ($aktifPantau)
                    <span class="lp-pantau-badge"><i></i>Aktif</span>
                @endif
            </div>
            <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
                @if ($aktifPantau)
                    Kami cek harga katalog, kupon yang layak untukmu, dan deal nego milikmu. Berlaku sampai {{ $pantauHarga->berlaku_sampai?->translatedFormat('d M Y') }}.
                @else
                    Bila kabari saat {{ $produkPantau->name }} mencapai target pilihanmu. Harga tidak dijanjikan pasti turun.
                @endif
            </p>
        </div>
        <button type="button" data-pantau-lipat aria-expanded="true" aria-label="Tutup kartu Pantau Harga" class="lp-pantau-lipat"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg></button>
        <div class="lp-pantau-produk">
            @if ($produkPantau->image && \App\Support\MediaProduk::tampil($produkPantau->image))
                <img src="{{ $produkPantau->image }}" alt="{{ $produkPantau->name }}">
            @endif
            <div class="min-w-0">
                <b class="block truncate text-[13px] text-lp-ink">{{ $produkPantau->name }}</b>
                <span class="block truncate text-[11.5px] text-slate-500">{{ $produkPantau->store?->name }}</span>
            </div>
        </div>
    </div>

    <div class="lp-pantau-ringkas" data-pantau-ringkas>
        <span class="lp-pantau-titik"></span>
        <span class="min-w-0 flex-1"><b>{{ $aktifPantau ? 'Pantauan aktif' : 'Pantau Harga' }}, target Rp{{ number_format($targetAwal, 0, ',', '.') }}</b><small>Harga sekarang Rp{{ number_format($produkPantau->price, 0, ',', '.') }}. {{ $aktifPantau ? 'Kami kabari saat target tercapai.' : 'Buka untuk mulai memantau.' }}</small></span>
        <button type="button" data-pantau-lipat class="lp-pantau-buka">Buka</button>
    </div>
    <form method="POST" action="/toko/produk/{{ $produkPantau->id }}/pantau-harga" data-form-pantau-harga class="lp-pantau-isi">
    <div class="lp-pantau-perjalanan">
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2.5 sm:gap-4">
            <div class="min-w-0">
                <small class="block text-[10px] font-extrabold tracking-wider text-slate-500 uppercase">Harga sekarang</small>
                <strong class="tnum font-display mt-1.5 block truncate text-xl text-lp-ink sm:text-[28px]">Rp{{ number_format($produkPantau->price, 0, ',', '.') }}</strong>
                <span class="mt-1 block text-[11px] text-slate-500">Harga publik toko</span>
            </div>
            <span class="lp-pantau-panah" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </span>
            <div class="min-w-0 text-right">
                <small class="block text-[10px] font-extrabold tracking-wider text-slate-500 uppercase">Target kamu</small>
                <strong data-target-label class="tnum font-display mt-1.5 block truncate text-xl text-lp-deep sm:text-[28px]">Rp{{ number_format($targetAwal, 0, ',', '.') }}</strong>
                <span class="mt-1 block text-[11px] text-slate-500">Kabari saat tercapai</span>
            </div>
        </div>
        <div class="mt-5" aria-hidden="true">
            <div class="lp-pantau-rel">
                <span class="isi-rel" data-rel-isi style="width:{{ $relAwal }}%"></span>
                <i class="knop-rel" data-rel-knop style="left:{{ $relAwal }}%"></i>
            </div>
            <div class="mt-2.5 flex justify-between text-[11px] font-bold text-slate-500">
                <span>Harga awal</span>
                <span data-target-keterangan>Turun {{ $persenAwal }}% dari harga sekarang</span>
                <span>Target</span>
            </div>
        </div>

            @csrf
            <input type="hidden" name="kembali" value="{{ request()->getRequestUri() }}">
            <input type="hidden" name="persen_target" value="{{ $persenAwal }}" data-persen-target>
            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="Pilihan target harga">
                @foreach ([5, 10, 15] as $persen)
                    @php $targetPersen = \App\Support\PantauHarga::targetPersen((int) $produkPantau->price, $persen); @endphp
                    <button type="button" data-pilih-target data-persen="{{ $persen }}" data-target="{{ $targetPersen }}"
                        class="btn-press lp-pantau-pilih {{ $persenAwal === $persen ? 'aktif' : '' }}">
                        Turun {{ $persen }}%
                    </button>
                @endforeach
                <button type="button" data-atur-sendiri class="btn-press lp-pantau-pilih">Atur sendiri</button>
                <span data-hemat-label class="tnum lp-pantau-hemat sm:ml-auto">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    Hemat Rp{{ number_format(max(0, $produkPantau->price - $targetAwal), 0, ',', '.') }}
                </span>
            </div>
            <label data-target-custom class="mt-3 hidden">
                <span class="mb-1.5 block text-xs font-bold text-slate-600">Target harga sendiri</span>
                <span class="lp-pantau-input-wrap flex items-center rounded-2xl border border-slate-300 bg-white px-3.5">
                    <span class="text-sm font-bold text-slate-500">Rp</span>
                    <input type="number" name="harga_target" min="1000" max="{{ max(1000, $produkPantau->price - 1) }}" step="500"
                        value="{{ $targetAwal }}" inputmode="numeric" data-input-target
                        class="tnum min-w-0 flex-1 bg-transparent px-2 py-3 text-base font-bold text-lp-ink outline-none">
                </span>
            </label>
    </div>

    <div class="mt-4 grid items-stretch gap-4 {{ $aktifPantau ? 'lg:grid-cols-[minmax(0,1.35fr)_minmax(260px,.65fr)]' : '' }}">
        <div class="lp-pantau-grup" aria-label="Pengaturan notifikasi">
            <label class="lp-pantau-baris">
                <span class="lp-pantau-ikon-kecil"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg></span>
                <span class="min-w-0 flex-1">
                    <b class="block text-[13.5px] text-lp-ink">Notifikasi aplikasi</b>
                    <span class="mt-0.5 block text-[11.5px] leading-snug text-slate-500">Kabar utama saat target tercapai.</span>
                </span>
                <span class="lp-pantau-toggle">
                    <input type="checkbox" name="kabari_aplikasi" value="1" aria-label="Notifikasi aplikasi" @checked(! $aktifPantau || $pantauHarga->kabari_aplikasi)>
                    <span class="rel-toggle"></span>
                    <span class="knop"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                </span>
            </label>
            <label class="lp-pantau-baris">
                <span class="lp-pantau-ikon-kecil"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                <span class="min-w-0 flex-1">
                    <b class="block text-[13.5px] text-lp-ink">Email</b>
                    <span class="mt-0.5 block text-[11.5px] leading-snug text-slate-500">Cadangan bila aplikasi tidak dibuka.</span>
                </span>
                <span class="lp-pantau-toggle">
                    <input type="checkbox" name="kabari_email" value="1" aria-label="Email" @checked($aktifPantau && $pantauHarga->kabari_email)>
                    <span class="rel-toggle"></span>
                    <span class="knop"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                </span>
            </label>
            <label class="lp-pantau-baris">
                <span class="lp-pantau-ikon-kecil"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <span class="min-w-0 flex-1">
                    <b class="block text-[13.5px] text-lp-ink">Kabari sekali saja</b>
                    <span class="mt-0.5 block text-[11.5px] leading-snug text-slate-500">Berhenti sesudah target pertama tercapai.</span>
                </span>
                <span class="lp-pantau-toggle">
                    <input type="checkbox" name="sekali_saja" value="1" aria-label="Kabari sekali saja" @checked(! $aktifPantau || $pantauHarga->sekali_saja)>
                    <span class="rel-toggle"></span>
                    <span class="knop"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                </span>
            </label>
        </div>

        @if ($aktifPantau)
            <aside class="lp-pantau-status">
                <small class="block text-[10px] font-extrabold tracking-wider text-sky-200 uppercase">Status pantauan</small>
                <h4 class="font-display mt-2 text-lg font-bold text-white">{{ $pantauHarga->notifikasi_pada ? 'Target tercapai' : 'Menunggu harga turun' }}</h4>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-blue-100">
                    {{ $pantauHarga->notifikasi_pada ? 'Harga sudah mencapai targetmu. Cek produknya sebelum berubah lagi.' : 'Harga masih di atas target. Kami tetap mengecek katalog, kupon, dan deal nego milikmu.' }}
                </p>
                <div class="lp-pantau-meta">
                    <div>
                        <span class="block text-[10px] font-extrabold tracking-wide text-sky-200 uppercase">Terakhir dicek</span>
                        <b class="mt-1 block text-[12.5px] text-white">{{ $pantauHarga->terakhir_dicek_pada?->diffForHumans() ?? 'Baru saja' }}</b>
                    </div>
                    <div>
                        <span class="block text-[10px] font-extrabold tracking-wide text-sky-200 uppercase">Berlaku sampai</span>
                        <b class="mt-1 block text-[12.5px] text-white">{{ $pantauHarga->berlaku_sampai?->translatedFormat('d M Y') }}</b>
                    </div>
                </div>
            </aside>
        @endif
    </div>

    <p class="mt-4 flex gap-2 text-[11.5px] leading-relaxed text-slate-500">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        Target memakai harga publik. Kupon atau deal nego yang membuat harga akhir mencapai target juga dihitung, tanpa membuka batas harga penjual.
    </p>
    <div class="mt-4 grid gap-3 {{ $aktifPantau ? 'sm:grid-cols-[minmax(0,1fr)_auto]' : '' }}">
        <button type="submit" class="btn-press lp-pantau-utama">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
            {{ $aktifPantau ? 'Ubah Target' : 'Tunggu Diskon' }}
        </button>
        @if ($aktifPantau)
            <button type="submit" formaction="/toko/pantau-harga/{{ $pantauHarga->id }}/berhenti" class="btn-press lp-pantau-berhenti sm:w-auto">Berhenti Memantau</button>
        @endif
    </div>
    </form>
</section>
<script>
(function () {
    var akar = document.getElementById(@json($idPantau));
    if (!akar || akar.dataset.pantauSiap) return;
    akar.dataset.pantauSiap = '1';
    akar.querySelectorAll('[data-pantau-lipat]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var tertutup = akar.classList.toggle('tertutup');
            akar.querySelectorAll('[data-pantau-lipat][aria-expanded]').forEach(function (x) {
                x.setAttribute('aria-expanded', String(!tertutup));
                x.setAttribute('aria-label', tertutup ? 'Buka kartu Pantau Harga' : 'Tutup kartu Pantau Harga');
            });
        });
    });
    var harga = {{ (int) $produkPantau->price }};
    var label = akar.querySelector('[data-target-label]');
    var hemat = akar.querySelector('[data-hemat-label]');
    var keterangan = akar.querySelector('[data-target-keterangan]');
    var persenInput = akar.querySelector('[data-persen-target]');
    var custom = akar.querySelector('[data-target-custom]');
    var input = akar.querySelector('[data-input-target]');
    var relIsi = akar.querySelector('[data-rel-isi]');
    var relKnop = akar.querySelector('[data-rel-knop]');
    function rupiah(n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); }
    function tampil(target, teks) {
        target = Math.max(0, Math.min(harga - 1, Number(target || 0)));
        label.textContent = rupiah(target);
        hemat.innerHTML = '<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg> Hemat ' + rupiah(Math.max(0, harga - target));
        keterangan.textContent = teks;
        input.value = target;
        var persenRel = harga > 0 ? Math.max(4, Math.min(96, Math.round(target / harga * 100))) : 72;
        relIsi.style.width = persenRel + '%';
        relKnop.style.left = persenRel + '%';
    }
    akar.querySelectorAll('[data-pilih-target]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            akar.querySelectorAll('[data-pilih-target]').forEach(function (x) { x.classList.remove('aktif'); });
            tombol.classList.add('aktif');
            persenInput.value = tombol.dataset.persen;
            custom.classList.add('hidden');
            tampil(tombol.dataset.target, 'Turun ' + tombol.dataset.persen + '% dari harga sekarang');
        });
    });
    akar.querySelector('[data-atur-sendiri]').addEventListener('click', function () {
        akar.querySelectorAll('[data-pilih-target]').forEach(function (x) { x.classList.remove('aktif'); });
        persenInput.value = '';
        custom.classList.remove('hidden');
        input.focus({ preventScroll: true });
        tampil(input.value, 'Target pilihanmu sendiri');
    });
    input.addEventListener('input', function () {
        persenInput.value = '';
        tampil(input.value, 'Target pilihanmu sendiri');
    });
})();
</script>
@endif
