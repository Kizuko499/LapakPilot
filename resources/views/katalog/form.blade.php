@extends('layouts.console')
@section('content')
<div class="lp-form-produk rounded-2xl bg-white p-4 shadow-sm sm:p-6">
    @include('partials.tombol-kembali', ['href' => '/katalog', 'label' => 'Katalog'])
    <p class="font-display mt-3 text-lg font-semibold text-lp-deep">{{ $product->exists ? 'Ubah ' . $product->name : 'Tambah produk' }}</p>
    <p class="mt-1 text-sm text-slate-500">Harga modal dan harga lantai hanya tampil di konsol penjual. Panduan dan info penting tampil sebagai tab di halaman produk bila diaktifkan.</p>
    @if ($product->archived_at)
        <p class="mt-2 rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">Produk ini sedang di arsip. Pulihkan dari katalog saringan Arsip agar tampil lagi ke pembeli.</p>
    @endif
    @if ($product->exists) @include('partials.catatan-terkait', ['jenis' => 'produk', 'targetId' => $product->id, 'storeId' => $product->store_id]) @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? '/katalog/' . $product->id : '/katalog' }}" class="mt-4 space-y-4">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        @include('katalog._media-form')
        <label class="block">
            <span class="text-sm font-medium">Nama produk</span>
            <input name="name" required value="{{ old('name', $product->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Kategori</span>
            <input name="category" list="daftar-kategori-form" value="{{ old('category', $product->category) }}" placeholder="Pilih atau tulis kategori baru" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            <datalist id="daftar-kategori-form">
                @foreach ($daftarKategori ?? [] as $kat)<option value="{{ $kat }}"></option>@endforeach
            </datalist>
        </label>
        <label class="block">
            <span class="text-sm font-medium">Deskripsi (sumber jawaban agen: bahan, ukuran, warna)</span>
            <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description', $product->description) }}</textarea>
        </label>
        <div class="space-y-3 rounded-xl border border-slate-200 p-4">
            <label class="lp-panduan-baris">
                <span class="text-sm font-medium">Tambahkan Panduan <span class="block text-xs font-normal text-slate-400">Tab Panduan di halaman produk, misalnya cara pakai atau panduan ukuran. Mati berarti tab tidak tampil.</span></span>
                <input type="checkbox" name="pakai_panduan" value="1" data-saklar="panduan" @checked(old('pakai_panduan', filled($product->panduan))) class="h-5 w-5 shrink-0 rounded accent-lp-primary">
            </label>
            <textarea name="panduan" data-isi="panduan" rows="4" placeholder="Tulis panduan produk ini..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('panduan', $product->panduan) }}</textarea>
            <label class="lp-panduan-baris border-t border-slate-100 pt-3">
                <span class="text-sm font-medium">Tambahkan Info Penting <span class="block text-xs font-normal text-slate-400">Tab Info Penting, misalnya syarat garansi, ongkir, atau bonus. Mati berarti tab tidak tampil.</span></span>
                <input type="checkbox" name="pakai_info" value="1" data-saklar="info" @checked(old('pakai_info', filled($product->info_penting))) class="h-5 w-5 shrink-0 rounded accent-lp-primary">
            </label>
            <textarea name="info_penting" data-isi="info" rows="4" placeholder="Tulis info penting produk ini..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('info_penting', $product->info_penting) }}</textarea>
        </div>
        <script>
        document.querySelectorAll('[data-saklar]').forEach(function (saklar) {
            var isi = document.querySelector('[data-isi="' + saklar.dataset.saklar + '"]');
            function segar() { isi.classList.toggle('hidden', !saklar.checked); }
            saklar.addEventListener('change', segar); segar();
        });
        </script>
        @php
            $angkaForm = function ($nilai) {
                $bersih = preg_replace('/[^0-9]/', '', (string) $nilai);
                return $bersih === '' ? '' : number_format((int) $bersih, 0, ',', '.');
            };
            $hargaAwal = (int) preg_replace('/[^0-9]/', '', (string) old('price', $product->price));
            $modalAwal = (int) preg_replace('/[^0-9]/', '', (string) old('cost_price', $product->cost_price));
            $lantaiAwal = (int) preg_replace('/[^0-9]/', '', (string) old('floor_price', $product->floor_price));
        @endphp
        <section class="lp-produk-grup" data-form-harga aria-labelledby="judul-harga-margin">
            <div class="lp-produk-grup-kepala">
                <div>
                    <h2 id="judul-harga-margin">Harga dan margin</h2>
                    <p>Harga modal dan lantai hanya untuk konsol penjual.</p>
                </div>
                <span class="lp-produk-grup-chip">Rahasia toko</span>
            </div>
            <div class="lp-form-harga">
                <label class="lp-isian-produk">
                    <span class="lp-label-form">Harga jual</span>
                    <span class="lp-input-satuan"><span aria-hidden="true">Rp</span><input type="text" name="price" required inputmode="numeric" autocomplete="off" data-rupiah data-harga="jual" value="{{ $angkaForm(old('price', $product->price)) }}" placeholder="140.000" aria-describedby="bantu-harga-jual"></span>
                    <span id="bantu-harga-jual" class="lp-bantu-form">Harga yang dilihat pembeli.</span>
                </label>
                @if ($bolehLantai ?? true)
                <label class="lp-isian-produk">
                    <span class="lp-label-form">Harga modal</span>
                    <span class="lp-input-satuan"><span aria-hidden="true">Rp</span><input type="text" name="cost_price" inputmode="numeric" autocomplete="off" data-rupiah data-harga="modal" value="{{ $angkaForm(old('cost_price', $product->cost_price)) }}" placeholder="92.000" aria-describedby="bantu-harga-modal"></span>
                    <span id="bantu-harga-modal" class="lp-bantu-form">Untuk Audit Margin.</span>
                </label>
                <label class="lp-isian-produk">
                    <span class="lp-label-form">Harga lantai</span>
                    <span class="lp-input-satuan"><span aria-hidden="true">Rp</span><input type="text" name="floor_price" inputmode="numeric" autocomplete="off" data-rupiah data-harga="lantai" value="{{ $angkaForm(old('floor_price', $product->floor_price)) }}" placeholder="125.000" aria-describedby="bantu-harga-lantai"></span>
                    <span id="bantu-harga-lantai" class="lp-bantu-form">Batas terendah nego Nara.</span>
                </label>
                @endif
            </div>
            @if ($bolehLantai ?? true)
            <div class="lp-margin-pratinjau" data-margin-pratinjau aria-live="polite">
                <div><span>Margin kotor</span><strong data-margin-nilai>{{ $hargaAwal && $modalAwal ? 'Rp' . number_format($hargaAwal - $modalAwal, 0, ',', '.') : 'Isi harga modal' }}</strong><small data-margin-persen>{{ $hargaAwal && $modalAwal ? number_format(($hargaAwal - $modalAwal) / $hargaAwal * 100, 1, ',', '.') . '% dari harga jual' : 'untuk melihat margin' }}</small></div>
                <div><span>Ruang nego</span><strong data-ruang-nego>{{ $hargaAwal && $lantaiAwal ? 'Rp' . number_format(max(0, $hargaAwal - $lantaiAwal), 0, ',', '.') : 'Isi harga lantai' }}</strong><small data-ruang-persen>{{ $hargaAwal && $lantaiAwal ? number_format(max(0, $hargaAwal - $lantaiAwal) / $hargaAwal * 100, 1, ',', '.') . '% dari harga jual' : 'untuk batas nego' }}</small></div>
                <div><span>Margin di lantai</span><strong data-margin-lantai>{{ $lantaiAwal && $modalAwal ? 'Rp' . number_format($lantaiAwal - $modalAwal, 0, ',', '.') : 'Belum terhitung' }}</strong><small data-margin-lantai-persen>{{ $lantaiAwal && $modalAwal ? number_format(($lantaiAwal - $modalAwal) / $lantaiAwal * 100, 1, ',', '.') . '% dari harga lantai' : 'isi modal dan lantai' }}</small></div>
            </div>
            <p class="lp-harga-peringatan" data-harga-peringatan role="alert" hidden></p>
            @endif
        </section>

        <section class="lp-produk-grup" aria-labelledby="judul-stok-pengiriman">
            <div class="lp-produk-grup-kepala">
                <div>
                    <h2 id="judul-stok-pengiriman">Stok dan pengiriman</h2>
                    <p>Stok untuk etalase, berat untuk ongkir berat dan zona.</p>
                </div>
            </div>
            <div class="lp-form-stok">
                <label class="lp-isian-produk">
                    <span class="lp-label-form">Stok</span>
                    <span class="lp-input-satuan lp-input-satuan-akhir"><input type="hidden" name="stok_awal" value="{{ $product->stock ?? 0 }}"><input type="text" name="stock" required inputmode="numeric" autocomplete="off" data-angka value="{{ $angkaForm(old('stock', $product->stock)) }}" placeholder="0"><span aria-hidden="true">pcs</span></span>
                    <span class="lp-bantu-form">Jumlah siap dijual.</span>
                </label>
                <label class="lp-isian-produk">
                    <span class="lp-label-form">Berat per pcs (gram)</span>
                    <span class="lp-input-satuan lp-input-satuan-akhir"><input type="text" name="weight_gram" inputmode="numeric" autocomplete="off" data-angka value="{{ $angkaForm(old('weight_gram', $product->weight_gram ?? 1000)) }}" placeholder="1.000"><span aria-hidden="true">gram</span></span>
                    <span class="lp-bantu-form">Terisi 1.000 gram sebagai perkiraan jujur bila belum ditimbang. Ubah sesuai timbangan asli.</span>
                </label>
            </div>
        </section>

        <section class="lp-produk-grup" aria-labelledby="judul-status-produk">
            <div class="lp-produk-grup-kepala">
                <div>
                    <h2 id="judul-status-produk">Status produk</h2>
                    <p>Atur nego dan tampil di etalase.</p>
                </div>
            </div>
            <div class="lp-status-produk-grid">
                @if ($bolehLantai ?? true)
                <label class="lp-cek-produk" data-status-nego>
                    <input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $product->negotiable))>
                    <span><strong>Bisa dinego</strong><small data-status-nego-bantu>Sampai harga lantai, tidak pernah di bawahnya.</small></span>
                </label>
                @endif
                <label class="lp-cek-produk">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))>
                    <span><strong>Produk aktif di etalase</strong><small>Nonaktif menyembunyikan produk dari pembeli.</small></span>
                </label>
            </div>
        </section>
        <script>
        (function () {
            var form = document.currentScript.closest('form');
            if (!form) return;
            var rupiah = function (nilai) { return 'Rp' + Math.round(nilai).toLocaleString('id-ID'); };
            var persen = function (nilai, pembagi) { return pembagi ? (nilai / pembagi * 100).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + '%' : '0,0%'; };
            var angka = function (input) { return input ? parseInt((input.value || '').replace(/[^0-9]/g, ''), 10) || 0 : 0; };
            var format = function (input) {
                var nilai = (input.value || '').replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
                input.value = nilai ? Number(nilai).toLocaleString('id-ID') : '';
            };
            form.querySelectorAll('[data-rupiah], [data-angka]').forEach(function (input) {
                format(input);
                input.addEventListener('input', function () { format(input); segar(); });
            });
            var jual = form.querySelector('[data-harga="jual"]');
            var modal = form.querySelector('[data-harga="modal"]');
            var lantai = form.querySelector('[data-harga="lantai"]');
            var nego = form.querySelector('[name="negotiable"]');
            var peringatan = form.querySelector('[data-harga-peringatan]');
            var isi = function (penanda, teks) { var el = form.querySelector(penanda); if (el) el.textContent = teks; };
            function segar() {
                if (!jual || !modal || !lantai) return;
                var h = angka(jual), m = angka(modal), l = angka(lantai), pesan = '';
                isi('[data-margin-nilai]', h && m ? rupiah(h - m) : 'Isi harga modal');
                isi('[data-margin-persen]', h && m ? persen(h - m, h) + ' dari harga jual' : 'untuk melihat margin');
                isi('[data-ruang-nego]', h && l ? rupiah(Math.max(0, h - l)) : 'Isi harga lantai');
                isi('[data-ruang-persen]', h && l ? persen(Math.max(0, h - l), h) + ' dari harga jual' : 'untuk batas nego');
                isi('[data-margin-lantai]', l && m ? rupiah(l - m) : 'Belum terhitung');
                isi('[data-margin-lantai-persen]', l && m ? persen(l - m, l) + ' dari harga lantai' : 'isi modal dan lantai');
                if (h && h < 1000) pesan = 'Harga jual minimal Rp1.000.';
                else if (l && h && l > h) pesan = 'Harga lantai tidak boleh di atas harga jual.';
                else if (l && m && l < m) pesan = 'Harga lantai di bawah harga modal. Nego bisa membuatmu rugi, naikkan harga lantai minimal sama dengan modal.';
                else if (h && m && m > h) pesan = 'Harga modal di atas harga jual. Margin kotor negatif.';
                lantai.setCustomValidity(l && ((h && l > h) || (m && l < m)) ? pesan : '');
                jual.setCustomValidity(h && h < 1000 ? pesan : '');
                if (nego) {
                    nego.disabled = !l;
                    if (!l) nego.checked = false;
                    var bantu = form.querySelector('[data-status-nego-bantu]');
                    if (bantu) bantu.textContent = l ? 'Sampai harga lantai, tidak pernah di bawahnya.' : 'Isi harga lantai dulu untuk mengaktifkan nego.';
                    var kartu = form.querySelector('[data-status-nego]');
                    if (kartu) kartu.classList.toggle('lp-status-mati', !l);
                }
                if (peringatan) { peringatan.textContent = pesan; peringatan.hidden = !pesan; }
            }
            if (nego) nego.addEventListener('change', segar);
            form.addEventListener('submit', function () {
                form.querySelectorAll('[data-rupiah], [data-angka]').forEach(function (input) {
                    input.value = (input.value || '').replace(/[^0-9]/g, '');
                });
            });
            segar();
        })();
        </script>
        @if ($errors->any())
            <div class="rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">
                <p class="font-semibold">Periksa lagi isian ini:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif
        <div class="lp-form-aksi">
            <button class="btn-press bg-lp-primary px-5 text-white hover:bg-lp-deep">Simpan produk</button>
            <a href="/katalog" class="border border-slate-300 px-5 text-lp-deep">Batal</a>
        </div>
    </form>
</div>
@endsection
