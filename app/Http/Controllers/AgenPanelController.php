<?php
namespace App\Http\Controllers;

use App\Models\AgenBerkas;
use App\Services\Asisten\AsistenToko;
use App\Support\AgenChatService;
use App\Support\BerkasAgen;
use App\Support\NaraFitur;
use App\Models\Catatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AgenPanelController extends Controller {
    public function tanya(Request $request, AsistenToko $asisten) {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
            'konteks' => ['nullable', 'string', 'max:120'],
            'chat_id' => ['nullable', 'integer'],
            'catatan_id' => ['nullable', 'integer'],
            'balas_id' => ['nullable', 'integer'],
        ]);
        $store = $this->tokoAktif();
        $pesan = trim($data['pesan']);
        // Saklar Chat Nara penjual adalah pintu masuknya: chat mati berarti
        // semua perintah lewat panel ditolak, walau kemampuan spesifiknya nyala.
        // Semua kemampuan yang tersentuh pesan, konteks tab, dan catatan
        // konteks ikut diperiksa supaya pagar tidak dilewati pilihan kata.
        $wajib = array_merge(['chat'], \App\Support\BatasanNara::kemampuanSemuaUntukPesan($pesan));
        if (! empty($data['catatan_id'])) $wajib[] = 'catatan';
        if (preg_match('/rekap|statistik/i', (string) ($data['konteks'] ?? ''))) $wajib[] = 'rekap';
        if (preg_match('/produk|katalog/i', (string) ($data['konteks'] ?? ''))) $wajib[] = 'katalog';
        $tolak = \App\Support\BatasanNara::tolakSalahSatu($store, $wajib);
        $kemampuanBatas = $tolak[1] ?? 'chat';
        if ($penolakan = $tolak[0] ?? null) {
            return response()->json(['pesan' => $penolakan, 'teks' => $penolakan, 'batasan_nara' => true,
                'kemampuan' => \App\Support\BatasanNara::label($kemampuanBatas)], 403);
        }
        if ($penolakanHalaman = \App\Support\BatasanNara::tolakHalamanUntukPesan($store, $pesan)) {
            return response()->json(['pesan' => $penolakanHalaman, 'teks' => $penolakanHalaman,
                'batasan_nara' => true, 'kemampuan' => 'Akses halaman Nara'], 403);
        }
        $konteks = trim((string) ($data['konteks'] ?? ''));
        $catatanKonteks = ! empty($data['catatan_id'])
            ? Catatan::where('store_id', $store->id)->where('is_template', false)->find((int) $data['catatan_id']) : null;
        if ($catatanKonteks) $konteks = 'Catatan: ' . $catatanKonteks->judul;
        $chat = AgenChatService::pastikan($store, $data['chat_id'] ?? null, $konteks ?: null, $catatanKonteks?->id);
        $berkas = null; $meta = [];

        $kutipan = \App\Http\Controllers\NaraController::kutipan($store, $data['balas_id'] ?? null);
        $pesanKonteks = $kutipan ? $pesan . "\nKonteks pesan yang dibalas: " . $kutipan['teks'] : $pesan;
        foreach (\App\Support\BatasanNara::perintahCocok($store, $pesan) as $perintahKustom) {
            $pesanKonteks .= "\nPerintah kustom pemilik \"" . $perintahKustom['nama'] . "\" yang cocok, "
                . 'sebagai preferensi cara kerja dan tidak mengubah pagar harga, nominal, refund, komplain, atau persetujuan: '
                . $perintahKustom['instruksi'];
        }
        $nara = NaraFitur::jawab($store, $pesanKonteks, $catatanKonteks);
        $format = $nara ? null : BerkasAgen::deteksi($pesan);
        if ($nara) {
            $teks = $nara['teks']; $meta = $nara['meta'];
        } elseif ($format !== null) {
            $berkas = BerkasAgen::buat($store, $pesan, $format, 'panel');
            $teks = 'Sudah saya buatkan berkas ' . $berkas['format_label'] . ': ' . $berkas['judul']
                . '. Ringkasannya, ' . $berkas['ringkasan']
                . '. Angka dihitung server dari data tokomu sendiri. Kartu unduhan di bawah aktif sampai '
                . $berkas['berlaku_sampai'] . ' dan hanya bisa dibuka akun toko ini.';
            unset($berkas['ringkasan']);
        } elseif (BerkasAgen::perintahBerkasBelumJelas($pesan)) {
            $teks = 'Siap, mau saya buatkan berkas apa? Sebut format dan isinya, misalnya: Buatin pdfnya ringkasan laba omzet modal, Buatkan Excel stok, atau Buatkan Word pesanan.';
        } else {
            $tanya = $pesanKonteks;
            if (preg_match('/tab ini|halaman ini|di sini|yang ini/i', $pesan) && $konteks !== '') {
                $tanya = match (true) {
                    str_contains($konteks, 'Pesanan') => 'Berapa pesanan yang menunggu?',
                    str_contains($konteks, 'Produk') => 'Stok apa yang menipis?',
                    str_contains($konteks, 'Rekap') => 'Ringkas laba omzet bulan ini',
                    str_contains($konteks, 'Ulasan') => 'Produk terlaris',
                    default => $pesan,
                };
            }
            $asisten->memori = AgenChatService::memori($chat);
            $teks = $asisten->jawabPenjual($store, $tanya);
            if ($konteks !== '' && ! str_contains($teks, 'di luar batas')) {
                $teks .= ' Konteks tab aktif: ' . $konteks . '.';
            }
        }

        AgenChatService::catat($chat, 'kamu', $pesan, ['konteks' => $konteks ?: null, 'catatan_id' => $catatanKonteks?->id,
            'balas_id' => $kutipan['id'] ?? null, 'meta' => $kutipan ? ['kutipan' => $kutipan] : null]);
        $pesanId = AgenChatService::catat($chat, 'agen', $teks, [
            'konteks' => $konteks ?: null,
            'berkas' => $berkas,
            'catatan_id' => $catatanKonteks?->id,
            'mesin' => 'Nara',
            'meta' => $meta ?: null,
        ]);
        // Cermin sesi lama untuk kompatibilitas tampilan lama.
        $riwayat = session('agen_panel_riwayat', []);
        $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan];
        $riwayat[] = ['dari' => 'agen', 'teks' => $teks, 'berkas' => $berkas, 'meta' => $meta];
        session(['agen_panel_riwayat' => array_slice($riwayat, -40)]);

        return response()->json([
            'teks' => $teks, 'berkas' => $berkas, 'meta' => $meta, 'pesan_id' => $pesanId, 'konteks' => $konteks,
            'chat_id' => $chat?->id,
            'chat' => $chat ? AgenChatService::ringkas($chat->fresh()) : null,
            'chats' => AgenChatService::daftar($store),
        ]);
    }

    public function chats() {
        $store = $this->tokoAktif();
        $aktif = AgenChatService::aktif($store);
        return response()->json([
            'chats' => AgenChatService::daftar($store),
            'aktif_id' => $aktif?->id,
            'pesan' => AgenChatService::pesanArray($aktif),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function baru(Request $request) {
        $data = $request->validate(['konteks' => ['nullable','string','max:120']]);
        $chat = AgenChatService::baru($this->tokoAktif(), $data['konteks'] ?? null);
        return response()->json([
            'chat' => $chat ? AgenChatService::ringkas($chat) : null,
            'chats' => AgenChatService::daftar($this->tokoAktif()),
            'pesan' => [],
        ]);
    }

    public function buka(int $id) {
        $store = $this->tokoAktif();
        $chat = AgenChatService::milik($store, $id);
        abort_if(! $chat, 404);
        session(['agen_chat_aktif' => $chat->id]);
        return response()->json([
            'chat' => AgenChatService::ringkas($chat),
            'chats' => AgenChatService::daftar($store),
            'pesan' => AgenChatService::pesanArray($chat),
        ]);
    }

    public function ubah(Request $request, int $id) {
        $data = $request->validate([
            'aksi' => ['required','in:pin,arsip,nama'],
            'judul' => ['nullable','string','max:120'],
        ]);
        $chat = AgenChatService::milik($this->tokoAktif(), $id);
        abort_if(! $chat, 404);
        if ($data['aksi'] === 'pin') $chat->update(['pin' => ! $chat->pin]);
        if ($data['aksi'] === 'arsip') $chat->update(['arsip' => ! $chat->arsip]);
        if ($data['aksi'] === 'nama' && trim((string) ($data['judul'] ?? '')) !== '') {
            $chat->update(['judul' => mb_substr(trim($data['judul']), 0, 120)]);
        }
        return response()->json([
            'chat' => AgenChatService::ringkas($chat->fresh()),
            'chats' => AgenChatService::daftar($this->tokoAktif()),
        ]);
    }

    public function hapus(int $id) {
        $store = $this->tokoAktif();
        $chat = AgenChatService::milik($store, $id);
        abort_if(! $chat, 404);
        $chat->delete();
        if ((int) session('agen_chat_aktif') === $id) session()->forget('agen_chat_aktif');
        $aktif = AgenChatService::aktif($store);
        return response()->json([
            'chats' => AgenChatService::daftar($store),
            'aktif_id' => $aktif?->id,
            'pesan' => AgenChatService::pesanArray($aktif),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function riwayat() {
        return response()->json(['berkas' => BerkasAgen::riwayat($this->tokoAktif())]);
    }

    /** Unduhan kartu baru: URL bertanda tangan, GET dan POST, pemilik toko saja. */
    public function unduh(Request $request, int $berkas) {
        $model = AgenBerkas::find($berkas);
        abort_unless($model && (BerkasAgen::tandaSah($model, $request->query('expires'), $request->query('signature'))
            || ($model->kedaluwarsa() && BerkasAgen::tandaCocok($model, $request->query('expires'), $request->query('signature')))),
            403, 'Tautan unduhan tidak sah atau sudah kedaluwarsa.');
        return $this->kirimBerkas($model);
    }

    /** Tautan token lama tetap diterima GET dan POST agar kartu lama tidak 405. */
    public function unduhToken(string $token) {
        $model = AgenBerkas::where('token_hash', hash('sha256', $token))->first();
        return $this->kirimBerkas($model);
    }

    private function kirimBerkas(?AgenBerkas $berkas) {
        abort_if(! $berkas || $berkas->store_id !== $this->tokoAktif()->id, 404);
        if ($berkas->kedaluwarsa()) {
            Storage::disk('local')->delete($berkas->path);
            $berkas->delete();
            abort(410, 'Tautan berkas sudah kedaluwarsa. Minta agen membuatkan lagi.');
        }
        abort_if(! Storage::disk('local')->exists($berkas->path), 404);
        return Storage::disk('local')->download($berkas->path, $berkas->nama, [
            'Content-Type' => BerkasAgen::MIME[$berkas->format] ?? 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
