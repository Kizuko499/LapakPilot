<?php
namespace App\Http\Controllers;
use App\Models\Catatan;
use App\Support\AgenChatService;
use App\Support\BerkasAgen;
use App\Support\CatatanAi;
use App\Support\CatatanHtml;
use App\Support\NaraFitur;
use App\Models\NaraMemori;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;

/** Ruang kerja penuh Nara, daftar chat persisten sama dengan panel bundaran. URL lama tetap untuk tautan lama. */
class ChatAgenController extends Controller {
    private function catatanMilik($id): ?Catatan {
        if (! $id) return null;
        return Catatan::where('store_id', $this->tokoAktif()->id)->where('is_template', false)->find((int) $id);
    }

    public function index(Request $request) {
        $toko = $this->tokoAktif();
        $chat = AgenChatService::aktif($toko);
        if ($request->filled('catatan')) {
            $konteks = $this->catatanMilik($request->input('catatan'));
            if ($konteks) {
                session(['chat_agen_konteks' => $konteks->id]);
                if ($chat) $chat->update(['catatan_id' => $konteks->id, 'konteks' => 'Catatan: ' . $konteks->judul]);
            }
        }
        $konteksId = $chat?->catatan_id ?: session('chat_agen_konteks');
        $riwayat = AgenChatService::pesanArray($chat);
        if ($riwayat === [] && ! AgenChatService::tersedia()) $riwayat = session('chat_agen_riwayat', []);
        return view('chat-agen.index', [
            'title' => 'Nara, Agen Toko',
            'riwayat' => $riwayat,
            'chats' => AgenChatService::daftar($toko),
            'aktifId' => $chat?->id,
            'konteks' => $this->catatanMilik($konteksId),
            'catatans' => Catatan::where('store_id', $toko->id)->where('is_template', false)
                ->orderByDesc('pin')->orderByDesc('updated_at')->limit(100)->get(),
            'mesin' => config('services.gemini.key') ? 'Nara siap membantu dari data toko kamu' : 'Nara bekerja dari data toko kamu, mesin lokal aktif di server ini',
            'memori' => Schema::hasTable('nara_memori') ? NaraMemori::where('store_id', $toko->id)->latest('id')->get() : collect(),
            // Tujuan kembali hanya path lokal polos, bukan URL atau skema asing.
            'kembali' => is_string($request->query('dari'))
                && preg_match('#^[A-Za-z0-9][A-Za-z0-9/_-]*$#', $request->query('dari'))
                ? $request->query('dari') : null,
            'batasanNara' => \App\Support\BatasanNara::dariToko($toko),
        ]);
    }

    public function tanya(Request $request) {
        $data = $request->validate([
            'pesan' => 'required|string|max:2000',
            'catatan_id' => 'nullable|integer',
            'chat_id' => 'nullable|integer',
            'balas_id' => 'nullable|integer',
        ]);
        $toko = $this->tokoAktif();
        $wajib = array_merge(['chat'], \App\Support\BatasanNara::kemampuanSemuaUntukPesan($data['pesan']));
        if (! empty($data['catatan_id']) || session('chat_agen_konteks')) $wajib[] = 'catatan';
        $tolak = \App\Support\BatasanNara::tolakSalahSatu($toko, $wajib);
        if ($penolakan = $tolak[0] ?? null) {
            return back()->with('galat', $penolakan);
        }
        if ($penolakanHalaman = \App\Support\BatasanNara::tolakHalamanUntukPesan($toko, $data['pesan'])) {
            return back()->with('galat', $penolakanHalaman);
        }
        $konteks = $this->catatanMilik($data['catatan_id'] ?? session('chat_agen_konteks'));
        if (array_key_exists('catatan_id', $data)) session(['chat_agen_konteks' => $konteks?->id]);
        $chat = AgenChatService::pastikan($toko, $data['chat_id'] ?? null,
            $konteks ? 'Catatan: ' . $konteks->judul : 'Nara', $konteks?->id);
        $lain = Catatan::where('store_id', $toko->id)->where('is_template', false)
            ->orderByDesc('updated_at')->limit(30)->get()->all();

        $kutipan = NaraController::kutipan($toko, $data['balas_id'] ?? null);
        $pesanKonteks = $kutipan ? $data['pesan'] . "\nKonteks pesan yang dibalas: " . $kutipan['teks'] : $data['pesan'];
        foreach (\App\Support\BatasanNara::perintahCocok($toko, $data['pesan']) as $perintahKustom) {
            $pesanKonteks .= "\nPerintah kustom pemilik \"" . $perintahKustom['nama'] . "\" yang cocok, "
                . 'sebagai preferensi cara kerja dan tidak mengubah pagar harga, nominal, refund, komplain, atau persetujuan: '
                . $perintahKustom['instruksi'];
        }
        AgenChatService::catat($chat, 'kamu', $data['pesan'], [
            'konteks' => $konteks?->judul, 'catatan_id' => $konteks?->id,
            'balas_id' => $kutipan['id'] ?? null, 'meta' => $kutipan ? ['kutipan' => $kutipan] : null,
        ]);
        $nara = NaraFitur::jawab($toko, $pesanKonteks, $konteks);
        $formatBerkas = $nara ? null : BerkasAgen::deteksi($data['pesan']);
        if ($nara) {
            AgenChatService::catat($chat, 'agen', $nara['teks'], [
                'konteks' => $konteks?->judul, 'catatan_id' => $konteks?->id,
                'mesin' => 'Nara', 'meta' => $nara['meta'] ?: null,
            ]);
        } elseif ($formatBerkas !== null) {
            $berkas = BerkasAgen::buat($toko, $data['pesan'], $formatBerkas, 'chat-agen');
            $jawaban = 'Sudah saya buatkan berkas ' . $berkas['format_label'] . ': ' . $berkas['judul']
                . '. Ringkasannya, ' . $berkas['ringkasan']
                . '. Angka dihitung server dari data tokomu sendiri. Kartu unduhan di bawah aktif sampai '
                . $berkas['berlaku_sampai'] . ' dan hanya bisa dibuka akun toko ini.';
            unset($berkas['ringkasan']);
            AgenChatService::catat($chat, 'agen', $jawaban, [
                'konteks' => $konteks?->judul, 'catatan_id' => null,
                'mesin' => 'Server', 'berkas' => $berkas,
            ]);
        } elseif (BerkasAgen::perintahBerkasBelumJelas($data['pesan'])) {
            $jawaban = 'Siap, mau saya buatkan berkas apa? Sebut format dan isinya, misalnya: Buatin pdfnya ringkasan laba omzet modal, Buatkan Excel stok, atau Buatkan Word pesanan.';
            AgenChatService::catat($chat, 'agen', $jawaban, [
                'konteks' => $konteks?->judul, 'catatan_id' => $konteks?->id, 'mesin' => 'Server',
            ]);
        } elseif (! ($konteks && preg_match('/catatan ini|isi catatan|ringkas catatan/i', $data['pesan'])) && preg_match('/persetujuan|sambungan|drive|telegram|whatsapp|email|ulasan|kupon otomatis|rapikan katalog|statistik nara|rekap nara|naikkan.*harga|turunkan.*harga|cek stok kritis|promo bundel|audit margin|stok|terlaris|pesanan|laba|omzet|ringkas/i', $data['pesan'])) {
            // Ruang penuh dan panel memakai pintu Nara yang sama untuk semua pekerjaan penjual.
            $jawaban = app(\App\Services\Asisten\AsistenToko::class)->jawabPenjual($toko, $pesanKonteks);
            AgenChatService::catat($chat, 'agen', $jawaban, [
                'konteks' => $konteks?->judul, 'catatan_id' => $konteks?->id,
                'mesin' => 'Nara',
            ]);
        } else {
            $ai = new CatatanAi();
            $jawaban = $ai->jawabChat($pesanKonteks, $konteks, $toko, $lain);
            AgenChatService::catat($chat, 'agen', $jawaban, [
                'konteks' => $konteks?->judul, 'catatan_id' => $konteks?->id,
                'mesin' => 'Nara',
            ]);
        }
        return redirect('/chat-agen');
    }

    public function sisip(Request $request) {
        if ($tolak = \App\Support\BatasanNara::tolakSalahSatu($this->tokoAktif(), ['chat', 'catatan'])) {
            return back()->with('galat', $tolak[0]);
        }
        $data = $request->validate([
            'pesan_id' => 'nullable|integer',
            'indeks' => 'nullable|integer',
            'catatan_id' => 'required|integer',
        ]);
        $catatan = $this->catatanMilik($data['catatan_id']);
        $teks = null;
        if (! empty($data['pesan_id'])) {
            $pesan = \App\Models\AgenChatPesan::whereHas('chat', fn ($q) => $q->where('store_id', $this->tokoAktif()->id))
                ->find($data['pesan_id']);
            if ($pesan && $pesan->peran === 'agen') $teks = $pesan->teks;
        } elseif (isset($data['indeks'])) {
            $riwayat = AgenChatService::pesanArray(AgenChatService::aktif($this->tokoAktif()));
            $pesan = $riwayat[$data['indeks']] ?? null;
            if ($pesan && ($pesan['peran'] ?? '') === 'agen') $teks = $pesan['teks'];
        }
        if (! $teks || ! $catatan) {
            return back()->with('galat', 'Jawaban atau catatan tujuan tidak ditemukan di toko kamu.');
        }
        \App\Models\CatatanVersi::create(['catatan_id' => $catatan->id, 'judul' => $catatan->judul, 'isi_html' => $catatan->isi_html]);
        $html = CatatanHtml::sanitasi($catatan->isi_html . '<h2>Jawaban Nara</h2>' . CatatanHtml::dariTeks($teks));
        $catatan->update(['isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html)]);
        return redirect('/catatan/' . $catatan->id)->with('sukses', 'Jawaban Nara disisipkan ke catatan sesudah persetujuanmu.');
    }

    public function baru() {
        AgenChatService::baru($this->tokoAktif(), 'Nara');
        session(['chat_agen_konteks' => null]);
        return redirect('/chat-agen')->with('sukses', 'Obrolan baru dimulai.');
    }
    public function buka(int $id) {
        $chat = AgenChatService::milik($this->tokoAktif(), $id);
        abort_if(! $chat, 404);
        session(['agen_chat_aktif' => $chat->id, 'chat_agen_konteks' => $chat->catatan_id]);
        return redirect('/chat-agen');
    }
    public function ubah(Request $request, int $id) {
        $chat = AgenChatService::milik($this->tokoAktif(), $id);
        abort_if(! $chat, 404);
        $aksi = $request->input('aksi');
        if ($aksi === 'pin') $chat->update(['pin' => ! $chat->pin]);
        if ($aksi === 'arsip') $chat->update(['arsip' => ! $chat->arsip]);
        if ($aksi === 'nama' && trim((string) $request->input('judul')) !== '') {
            $chat->update(['judul' => mb_substr(trim((string) $request->input('judul')), 0, 120)]);
        }
        return redirect('/chat-agen');
    }
    public function hapus(int $id) {
        $chat = AgenChatService::milik($this->tokoAktif(), $id);
        abort_if(! $chat, 404);
        $chat->delete();
        if ((int) session('agen_chat_aktif') === $id) session()->forget('agen_chat_aktif');
        return redirect('/chat-agen')->with('sukses', 'Riwayat chat dihapus.');
    }
}
