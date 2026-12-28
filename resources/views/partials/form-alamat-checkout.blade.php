@php
    $prefixAlamat = $prefixAlamat ?? 'ongkir';
    $alamatsAlamat = $alamats ?? collect();
    $provinsiAwal = old('provinsi', $alamatUtama->provinsi ?? '');
    $kotaAwal = old('kota', $alamatUtama->kota ?? $profil->city ?? '');
    $daftarKota = collect(\App\Support\WilayahIndonesia::KOTA)
        ->merge($alamatsAlamat->pluck('kota'))
        ->push($kotaAwal)
        ->filter(fn ($kota) => trim((string) $kota) !== '')
        ->unique(fn ($kota) => mb_strtolower(trim((string) $kota)))
        ->sort()
        ->values();
@endphp
<div class="lp-alamat-form" data-form-alamat>
    <div class="lp-alamat-grid">
        <label class="lp-alamat-bidang lp-alamat-penuh">
            <span>Nama penerima</span>
            <input name="buyer_name" required maxlength="60" autocomplete="name"
                value="{{ old('buyer_name', $profil->name ?? session('buyer_name')) }}"
                placeholder="Nama yang menerima paket">
        </label>

        @if ($alamatsAlamat->isNotEmpty())
        <label class="lp-alamat-bidang lp-alamat-penuh">
            <span>Alamat tersimpan</span>
            <select name="alamat_id" data-alamat-tersimpan>
                <option value="">Tulis alamat baru</option>
                @foreach ($alamatsAlamat as $a)
                <option value="{{ $a->id }}" @selected((string) old('alamat_id', $a->utama ? $a->id : '') === (string) $a->id)
                    data-alamat="{{ $a->alamat }}" data-kota="{{ $a->kota }}" data-provinsi="{{ $a->provinsi }}">
                    {{ $a->label }} · {{ $a->kota }}{{ $a->utama ? ' · utama' : '' }}
                </option>
                @endforeach
            </select>
        </label>
        @endif

        <label class="lp-alamat-bidang lp-alamat-penuh">
            <span>Alamat lengkap</span>
            <textarea name="alamat" required rows="2" maxlength="300" autocomplete="street-address"
                data-alamat-manual placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan">{{ old('alamat', $alamatUtama->alamat ?? $profil->address ?? '') }}</textarea>
        </label>

        <label class="lp-alamat-bidang">
            <span>Kota atau kabupaten</span>
            <input name="kota" id="{{ $prefixAlamat }}-kota" maxlength="80" autocomplete="address-level2"
                list="daftar-kota-{{ $prefixAlamat }}" value="{{ $kotaAwal }}"
                data-alamat-manual placeholder="Mulai ketik nama kota">
            <datalist id="daftar-kota-{{ $prefixAlamat }}">
                @foreach ($daftarKota as $kota)
                <option value="{{ $kota }}"></option>
                @endforeach
            </datalist>
        </label>

        <label class="lp-alamat-bidang">
            <span>Provinsi</span>
            <select name="provinsi" id="{{ $prefixAlamat }}-provinsi" autocomplete="address-level1" data-alamat-manual>
                <option value="">Pilih provinsi</option>
                @if ($provinsiAwal !== '' && ! in_array($provinsiAwal, \App\Support\WilayahIndonesia::PROVINSI, true))
                <option value="{{ $provinsiAwal }}" selected>{{ $provinsiAwal }}</option>
                @endif
                @foreach (\App\Support\WilayahIndonesia::PROVINSI as $provinsi)
                <option value="{{ $provinsi }}" @selected($provinsiAwal === $provinsi)>{{ $provinsi }}</option>
                @endforeach
            </select>
        </label>

        <label class="lp-alamat-bidang">
            <span>Kode pos <small>opsional</small></span>
            <input name="kode_pos" maxlength="5" inputmode="numeric" pattern="[0-9]{5}"
                autocomplete="postal-code" value="{{ old('kode_pos') }}" data-kode-pos
                placeholder="50241">
        </label>

        <label class="lp-alamat-bidang">
            <span>Patokan <small>opsional</small></span>
            <input name="patokan" maxlength="100" value="{{ old('patokan') }}"
                placeholder="Misalnya dekat masjid, pagar biru">
        </label>

        @if (($tampilTujuan ?? false))
        <label class="lp-alamat-bidang lp-alamat-penuh">
            <span>Pengirimanmu</span>
            <select name="tujuan">
                <option value="semarang" @selected(old('tujuan') === 'semarang')>Dalam kota toko</option>
                <option value="luar" @selected(old('tujuan') === 'luar')>Luar kota</option>
            </select>
        </label>
        @endif
    </div>
</div>
<script>
(function () {
    var akar = document.currentScript.previousElementSibling;
    if (!akar || !akar.matches('[data-form-alamat]')) return;
    var tersimpan = akar.querySelector('[data-alamat-tersimpan]');
    var alamat = akar.querySelector('textarea[name="alamat"]');
    var kota = akar.querySelector('input[name="kota"]');
    var provinsi = akar.querySelector('select[name="provinsi"]');
    var kodePos = akar.querySelector('[data-kode-pos]');
    var sedangMengisi = false;

    function kabari(el) {
        if (!el) return;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    if (tersimpan) {
        tersimpan.addEventListener('change', function () {
            var pilihan = tersimpan.options[tersimpan.selectedIndex];
            if (!pilihan || !pilihan.value) return;
            sedangMengisi = true;
            if (alamat) alamat.value = pilihan.dataset.alamat || '';
            if (kota) kota.value = pilihan.dataset.kota || '';
            if (provinsi) provinsi.value = pilihan.dataset.provinsi || '';
            sedangMengisi = false;
            kabari(kota);
            kabari(provinsi);
        });

        // Begitu alamat diedit sendiri, pilihan tersimpan dilepas supaya
        // isian terbaru yang dipakai, bukan alamat lama yang menimpa diam-diam.
        akar.querySelectorAll('[data-alamat-manual]').forEach(function (el) {
            el.addEventListener('input', function () {
                if (!sedangMengisi && tersimpan.value) tersimpan.value = '';
            });
            el.addEventListener('change', function () {
                if (!sedangMengisi && tersimpan.value && el === provinsi) tersimpan.value = '';
            });
        });
    }

    if (kodePos) {
        kodePos.addEventListener('input', function () {
            kodePos.value = kodePos.value.replace(/\D/g, '').slice(0, 5);
        });
    }
})();
</script>
