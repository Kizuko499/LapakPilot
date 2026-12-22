<?php
namespace App\Http\Controllers;
use App\Services\Asisten\AsistenToko;
use Illuminate\Http\Request;
class AsistenController extends Controller {
    /** Banyak obrolan per peran di sesi: daftar riwayat chat dan chat baru. */
    private function chats(string $peran): array {
        $chats = session('asisten_' . $peran . '_chats', []);
        if ($chats === [] && session('asisten_' . $peran)) {
            $chats = [['id' => 'lama', 'judul' => 'Obrolan sebelumnya', 'riwayat' => session('asisten_' . $peran)]];
            session(['asisten_' . $peran . '_chats' => $chats, 'asisten_' . $peran . '_aktif' => 'lama']);
        }
        return $chats;
    }
    private function aktif(string $peran): ?array {
        $id = session('asisten_' . $peran . '_aktif');
        foreach ($this->chats($peran) as $c) if ($c['id'] === $id) return $c;
        return null;
    }
    private function simpan(string $peran, array $riwayat, string $pesanPertama): void {
        $chats = $this->chats($peran);
        $id = session('asisten_' . $peran . '_aktif');
        $ketemu = false;
        foreach ($chats as $i => $c) {
            if ($c['id'] === $id) {
                $c['riwayat'] = array_slice($riwayat, -100);
                unset($chats[$i]);
                array_unshift($chats, $c);
                $ketemu = true;
                break;
            }
        }
        if (! $ketemu) {
            $id = uniqid('chat');
            array_unshift($chats, ['id' => $id, 'judul' => mb_substr($pesanPertama, 0, 42),
                'riwayat' => array_slice($riwayat, -100)]);
            session(['asisten_' . $peran . '_aktif' => $id]);
        }
        session(['asisten_' . $peran . '_chats' => array_slice($chats, 0, 8)]);
    }
    private function pilihChat(string $peran, ?string $id): void {
        if (! $id) return;
        foreach ($this->chats($peran) as $c) {
            if ($c['id'] === $id) { session(['asisten_' . $peran . '_aktif' => $id]); return; }
        }
    }
    public function hapusPenjual(string $id) { return $this->hapus('penjual', $id, '/asisten'); }
    public function hapusPembeli(string $id) { return $this->hapus('pembeli', $id, '/toko/asisten'); }
    private function hapus(string $peran, string $id, string $tujuan) {
        $chats = array_values(array_filter($this->chats($peran), fn ($c) => $c['id'] !== $id));
        session(['asisten_' . $peran . '_chats' => $chats]);
        if (session('asisten_' . $peran . '_aktif') === $id) session(['asisten_' . $peran . '_aktif' => null]);
        return redirect($tujuan)->with('sukses', 'Riwayat chat dihapus.');
    }
    public function ubahPenjual(\Illuminate\Http\Request $request, string $id) { return $this->ubah($request, 'penjual', $id, '/asisten'); }
    public function ubahPembeli(\Illuminate\Http\Request $request, string $id) { return $this->ubah($request, 'pembeli', $id, '/toko/asisten'); }
    private function ubah(\Illuminate\Http\Request $request, string $peran, string $id, string $tujuan) {
        $aksi = $request->input('aksi');
        $chats = $this->chats($peran);
        foreach ($chats as $i => $c) {
            if ($c['id'] !== $id) continue;
            if ($aksi === 'pin') $chats[$i]['pin'] = ! ($c['pin'] ?? false);
            if ($aksi === 'arsip') $chats[$i]['arsip'] = ! ($c['arsip'] ?? false);
            if ($aksi === 'nama' && trim((string) $request->input('judul'))) {
                $chats[$i]['judul'] = mb_substr(trim((string) $request->input('judul')), 0, 42);
            }
        }
        usort($chats, fn ($a, $b) => (($b['pin'] ?? false) <=> ($a['pin'] ?? false)));
        session(['asisten_' . $peran . '_chats' => $chats]);
        return redirect($tujuan);
    }
    public function baruPenjual() { session(['asisten_penjual_aktif' => null]); return redirect('/asisten'); }
    public function bukaPenjual(string $id) { session(['asisten_penjual_aktif' => $id]); return redirect('/asisten'); }
    public function baruPembeli() { session(['asisten_pembeli_aktif' => null]); return redirect('/toko/asisten'); }
    public function bukaPembeli(string $id) { session(['asisten_pembeli_aktif' => $id]); return redirect('/toko/asisten'); }

    public function penjual() {
        $store = $this->tokoAktif();
        $panel = [
            'omzet30' => (int) \App\Models\Order::where('store_id', $store->id)
                ->where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'cancelled')->sum('final_price'),
            'menunggu' => \App\Models\Order::where('store_id', $store->id)->whereIn('status', ['created', 'paid'])->count(),
            'antrean' => \App\Models\Approval::where('store_id', $store->id)->where('status', 'pending')->count(),
            'stokKritis' => $store->products()->where('is_active', true)->where('stock', '<=', 3)->orderBy('stock')->take(5)->get(),
            'sambungan' => \App\Models\SambunganToko::where('store_id', $store->id)->get()->keyBy('channel'),
        ];
        return view('asisten.penjual', ['title' => 'Asisten Pemilik', 'store' => $store, 'panel' => $panel,
            'riwayat' => $this->aktif('penjual')['riwayat'] ?? [], 'chats' => $this->chats('penjual'),
            'aktifId' => session('asisten_penjual_aktif')]);
    }
    public function tanyaPenjual(Request $request, AsistenToko $asisten) {
        $data = $request->validate(['pesan' => ['required', 'string', 'max:500'], 'chat_id' => ['nullable', 'string', 'max:64']]);
        $this->pilihChat('penjual', $data['chat_id'] ?? null);
        $pesan = trim((string) $data['pesan']);
        $riwayat = $this->aktif('penjual')['riwayat'] ?? [];
        $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan];
        $asisten->memori = array_slice($riwayat, -12);
        $formatBerkas = \App\Support\BerkasAgen::deteksi($pesan);
        if ($formatBerkas !== null) {
            $berkas = \App\Support\BerkasAgen::buat($this->tokoAktif(), $pesan, $formatBerkas, 'asisten');
            $jawaban = 'Sudah saya buatkan berkas ' . $berkas['format_label'] . ': ' . $berkas['judul']
                . '. Ringkasannya, ' . $berkas['ringkasan']
                . '. Angka dihitung server dari data tokomu sendiri. Tautan unduh berlaku sampai '
                . $berkas['berlaku_sampai'] . ' dan hanya bisa dibuka akun toko ini.';
            unset($berkas['ringkasan']);
            $riwayat[] = ['dari' => 'agen', 'teks' => $jawaban, 'berkas' => $berkas,
                'langkah' => $asisten->langkah('penjual', $pesan, true)];
        } else {
            $jawaban = $asisten->jawabPenjual($this->tokoAktif(), $pesan);
            $riwayat[] = ['dari' => 'agen', 'teks' => $jawaban,
                'langkah' => $asisten->langkah('penjual', $pesan, ! str_contains($jawaban, 'di luar batas'))];
        }
        $this->simpan('penjual', $riwayat, $pesan);
        return redirect('/asisten');
    }
    public function pembeli() {
        return view('shop.asisten', ['riwayat' => $this->aktif('pembeli')['riwayat'] ?? [],
            'chats' => $this->chats('pembeli'), 'aktifId' => session('asisten_pembeli_aktif'),
            'izinPending' => session('asisten_izin_pending')]);
    }
    /** Persetujuan Izin Asisten AI di chat: Setuju menjalankan aksi tertunda sekali, Batal membatalkannya. */
    public function izinPembeli(Request $request, AsistenToko $asisten) {
        $dataIzin = $request->validate(['keputusan' => ['required', 'in:setuju,batal'], 'chat_id' => ['nullable', 'string', 'max:64']]);
        $keputusan = $dataIzin['keputusan'];
        $this->pilihChat('pembeli', $dataIzin['chat_id'] ?? null);
        $pending = session('asisten_izin_pending');
        session()->forget('asisten_izin_pending');
        if (! $pending || empty($pending['pesan'])) return redirect('/toko/asisten');
        if ($keputusan === 'batal') {
            $riwayat = $this->aktif('pembeli')['riwayat'] ?? [];
            $riwayat[] = ['dari' => 'agen', 'teks' => 'Baik, tidak saya jalankan. Beri tahu saya bila kamu berubah pikiran.', 'produk' => []];
            $this->simpan('pembeli', $riwayat, $pending['pesan']);
            return redirect('/toko/asisten');
        }
        return $this->prosesPembeli($pending['pesan'], $asisten, true, false);
    }
    public function tanyaPembeli(Request $request, AsistenToko $asisten) {
        $data = $request->validate(['pesan' => ['required', 'string', 'max:500'], 'chat_id' => ['nullable', 'string', 'max:64']]);
        $this->pilihChat('pembeli', $data['chat_id'] ?? null);
        $pesan = trim((string) $data['pesan']);
        return $this->prosesPembeli($pesan, $asisten, false, true);
    }
    private function prosesPembeli(string $pesan, AsistenToko $asisten, bool $izinDisetujui, bool $catatPengguna) {
        $asisten->izinDisetujui = $izinDisetujui;
        // Konteks obrolan: "coba cari lagi" dan sejenisnya mengulang pencarian terakhir.
        if (preg_match('/^(coba )?(cari|ulang|ulangi|lagi|yang lain|lainnya|tampilkan lagi)/i', $pesan)
            && ! preg_match('/sepatu|elektronik|fashion|rumah|murah|ribu|juta/i', $pesan)) {
            $sebelumnya = collect($this->aktif('pembeli')['riwayat'] ?? [])
                ->where('dari', 'kamu')->pluck('teks')
                ->reject(fn ($x) => preg_match('/^(coba )?(cari|ulang|lagi|yang lain)/i', $x))->last();
            if ($sebelumnya) $pesan = $sebelumnya;
        }
        $asisten->memori = array_slice($this->aktif('pembeli')['riwayat'] ?? [], -12);
        // Aksi Navigator pembeli: memasukkan produk ke keranjang atas perintah chat.
        // Gerbang Izin Asisten AI dicek sebelum keranjang diubah.
        $izin = \App\Support\IzinAsisten::untukPengguna();
        if (preg_match('/(masukkan|tambah|taruh).*(keranjang)/i', $pesan)
            && ! \App\Support\IzinAsisten::boleh($izin, 'ai_keranjang')) {
            $hasil = ['teks' => \App\Support\IzinAsisten::pesanTolak('ai_keranjang'), 'produk' => collect()];
        } elseif (preg_match('/(masukkan|tambah|taruh).*(keranjang)/i', $pesan)
            && ! $izinDisetujui && \App\Support\IzinAsisten::perluMinta($izin, 'ai_keranjang')) {
            $hasil = ['teks' => \App\Support\IzinAsisten::pesanMinta('ai_keranjang'), 'produk' => collect(),
                'minta_izin' => ['kemampuan' => 'ai_keranjang', 'pesan' => $pesan]];
        } elseif (preg_match('/(masukkan|tambah|taruh).*(keranjang)/i', $pesan)) {
            $produk = \App\Models\Product::where('is_active', true)->where('stock', '>', 0)->get()
                ->first(fn ($x) => str_contains(strtolower($pesan), strtolower($x->name))
                    || collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3)
                        ->every(fn ($w) => str_contains(strtolower($pesan), $w)));
            if ($produk) {
                $cart = session('cart', []);
                $cart[$produk->id] = min(($cart[$produk->id] ?? 0) + 1, $produk->stock);
                session(['cart' => $cart]);
                $hasil = ['teks' => $produk->name . ' sudah saya masukkan ke keranjangmu. Buka menu Keranjang untuk checkout, atau lanjut cari barang lain.',
                    'produk' => collect([$produk->load('store')])];
            } else {
                $hasil = $asisten->jawabPembeli($pesan);
            }
        } else {
            $hasil = $asisten->jawabPembeli($pesan);
        }
        if (! empty($hasil['minta_izin'])) {
            session(['asisten_izin_pending' => $hasil['minta_izin']]);
        }
        $riwayat = $this->aktif('pembeli')['riwayat'] ?? [];
        if ($catatPengguna) $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan, 'produk' => []];
        $riwayat[] = ['dari' => 'agen', 'teks' => $hasil['teks'],
            'langkah' => array_merge($asisten->langkah('pembeli', $pesan, ! str_contains($hasil['teks'], 'di luar batas')),
                [$asisten->pakaiGemini ? 'Mesin: Gemini API aktif.' : 'Mesin: lokal, GEMINI_API_KEY belum terbaca di server ini.']),
            'produk' => $hasil['produk']->map(fn ($x) => ['id' => $x->id, 'name' => $x->name,
                'price' => $x->price, 'image' => $x->image, 'store' => $x->store->name,
                'negotiable' => (bool) $x->negotiable])->all()];
        $this->simpan('pembeli', $riwayat, $pesan);
        return redirect('/toko/asisten');
    }
}
