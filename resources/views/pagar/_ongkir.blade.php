<section class="nara-seksi" data-lipat-seksi="ongkir" aria-labelledby="judul-ongkir-nara">
    <div class="nara-seksi-kepala">
        <div class="min-w-0">
            <h3 id="judul-ongkir-nara" class="font-display">Ongkir toko</h3>
            <p>Mode flat lama tetap jadi bawaan. Mode berat dan zona menghitung ongkir dari berat keranjang dan kota tujuan pembeli, selalu di server. Nama dan kota toko diatur di Profil pengguna.</p>
        </div>
        <button type="button" class="nara-seksi-lipat" data-lipat-tombol aria-expanded="true" aria-controls="isi-ongkir-nara" aria-label="Tutup bagian Ongkir toko">
            <span data-lipat-label>Tutup</span><svg class="nara-seksi-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    </div>
    <div class="nara-seksi-isi" id="isi-ongkir-nara"><div class="nara-seksi-isi-dalam">
    <form method="POST" action="/profil-toko/ongkir" class="mt-4 space-y-5">
        @csrf
        <fieldset>
            <legend class="text-sm font-medium">Mode ongkir</legend>
            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-3.5 py-3 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
                    <input type="radio" name="shipping_mode" value="flat" @checked(($lpStore->shipping_mode ?? 'flat') !== 'berat') class="mt-0.5 h-4 w-4 shrink-0 accent-lp-primary">
                    <span class="text-sm font-semibold">Flat dalam dan luar kota
                        <span class="block text-xs font-normal text-slate-500">Cara lama, satu tarif per pesanan toko. Aman bila belum mau mengatur zona.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-3.5 py-3 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
                    <input type="radio" name="shipping_mode" value="berat" @checked(($lpStore->shipping_mode ?? 'flat') === 'berat') class="mt-0.5 h-4 w-4 shrink-0 accent-lp-primary">
                    <span class="text-sm font-semibold">Berat dan zona
                        <span class="block text-xs font-normal text-slate-500">Tarif per kg pertama dan kg berikutnya menurut zona tujuan. Berat dibulatkan ke atas per kg.</span>
                    </span>
                </label>
            </div>
        </fieldset>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium">Ongkir flat dalam kota (Rp)</span>
                <input type="number" name="shipping_local_fee" required min="0" step="500" value="{{ old('shipping_local_fee', $lpStore->shipping_local_fee) }}" data-rp="rp-local" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Terbaca: <span id="rp-local" class="tnum font-medium text-lp-deep">Rp{{ number_format($lpStore->shipping_local_fee, 0, ',', '.') }}</span>. Tetap dipakai sebagai cadangan bila zona belum cocok.</span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Ongkir flat luar kota (Rp)</span>
                <input type="number" name="shipping_outside_fee" required min="0" step="500" value="{{ old('shipping_outside_fee', $lpStore->shipping_outside_fee) }}" data-rp="rp-luar" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Terbaca: <span id="rp-luar" class="tnum font-medium text-lp-deep">Rp{{ number_format($lpStore->shipping_outside_fee, 0, ',', '.') }}</span></span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Provinsi toko</span>
                <input name="province" maxlength="80" value="{{ old('province', $lpStore->province) }}" placeholder="Misalnya Jawa Tengah" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Menentukan zona sepulau dan luar pulau. Kota toko saat ini {{ $lpStore->city }}.</span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Gratis ongkir mulai belanja (Rp)</span>
                <input type="number" name="shipping_free_threshold" min="0" step="1000" value="{{ old('shipping_free_threshold', $lpStore->shipping_free_threshold) }}" placeholder="Kosongkan bila tidak ada" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Subtotal barang dari toko ini mencapai angka itu, ongkir jadi Rp0. Kupon gratis ongkir tetap berlaku seperti biasa.</span>
            </label>
        </div>
        <div>
            <p class="text-sm font-semibold">Zona tarif per kg</p>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">Urutan cocok: dalam kota toko, lalu daftar kota atau provinsi khusus, lalu sepulau, terakhir luar pulau. Contoh tarif kg pertama Rp10.000 dan berikutnya Rp5.000 berarti 2,3 kg dihitung 3 kg, total Rp20.000. Berat produk diatur di form Katalog, produk yang belum ditimbang dihitung perkiraan 1 kg per pcs dan ditandai di rincian pembeli.</p>
            <div id="daftar-zona-ongkir" class="mt-3 space-y-3">
                @forelse (($lpStore->zonaOngkir ?? collect()) as $i => $z)
                    @include('pagar._ongkir-zona-baris', ['i' => $i, 'z' => $z])
                @empty
                    @include('pagar._ongkir-zona-baris', ['i' => 0, 'z' => (object) ['id' => null, 'nama' => 'Dalam kota', 'jenis' => 'dalam_kota', 'kota_list' => null, 'provinsi_list' => null, 'tarif_kg_pertama' => $lpStore->shipping_local_fee, 'tarif_kg_berikutnya' => $lpStore->shipping_local_fee, 'aktif' => true]])
                    @include('pagar._ongkir-zona-baris', ['i' => 1, 'z' => (object) ['id' => null, 'nama' => 'Sepulau', 'jenis' => 'sepulau', 'kota_list' => null, 'provinsi_list' => null, 'tarif_kg_pertama' => $lpStore->shipping_outside_fee, 'tarif_kg_berikutnya' => $lpStore->shipping_outside_fee, 'aktif' => true]])
                    @include('pagar._ongkir-zona-baris', ['i' => 2, 'z' => (object) ['id' => null, 'nama' => 'Luar pulau', 'jenis' => 'luar_pulau', 'kota_list' => null, 'provinsi_list' => null, 'tarif_kg_pertama' => $lpStore->shipping_outside_fee, 'tarif_kg_berikutnya' => $lpStore->shipping_outside_fee, 'aktif' => true]])
                @endforelse
            </div>
            <button type="button" id="tambah-zona-ongkir" class="btn-press mt-3 rounded-full border border-lp-deep/30 px-4 py-1.5 text-xs font-semibold text-lp-deep">Tambah zona khusus</button>
        </div>
        <div>
            <p class="text-sm font-semibold">Kurir pilihan pembeli</p>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">Opsional. Pembeli memilih kurir di checkout, biaya dasarnya ditambah ke ongkir. Kosongkan semua bila toko hanya memakai satu pengiriman.</p>
            <div id="daftar-kurir-ongkir" class="mt-3 space-y-2">
                @forelse ((\App\Support\OngkirToko::kurirToko($lpStore)) as $i => $k)
                    @include('pagar._ongkir-kurir-baris', ['i' => $i, 'k' => $k])
                @empty
                    @include('pagar._ongkir-kurir-baris', ['i' => 0, 'k' => ['nama' => '', 'biaya_dasar' => 0]])
                @endforelse
            </div>
            <button type="button" id="tambah-kurir-ongkir" class="btn-press mt-3 rounded-full border border-lp-deep/30 px-4 py-1.5 text-xs font-semibold text-lp-deep">Tambah kurir</button>
        </div>
        @if ($errors->any())
            <p class="rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</p>
        @endif
        <div class="nara-seksi-aksi"><button class="btn-press nara-seksi-simpan">Simpan ongkir</button></div>
    </form>
    <form method="POST" action="/profil-toko/ongkir/simulasi" class="mt-6 rounded-2xl border border-slate-200 p-4">
        @csrf
        <p class="text-sm font-semibold">Simulasi tarif</p>
        <p class="mt-1 text-xs text-slate-500">Pratinjau memakai pengaturan yang sudah tersimpan dan mesin hitung yang sama dengan checkout pembeli.</p>
        <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-5">
            <label class="block"><span class="text-xs font-medium text-slate-500">Kota tujuan</span>
                <input name="sim_kota" maxlength="80" value="{{ old('sim_kota') }}" placeholder="{{ $lpStore->city }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Provinsi tujuan</span>
                <input name="sim_provinsi" maxlength="80" value="{{ old('sim_provinsi') }}" placeholder="Misalnya Jawa Timur" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Berat total (gram)</span>
                <input type="number" name="sim_berat_gram" required min="1" max="1000000" value="{{ old('sim_berat_gram', 1500) }}" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Subtotal belanja (Rp)</span>
                <input type="number" name="sim_subtotal" min="0" step="1000" value="{{ old('sim_subtotal', 100000) }}" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kurir</span>
                <input name="sim_kurir" maxlength="60" value="{{ old('sim_kurir') }}" placeholder="Bawaan toko" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
        </div>
        <button class="btn-press mt-3 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Hitung simulasi</button>
        @if (session('simulasiOngkir'))
            <div class="mt-3 rounded-xl bg-lp-sky/15 px-4 py-3 text-sm" role="status">
                <p class="font-semibold text-lp-ink">Hasil simulasi: ongkir Rp{{ number_format(session('simulasiOngkir')['fee'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ ucfirst(session('simulasiOngkir')['label']) }}. Berat {{ number_format(session('simulasiOngkir')['berat_gram'], 0, ',', '.') }} gram dihitung {{ session('simulasiOngkir')['kg_ditagih'] }} kg.</p>
            </div>
        @endif
    </form>
    </div></div>
</section>
<template id="templat-zona-ongkir">
    @include('pagar._ongkir-zona-baris', ['i' => '__I__', 'z' => (object) ['id' => null, 'nama' => '', 'jenis' => 'khusus', 'kota_list' => null, 'provinsi_list' => null, 'tarif_kg_pertama' => 0, 'tarif_kg_berikutnya' => 0, 'aktif' => true]])
</template>
<template id="templat-kurir-ongkir">
    @include('pagar._ongkir-kurir-baris', ['i' => '__I__', 'k' => ['nama' => '', 'biaya_dasar' => 0]])
</template>
<script>
(function () {
    function tambah(idDaftar, idTemplat, idTombol) {
        var daftar = document.getElementById(idDaftar);
        var templat = document.getElementById(idTemplat);
        var tombol = document.getElementById(idTombol);
        if (!daftar || !templat || !tombol) return;
        tombol.addEventListener('click', function () {
            var i = daftar.children.length;
            var wadah = document.createElement('div');
            wadah.innerHTML = templat.innerHTML.replaceAll('__I__', String(i));
            while (wadah.firstElementChild) daftar.appendChild(wadah.firstElementChild);
            var input = daftar.lastElementChild.querySelector('input');
            if (input) input.focus();
        });
    }
    tambah('daftar-zona-ongkir', 'templat-zona-ongkir', 'tambah-zona-ongkir');
    tambah('daftar-kurir-ongkir', 'templat-kurir-ongkir', 'tambah-kurir-ongkir');
})();
</script>
