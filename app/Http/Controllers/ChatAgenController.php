<?php
namespace App\Http\Controllers;
use App\Models\Catatan;
use App\Support\CatatanAi;
use App\Support\CatatanHtml;
use Illuminate\Http\Request;

/** Chat Agen tab sendiri, terpisah dari Catatan. Konteks catatan terpilih dibawa masuk. */
class ChatAgenController extends Controller {
    private function catatanMilik($id): ?Catatan {
        if (! $id) return null;
        return Catatan::where('store_id', $this->tokoAktif()->id)->where('is_template', false)->find((int) $id);
    }

    public function index(Request $request) {
        $toko = $this->tokoAktif();
        if ($request->filled('catatan')) {
            $konteks = $this->catatanMilik($request->input('catatan'));
            if ($konteks) session(['chat_agen_konteks' => $konteks->id]);
        }
        return view('chat-agen.index', [
            'title' => 'Chat Agen',
            'riwayat' => session('chat_agen_riwayat', []),
            'konteks' => $this->catatanMilik(session('chat_agen_konteks')),
            'catatans' => Catatan::where('store_id', $toko->id)->where('is_template', false)
                ->orderByDesc('pin')->orderByDesc('updated_at')->limit(100)->get(),
            'mesin' => config('services.gemini.key') ? 'Gemini siap, cadangan lokal bila gagal' : 'Mesin lokal (kunci Gemini belum aktif di server ini)',
        ]);
    }

    public function tanya(Request $request) {
        $data = $request->validate(['pesan' => 'required|string|max:2000', 'catatan_id' => 'nullable|integer']);
        $toko = $this->tokoAktif();
        $konteks = $this->catatanMilik($data['catatan_id'] ?? session('chat_agen_konteks'));
        if (array_key_exists('catatan_id', $data)) session(['chat_agen_konteks' => $konteks?->id]);
        $lain = Catatan::where('store_id', $toko->id)->where('is_template', false)
            ->orderByDesc('updated_at')->limit(30)->get()->all();
        $riwayat = session('chat_agen_riwayat', []);
        $riwayat[] = ['peran' => 'pemilik', 'teks' => $data['pesan'], 'konteks' => $konteks?->judul];
        $formatBerkas = \App\Support\BerkasAgen::deteksi($data['pesan']);
        if ($formatBerkas !== null) {
            $berkas = \App\Support\BerkasAgen::buat($toko, $data['pesan'], $formatBerkas, 'chat-agen');
            $jawaban = 'Sudah saya buatkan berkas ' . $berkas['format_label'] . ': ' . $berkas['judul']
                . '. Ringkasannya, ' . $berkas['ringkasan']
                . '. Angka dihitung server dari data tokomu sendiri. Tautan unduh berlaku sampai '
                . $berkas['berlaku_sampai'] . ' dan hanya bisa dibuka akun toko ini.';
            unset($berkas['ringkasan']);
            $riwayat[] = ['peran' => 'agen', 'teks' => $jawaban, 'konteks' => $konteks?->judul,
                'catatan_id' => null, 'mesin' => 'Server', 'berkas' => $berkas];
        } else {
            $ai = new CatatanAi();
            $jawaban = $ai->jawabChat($data['pesan'], $konteks, $toko, $lain);
            $riwayat[] = ['peran' => 'agen', 'teks' => $jawaban, 'konteks' => $konteks?->judul,
                'catatan_id' => $konteks?->id, 'mesin' => $ai->pakaiGemini ? 'Gemini' : 'Mesin lokal'];
        }
        session(['chat_agen_riwayat' => array_slice($riwayat, -60)]);
        return redirect('/chat-agen');
    }

    /** Sisipkan jawaban agen ke catatan hanya sesudah pemilik menekan setujui. */
    public function sisip(Request $request) {
        $data = $request->validate(['indeks' => 'required|integer', 'catatan_id' => 'required|integer']);
        $riwayat = session('chat_agen_riwayat', []);
        $pesan = $riwayat[$data['indeks']] ?? null;
        $catatan = $this->catatanMilik($data['catatan_id']);
        if (! $pesan || ($pesan['peran'] ?? '') !== 'agen' || ! $catatan) {
            return back()->with('galat', 'Jawaban atau catatan tujuan tidak ditemukan di toko kamu.');
        }
        \App\Models\CatatanVersi::create(['catatan_id' => $catatan->id, 'judul' => $catatan->judul, 'isi_html' => $catatan->isi_html]);
        $html = CatatanHtml::sanitasi($catatan->isi_html . '<h2>Jawaban Chat Agen</h2>' . CatatanHtml::dariTeks($pesan['teks']));
        $catatan->update(['isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html)]);
        return redirect('/catatan/' . $catatan->id)->with('sukses', 'Jawaban agen disisipkan ke catatan sesudah persetujuanmu.');
    }

    public function baru() {
        session(['chat_agen_riwayat' => [], 'chat_agen_konteks' => null]);
        return redirect('/chat-agen')->with('sukses', 'Obrolan baru dimulai.');
    }
}
