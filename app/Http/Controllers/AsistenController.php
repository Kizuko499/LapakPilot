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
    public function hapusPenjual(string $id) { return redirect('/chat-agen'); }
    public function hapusPembeli(string $id) { return $this->hapus('pembeli', $id, '/toko/asisten'); }
    private function hapus(string $peran, string $id, string $tujuan) {
        $chats = array_values(array_filter($this->chats($peran), fn ($c) => $c['id'] !== $id));
        session(['asisten_' . $peran . '_chats' => $chats]);
        if (session('asisten_' . $peran . '_aktif') === $id) session(['asisten_' . $peran . '_aktif' => null]);
        return redirect($tujuan)->with('sukses', 'Riwayat chat dihapus.');
    }
    public function ubahPenjual(\Illuminate\Http\Request $request, string $id) { return redirect('/chat-agen'); }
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
    public function baruPenjual() { return redirect('/chat-agen'); }
    public function bukaPenjual(string $id) { return redirect('/chat-agen'); }
    public function baruPembeli() { session(['asisten_pembeli_aktif' => null]); return redirect('/toko/asisten'); }
    public function bukaPembeli(string $id) { session(['asisten_pembeli_aktif' => $id]); return redirect('/toko/asisten'); }

    /** URL lama Asisten Pemilik diarahkan ke satu pintu Nara. */
    public function penjual() {
        return redirect('/chat-agen?dari=asisten');
    }
    public function tanyaPenjual(Request $request, AsistenToko $asisten) {
        $data = $request->validate(['pesan' => ['required', 'string', 'max:2000'], 'chat_id' => ['nullable', 'string', 'max:64']]);
        $panelRequest = Request::create('/agen/panel/tanya', 'POST', [
            'pesan' => trim($data['pesan']), 'konteks' => 'Ringkasan',
        ]);
        $panelRequest->setUserResolver(fn () => auth()->user());
        $panelRequest->setLaravelSession(app('session.store'));
        $hasil = app(AgenPanelController::class)->tanya($panelRequest, $asisten);
        if ($request->expectsJson()) return $hasil;
        return redirect('/chat-agen');
    }
    public function pembeli() {
        return view('shop.asisten', ['riwayat' => $this->aktif('pembeli')['riwayat'] ?? [],
            'chats' => $this->chats('pembeli'), 'aktifId' => session('asisten_pembeli_aktif'),
            'izinPending' => session('asisten_izin_pending'),
            'pantauAktif' => \App\Support\PantauHarga::daftarAktif(auth()->user())]);
    }
    /** Persetujuan Izin Asisten AI di chat: Setuju menjalankan aksi tertunda sekali, Batal membatalkannya. */
    public function izinPembeli(Request $request, AsistenToko $asisten) {
        $dataIzin = $request->validate(['keputusan' => ['required', 'in:setuju,batal'], 'chat_id' => ['nullable', 'string', 'max:64']]);
        // Aksi tertunda tidak boleh jalan bila Asisten sudah dimatikan
        // atau jam aktifnya lewat sesudah izin diminta. Membatalkan
        // tetap selalu boleh.
        if ($dataIzin['keputusan'] === 'setuju'
            && ($tolak = $this->tolakBatasanPembeli($request))) return $tolak;
        $keputusan = $dataIzin['keputusan'];
        $this->pilihChat('pembeli', $dataIzin['chat_id'] ?? null);
        $pending = session('asisten_izin_pending');
        session()->forget('asisten_izin_pending');
        if (! $pending || empty($pending['pesan'])) {
            if ($request->expectsJson()) return response()->json(['pesan' => null, 'chat_id' => session('asisten_pembeli_aktif'), 'izin_pending' => null]);
            return redirect('/toko/asisten');
        }
        if ($keputusan === 'batal') {
            $riwayat = $this->aktif('pembeli')['riwayat'] ?? [];
            $riwayat[] = ['dari' => 'agen', 'teks' => 'Baik, tidak saya jalankan. Beri tahu saya bila kamu berubah pikiran.', 'produk' => []];
            $this->simpan('pembeli', $riwayat, $pending['pesan']);
            if ($request->expectsJson()) return response()->json(['pesan' => end($riwayat), 'chat_id' => session('asisten_pembeli_aktif'), 'izin_pending' => null]);
            return redirect('/toko/asisten');
        }
        return $this->prosesPembeli($pending['pesan'], $asisten, true, false, $request);
    }
    private function tolakBatasanPembeli(Request $request) {
        $pref = auth()->user()?->preferences ?? [];
        $setelanJam = \App\Support\BatasanNara::normalisasi(array_filter([
            'preset' => $pref['nara_preset'] ?? null,
            'mode_jam' => $pref['nara_mode_jam'] ?? null,
            'jam_mulai' => $pref['nara_jam_mulai'] ?? null,
            'jam_selesai' => $pref['nara_jam_selesai'] ?? null,
        ], fn ($nilai) => $nilai !== null));
        $jamMulai = $setelanJam['jam_mulai'];
        $jamSelesai = $setelanJam['jam_selesai'];
        $dalamJam = \App\Support\BatasanNara::dalamJam($setelanJam);
        if (! ($pref['nara_aktif'] ?? true) || ! $dalamJam) {
            $pesanTolak = ! ($pref['nara_aktif'] ?? true)
                ? 'Asisten Belanja sedang mati di Profil pengguna, Batasan Asisten Belanja. Nyalakan lagi di profil bila kamu mau dibantu.'
                : 'Asisten Belanja sedang di luar jam aktif ' . str_replace(':', '.', $jamMulai) . ' sampai ' . str_replace(':', '.', $jamSelesai) . ' WIB menurut profilmu.';
            if ($request->expectsJson()) return response()->json(['pesan' => ['dari' => 'agen', 'teks' => $pesanTolak, 'produk' => []], 'batasan_nara' => true], 403);
            return redirect('/toko/pengaturan/profil')->with('gagal', $pesanTolak);
        }
        return null;
    }
    public function tanyaPembeli(Request $request, AsistenToko $asisten) {
        if ($tolak = $this->tolakBatasanPembeli($request)) return $tolak;
        $data = $request->validate(['pesan' => ['required', 'string', 'max:500'], 'chat_id' => ['nullable', 'string', 'max:64']]);
        $this->pilihChat('pembeli', $data['chat_id'] ?? null);
        $pesan = trim((string) $data['pesan']);
        return $this->prosesPembeli($pesan, $asisten, false, true, $request);
    }
    private function prosesPembeli(string $pesan, AsistenToko $asisten, bool $izinDisetujui, bool $catatPengguna, ?Request $request = null) {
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
            $hasil = $this->masukkanKeranjangBila($pesan, $asisten);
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
                [$asisten->pakaiGemini ? 'Mesin: Gemini API aktif untuk jawaban ini.'
                    : ($asisten->statusGemini === 'lokal-sengaja'
                        ? 'Mesin: lokal untuk sapaan atau pertanyaan kemampuan ini, Gemini memang tidak perlu dipanggil.'
                        : ($asisten->statusGemini
                            ? 'Mesin: lokal sebagai fallback, Gemini gagal (' . $asisten->statusGemini . '). Jalankan php artisan gemini:tes untuk diagnosis.'
                            : (\App\Support\GeminiApi::kunci() !== '' ? 'Mesin: lokal untuk jawaban ini, Gemini terpasang di server.'
                                : 'Mesin: lokal, Gemini belum terhubung di server ini.')))]),
            'produk' => $hasil['produk']->map(fn ($x) => ['id' => $x->id, 'name' => $x->name,
                'price' => $x->price, 'image' => $x->image, 'store' => $x->store->name,
                'negotiable' => (bool) $x->negotiable])->all()];
        $this->simpan('pembeli', $riwayat, $pesan);
        if ($request?->expectsJson()) {
            $izin = session('asisten_izin_pending');
            return response()->json([
                'pesan' => end($riwayat),
                'chat_id' => session('asisten_pembeli_aktif'),
                'izin_pending' => $izin ? ['kemampuan' => $izin['kemampuan'] ?? null,
                    'label' => \App\Support\IzinAsisten::label($izin['kemampuan'] ?? '')] : null,
            ]);
        }
        return redirect('/toko/asisten');
    }

    /**
     * Masukkan ke keranjang dari perintah Bila dengan identitas produk
     * yang pasti. Rujukan "yang tadi" memakai ID produk terakhir yang
     * ditampilkan server, bukan mencocokkan nama dari memori. Nama yang
     * sama di beberapa toko tidak dipilih sembarang, dan stok nol tidak
     * pernah masuk keranjang.
     */
    private function masukkanKeranjangBila(string $pesan, AsistenToko $asisten): array {
        $riwayatProduk = collect($this->aktif('pembeli')['riwayat'] ?? [])
            ->flatMap(fn ($r) => collect($r['produk'] ?? []))
            ->filter(fn ($x) => ! empty($x['id']));
        $idMemori = (int) ($riwayatProduk->last()['id'] ?? 0);
        $produk = null;
        if ($idMemori > 0 && preg_match('/\b(yang tadi|tadi|itu|tersebut|yang itu)\b/i', $pesan)) {
            $produk = \App\Models\Product::with('store')->find($idMemori);
        }
        if (! $produk) {
            $semua = \App\Models\Product::with('store')->where('is_active', true)->whereNull('archived_at')
                ->whereHas('store', fn ($t) => $t->where('is_active', true))->get()
                ->filter(fn ($x) => str_contains(strtolower($pesan), strtolower($x->name))
                    || collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3)
                        ->every(fn ($w) => str_contains(strtolower($pesan), $w)));
            $tersedia = $semua->where('stock', '>', 0)->values();
            if ($semua->isNotEmpty() && $tersedia->isEmpty()) {
                $nama = $semua->first()->name;
                return ['teks' => 'Stok ' . $nama . ' sedang habis, jadi tidak saya masukkan ke keranjang. Mau saya carikan yang mirip dari toko lain?',
                    'produk' => $semua->take(4)->values()];
            }
            if ($tersedia->count() > 1) {
                // Nama sama atau mirip di beberapa toko: produk yang baru
                // ditampilkan ke pembeli yang menang, selain itu tanya dulu.
                $produk = $tersedia->firstWhere('id', $idMemori);
                if (! $produk && $tersedia->pluck('store_id')->unique()->count() > 1
                    && $tersedia->pluck('name')->map(fn ($n) => strtolower($n))->unique()->count() === 1) {
                    return ['teks' => 'Ada ' . $tersedia->first()->name . ' di beberapa toko: '
                        . $tersedia->map(fn ($x) => $x->store->name)->unique()->implode(', ')
                        . '. Sebut nama tokonya ya, supaya tidak salah masuk keranjang.',
                        'produk' => $tersedia->take(4)->values()];
                }
                $produk = $produk ?: $tersedia->first();
            } else {
                $produk = $tersedia->first();
            }
        }
        if (! $produk) {
            return $asisten->jawabPembeli($pesan);
        }
        if (! $produk->is_active || $produk->archived_at || ! $produk->store?->is_active || $produk->stock < 1) {
            return ['teks' => 'Stok ' . $produk->name . ' di ' . ($produk->store->name ?? 'toko itu')
                . ' sedang habis atau tidak dijual, jadi tidak saya masukkan ke keranjang.',
                'produk' => collect([$produk])];
        }
        if (auth()->user()?->pemilikToko($produk->store_id)) {
            return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi tidak saya masukkan ke keranjang. Kelola lewat Edit produk di katalog.',
                'produk' => collect([$produk])];
        }
        $cart = session('cart', []);
        $cart[$produk->id] = min(($cart[$produk->id] ?? 0) + 1, (int) $produk->stock);
        session(['cart' => $cart]);
        return ['teks' => $produk->name . ' dari ' . $produk->store->name . ' sudah saya masukkan ke keranjangmu. Buka menu Keranjang untuk checkout, atau lanjut cari barang lain.',
            'produk' => collect([$produk])];
    }
}
