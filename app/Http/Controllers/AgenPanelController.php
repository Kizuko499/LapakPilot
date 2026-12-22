<?php
namespace App\Http\Controllers;

use App\Models\AgenBerkas;
use App\Services\Asisten\AsistenToko;
use App\Support\BerkasAgen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Panel agen melayang di semua tab penjual dan unduhan berkas agen.
 * Konteks tab aktif dibawa masuk, jawaban dari data toko sendiri,
 * berkas dibuat server dengan token berkedaluwarsa.
 */
class AgenPanelController extends Controller {
    public function tanya(Request $request, AsistenToko $asisten) {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
            'konteks' => ['nullable', 'string', 'max:60'],
        ]);
        $store = $this->tokoAktif();
        $pesan = trim($data['pesan']);
        $konteks = trim((string) ($data['konteks'] ?? ''));
        $berkas = null;

        $format = BerkasAgen::deteksi($pesan);
        if ($format !== null) {
            $berkas = BerkasAgen::buat($store, $pesan, $format, 'panel');
            $teks = 'Sudah saya buatkan berkas ' . $berkas['format_label'] . ': ' . $berkas['judul']
                . '. Ringkasannya, ' . $berkas['ringkasan']
                . '. Angka dihitung server dari data tokomu sendiri. Tautan unduh berlaku sampai '
                . $berkas['berlaku_sampai'] . ' dan hanya bisa dibuka akun toko ini.';
            unset($berkas['ringkasan']);
        } else {
            // Pertanyaan yang menunjuk tab ini diterjemahkan ke topik tab aktif.
            $tanya = $pesan;
            if (preg_match('/tab ini|halaman ini|di sini|yang ini/i', $pesan) && $konteks !== '') {
                $tanya = match (true) {
                    str_contains($konteks, 'Pesanan') => 'Berapa pesanan yang menunggu?',
                    str_contains($konteks, 'Produk') => 'Stok apa yang menipis?',
                    str_contains($konteks, 'Rekap') => 'Ringkas laba omzet bulan ini',
                    str_contains($konteks, 'Ulasan') => 'Produk terlaris',
                    default => $pesan,
                };
            }
            $asisten->memori = array_slice(session('agen_panel_riwayat', []), -12);
            $teks = $asisten->jawabPenjual($store, $tanya);
            if ($konteks !== '' && ! str_contains($teks, 'di luar batas')) {
                $teks .= ' Konteks tab aktif: ' . $konteks . '.';
            }
        }

        $riwayat = session('agen_panel_riwayat', []);
        $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan];
        $riwayat[] = ['dari' => 'agen', 'teks' => $teks, 'berkas' => $berkas];
        session(['agen_panel_riwayat' => array_slice($riwayat, -40)]);

        return response()->json(['teks' => $teks, 'berkas' => $berkas, 'konteks' => $konteks]);
    }

    public function riwayat() {
        return response()->json(['berkas' => BerkasAgen::riwayat($this->tokoAktif())]);
    }

    /** Unduh hanya untuk toko yang sama, token hash cocok, dan belum kedaluwarsa. */
    public function unduh(string $token) {
        $berkas = AgenBerkas::where('token_hash', hash('sha256', $token))->first();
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
