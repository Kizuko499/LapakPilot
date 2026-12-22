<?php
namespace App\Http\Controllers;
use App\Models\Catatan;
use App\Models\CatatanFolder;
use App\Models\CatatanLabel;
use App\Models\CatatanLampiran;
use App\Models\CatatanShare;
use App\Models\CatatanVersi;
use App\Support\CatatanAi;
use App\Support\CatatanHtml;
use App\Support\CatatanImpor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatatanController extends Controller {
    private function milik(Catatan $catatan): Catatan { $this->pastikanMilikToko($catatan); return $catatan; }
    private function cari(int $id, bool $sampah = false): Catatan {
        $q = $sampah ? Catatan::withTrashed() : Catatan::query();
        return $this->milik($q->findOrFail($id));
    }

    public function index(Request $request) {
        $toko = $this->tokoAktif();
        $sampah = $request->boolean('sampah');
        $q = Catatan::with(['folder', 'labels'])->withCount('lampirans')->where('store_id', $toko->id);
        if ($sampah) $q->onlyTrashed();
        if ($request->boolean('template')) $q->where('is_template', true);
        elseif (! $sampah) $q->where('is_template', false);
        if ($cari = trim((string) $request->input('q'))) {
            $pola = '%' . addcslashes($cari, '%_\\') . '%';
            $q->where(fn ($w) => $w->where('judul', 'like', $pola)->orWhere('isi_teks', 'like', $pola));
        }
        if ($request->filled('folder')) $q->where('folder_id', (int) $request->input('folder'));
        if ($request->filled('label')) $q->whereHas('labels', fn ($w) => $w->where('catatan_labels.id', (int) $request->input('label')));
        if ($request->boolean('pin')) $q->where('pin', true);
        if ($request->boolean('pengingat')) $q->whereNotNull('pengingat_at')->where('pengingat_at', '<=', now()->addDays(7));
        $urut = $request->input('urut', 'pin');
        match ($urut) {
            'lama' => $q->orderBy('updated_at'),
            'judul' => $q->orderBy('judul'),
            'manual' => $q->orderBy('urutan')->orderByDesc('updated_at'),
            default => $q->orderByDesc('pin')->orderByDesc('updated_at'),
        };
        return view('catatan.index', [
            'title' => 'Catatan Penjual',
            'catatans' => $q->limit(200)->get(),
            'folders' => CatatanFolder::where('store_id', $toko->id)->orderBy('urutan')->orderBy('nama')->get(),
            'labels' => CatatanLabel::where('store_id', $toko->id)->orderBy('nama')->get(),
            'templates' => Catatan::where('store_id', $toko->id)->where('is_template', true)->latest()->get(),
            'templateBawaan' => array_keys(CatatanHtml::templateBawaan()),
            'sampah' => $sampah,
            'jumlahSampah' => Catatan::onlyTrashed()->where('store_id', $toko->id)->count(),
            'pengingatDekat' => Catatan::where('store_id', $toko->id)->where('is_template', false)
                ->whereNotNull('pengingat_at')->where('pengingat_at', '<=', now()->addDays(7))->orderBy('pengingat_at')->limit(10)->get(),
        ]);
    }

    public function store(Request $request) {
        $toko = $this->tokoAktif();
        $data = $request->validate(['judul' => 'nullable|string|max:200', 'template_bawaan' => 'nullable|string|max:80',
            'template_id' => 'nullable|integer', 'folder_id' => 'nullable|integer']);
        $html = '<p></p>'; $judul = trim((string) ($data['judul'] ?? '')) ?: 'Catatan baru';
        if (! empty($data['template_bawaan']) && isset(CatatanHtml::templateBawaan()[$data['template_bawaan']])) {
            $html = CatatanHtml::templateBawaan()[$data['template_bawaan']];
            if (empty($data['judul'])) $judul = $data['template_bawaan'];
        }
        if (! empty($data['template_id'])) {
            $tpl = Catatan::where('store_id', $toko->id)->where('is_template', true)->findOrFail($data['template_id']);
            $html = (string) $tpl->isi_html; if (empty($data['judul'])) $judul = $tpl->judul;
        }
        $folderId = $this->folderMilik($data['folder_id'] ?? null);
        $catatan = Catatan::create(['store_id' => $toko->id, 'folder_id' => $folderId, 'judul' => $judul,
            'isi_html' => CatatanHtml::sanitasi($html), 'isi_teks' => CatatanHtml::teks($html),
            'urutan' => (int) Catatan::where('store_id', $toko->id)->max('urutan') + 1]);
        return redirect('/catatan/' . $catatan->id)->with('sukses', 'Catatan dibuat.');
    }

    private function folderMilik($id): ?int {
        if (! $id) return null;
        return CatatanFolder::where('store_id', $this->tokoAktif()->id)->findOrFail((int) $id)->id;
    }

    public function editor(int $id) {
        $catatan = $this->cari($id)->load(['folder', 'labels', 'lampirans', 'versis', 'shares']);
        $toko = $this->tokoAktif();
        return view('catatan.editor', [
            'title' => $catatan->judul, 'catatan' => $catatan, 'toko' => $toko,
            'folders' => CatatanFolder::where('store_id', $toko->id)->orderBy('nama')->get(),
            'labels' => CatatanLabel::where('store_id', $toko->id)->orderBy('nama')->get(),
            'htmlTampil' => CatatanHtml::renderBlok($catatan->isi_html, $toko),
            'usulan' => session('catatan_usulan_' . $catatan->id),
            'tautanBersama' => session('catatan_tautan_' . $catatan->id),
        ]);
    }

    public function update(Request $request, int $id) {
        $catatan = $this->cari($id);
        $data = $request->validate([
            'judul' => 'required|string|max:200', 'isi_html' => 'nullable|string|max:' . CatatanHtml::MAKS_HTML,
            'folder_id' => 'nullable|integer', 'labels' => 'nullable|string|max:500',
            'pengingat_at' => 'nullable|date', 'tugas' => 'nullable|string|max:10000',
        ]);
        $html = CatatanHtml::sanitasi($data['isi_html'] ?? '');
        if ($html !== $catatan->isi_html || $data['judul'] !== $catatan->judul) $this->simpanVersi($catatan);
        $catatan->update(['judul' => $data['judul'], 'isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html),
            'folder_id' => $this->folderMilik($data['folder_id'] ?? null),
            'pin' => $request->boolean('pin'), 'pengingat_at' => $data['pengingat_at'] ?? null,
            'tugas' => $this->uraiTugas($data['tugas'] ?? null)]);
        $this->sinkronLabel($catatan, (string) ($data['labels'] ?? ''));
        return back()->with('sukses', 'Catatan disimpan. Versi sebelumnya masuk riwayat.');
    }

    private function uraiTugas(?string $json): ?array {
        if (! $json) return null;
        $data = json_decode($json, true);
        if (! is_array($data)) return null;
        return collect($data)->take(50)->map(fn ($t) => [
            'teks' => mb_substr(trim((string) ($t['teks'] ?? '')), 0, 200),
            'selesai' => (bool) ($t['selesai'] ?? false),
            'tempo' => isset($t['tempo']) && strtotime((string) $t['tempo']) ? date('Y-m-d', strtotime((string) $t['tempo'])) : null,
        ])->filter(fn ($t) => $t['teks'] !== '')->values()->all();
    }

    private function sinkronLabel(Catatan $catatan, string $teks): void {
        $nama = collect(explode(',', $teks))->map(fn ($n) => mb_substr(trim($n), 0, 60))->filter()->unique()->take(10);
        $ids = $nama->map(fn ($n) => CatatanLabel::firstOrCreate(
            ['store_id' => $catatan->store_id, 'nama' => $n])->id);
        $catatan->labels()->sync($ids);
    }

    private function simpanVersi(Catatan $catatan): void {
        CatatanVersi::create(['catatan_id' => $catatan->id, 'judul' => $catatan->judul, 'isi_html' => $catatan->isi_html]);
        $lebih = CatatanVersi::where('catatan_id', $catatan->id)->orderByDesc('id')->pluck('id')->slice(30)->values();
        if ($lebih->isNotEmpty()) CatatanVersi::whereIn('id', $lebih)->delete();
    }

    public function pin(int $id) { $c = $this->cari($id); $c->update(['pin' => ! $c->pin]); return back()->with('sukses', $c->pin ? 'Catatan dipin.' : 'Pin dilepas.'); }

    public function duplikat(int $id) {
        $c = $this->cari($id);
        $baru = $c->replicate(['pin']); $baru->urutan = (int) Catatan::where('store_id', $c->store_id)->max('urutan') + 1; $baru->judul = mb_substr($c->judul . ' (salinan)', 0, 200); $baru->pin = false; $baru->save();
        $baru->labels()->sync($c->labels()->pluck('catatan_labels.id'));
        return redirect('/catatan/' . $baru->id)->with('sukses', 'Catatan diduplikat. Lampiran tidak ikut disalin.');
    }

    public function jadiTemplate(int $id) {
        $c = $this->cari($id); $c->update(['is_template' => ! $c->is_template]);
        return back()->with('sukses', $c->is_template ? 'Catatan disimpan sebagai template toko.' : 'Template dikembalikan menjadi catatan biasa.');
    }

    public function urutan(Request $request, int $id) {
        $c = $this->cari($id);
        $arah = $request->input('arah') === 'naik' ? -1 : 1;
        $semua = Catatan::where('store_id', $c->store_id)->where('is_template', false)
            ->orderBy('urutan')->orderByDesc('updated_at')->orderBy('id')->get()->values();
        $i = $semua->search(fn ($x) => $x->id === $c->id);
        $j = $i === false ? -1 : $i + $arah;
        if ($i !== false && $j >= 0 && $j < $semua->count()) {
            [$semua[$i], $semua[$j]] = [$semua[$j], $semua[$i]];
            foreach ($semua as $pos => $x) if ((int) $x->urutan !== $pos + 1) $x->update(['urutan' => $pos + 1]);
        }
        return back()->with('sukses', 'Urutan catatan diubah.');
    }

    public function sampah(int $id) { $this->cari($id)->delete(); return redirect('/catatan')->with('sukses', 'Catatan masuk sampah dan bisa dipulihkan.'); }
    public function pulihkan(int $id) { $this->cari($id, true)->restore(); return redirect('/catatan?sampah=1')->with('sukses', 'Catatan dipulihkan dari sampah.'); }

    public function hapusPermanen(Request $request, int $id) {
        $c = $this->cari($id, true);
        if (! $c->trashed()) return back()->with('galat', 'Hanya catatan di sampah yang bisa dihapus permanen.');
        if ($request->input('konfirmasi') !== 'HAPUS') return back()->with('galat', 'Ketik HAPUS untuk konfirmasi hapus permanen.');
        foreach ($c->lampirans as $l) Storage::disk('local')->delete($l->path);
        $c->forceDelete();
        return redirect('/catatan?sampah=1')->with('sukses', 'Catatan dihapus permanen beserta lampirannya.');
    }

    public function folderBaru(Request $request) {
        $data = $request->validate(['nama' => 'required|string|max:80']);
        CatatanFolder::create(['store_id' => $this->tokoAktif()->id, 'nama' => trim($data['nama'])]);
        return back()->with('sukses', 'Folder dibuat.');
    }
    public function folderUbah(Request $request, int $folder) {
        $f = CatatanFolder::where('store_id', $this->tokoAktif()->id)->findOrFail($folder);
        $f->update(['nama' => mb_substr(trim((string) $request->input('nama')), 0, 80) ?: $f->nama]);
        return back()->with('sukses', 'Nama folder diubah.');
    }
    public function folderHapus(int $folder) {
        $f = CatatanFolder::where('store_id', $this->tokoAktif()->id)->findOrFail($folder);
        Catatan::withTrashed()->where('folder_id', $f->id)->update(['folder_id' => null]);
        $f->delete();
        return redirect('/catatan')->with('sukses', 'Folder dihapus, catatannya tetap ada tanpa folder.');
    }
    public function labelHapus(int $label) {
        CatatanLabel::where('store_id', $this->tokoAktif()->id)->findOrFail($label)->delete();
        return back()->with('sukses', 'Label dihapus dari semua catatan.');
    }

    public function lampiranUnggah(Request $request, int $id) {
        $catatan = $this->cari($id);
        $request->validate(['berkas' => 'required|array|max:10',
            'berkas.*' => 'file|max:5120|mimes:png,jpg,jpeg,webp,gif,pdf,txt,md,csv,docx']);
        if ($catatan->lampirans()->count() + count($request->file('berkas')) > 50) {
            return back()->with('galat', 'Lampiran catatan ini sudah mencapai batas 50 berkas. Hapus yang tidak dipakai dulu.');
        }
        $urutan = (int) $catatan->lampirans()->max('urutan');
        foreach ($request->file('berkas') as $file) {
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $path = $file->store('catatan/' . $catatan->store_id . '/' . $catatan->id, 'local');
            CatatanLampiran::create(['catatan_id' => $catatan->id, 'store_id' => $catatan->store_id,
                'path' => $path, 'nama' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime' => $mime, 'ukuran' => $file->getSize(),
                'jenis' => str_starts_with($mime, 'image/') ? 'foto' : 'file', 'urutan' => ++$urutan]);
        }
        return back()->with('sukses', 'Lampiran diunggah. Foto bisa disisipkan ke isi, diberi keterangan, diatur ukuran dan urutannya.');
    }

    private function lampiranMilik(int $id): CatatanLampiran {
        $l = CatatanLampiran::findOrFail($id); $this->pastikanMilikToko($l); return $l;
    }

    public function lampiranBerkas(int $lampiran) {
        $l = $this->lampiranMilik($lampiran);
        abort_unless(Storage::disk('local')->exists($l->path), 404);
        return Storage::disk('local')->response($l->path, $l->nama, ['Content-Type' => $l->mime,
            'Content-Disposition' => ($l->jenis === 'foto' ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $l->nama) . '"',
            'X-Content-Type-Options' => 'nosniff']);
    }

    public function lampiranUbah(Request $request, int $lampiran) {
        $l = $this->lampiranMilik($lampiran);
        $data = $request->validate(['keterangan' => 'nullable|string|max:300', 'lebar_persen' => 'nullable|integer|min:10|max:100']);
        $l->update(['keterangan' => $data['keterangan'] ?? null, 'lebar_persen' => $data['lebar_persen'] ?? $l->lebar_persen]);
        if ($request->filled('arah')) {
            $arah = $request->input('arah') === 'naik' ? -1 : 1;
            $tetangga = CatatanLampiran::where('catatan_id', $l->catatan_id)
                ->where('urutan', $arah < 0 ? '<' : '>', $l->urutan)->orderBy('urutan', $arah < 0 ? 'desc' : 'asc')->first();
            if ($tetangga) { [$l->urutan, $tetangga->urutan] = [$tetangga->urutan, $l->urutan]; $l->save(); $tetangga->save(); }
        }
        return back()->with('sukses', 'Lampiran diperbarui.');
    }

    public function lampiranHapus(int $lampiran) {
        $l = $this->lampiranMilik($lampiran);
        Storage::disk('local')->delete($l->path); $l->delete();
        return back()->with('sukses', 'Lampiran dihapus.');
    }

    public function impor(Request $request) {
        $request->validate(['berkas' => 'required|file|max:5120', 'ocr_teks' => 'nullable|string|max:50000']);
        $file = $request->file('berkas');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, CatatanImpor::EKSTENSI, true)) return back()->with('galat', 'Format belum didukung. Pakai teks, Markdown, CSV, Word .docx, PDF, atau gambar.');
        try {
            $hasil = CatatanImpor::konversi($file->getRealPath(), $file->getClientOriginalName());
        } catch (\RuntimeException $e) { return back()->with('galat', $e->getMessage()); }
        $html = CatatanHtml::sanitasi($hasil['html']);
        $ocr = trim((string) $request->input('ocr_teks'));
        if ($ocr !== '') $html .= '<h2>Teks hasil OCR browser</h2>' . CatatanHtml::dariTeks(mb_substr($ocr, 0, 50000));
        $catatan = Catatan::create(['store_id' => $this->tokoAktif()->id, 'judul' => $hasil['judul'],
            'isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html),
            'urutan' => (int) Catatan::where('store_id', $this->tokoAktif()->id)->max('urutan') + 1]);
        // Berkas asli selalu disimpan sebagai lampiran supaya pratinjau dan unduh tetap bisa.
        $path = $file->store('catatan/' . $catatan->store_id . '/' . $catatan->id, 'local');
        CatatanLampiran::create(['catatan_id' => $catatan->id, 'store_id' => $catatan->store_id, 'path' => $path,
            'nama' => mb_substr($file->getClientOriginalName(), 0, 200), 'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'ukuran' => $file->getSize(), 'jenis' => str_starts_with((string) $file->getMimeType(), 'image/') ? 'foto' : 'file']);
        return redirect('/catatan/' . $catatan->id)->with('sukses', 'Impor selesai. ' . $hasil['catatan']);
    }

    public function ekspor(int $id, string $format) {
        $catatan = $this->cari($id)->load('lampirans');
        $toko = $this->tokoAktif();
        $nama = Str::slug($catatan->judul) ?: 'catatan';
        $html = $this->sematkanFoto(CatatanHtml::renderBlok($catatan->isi_html, $toko), $catatan);
        return match ($format) {
            'pdf' => \Barryvdh\DomPDF\Facade\Pdf::loadView('catatan.pdf', ['catatan' => $catatan, 'html' => $html, 'toko' => $toko])->download($nama . '.pdf'),
            'word' => response('<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word"><head><meta charset="utf-8"><title>' . e($catatan->judul) . '</title></head><body><h1>' . e($catatan->judul) . '</h1>' . $html . '</body></html>')
                ->header('Content-Type', 'application/msword')->header('Content-Disposition', 'attachment; filename="' . $nama . '.doc"'),
            'md' => response('# ' . $catatan->judul . "\n\n" . CatatanHtml::keMarkdown($catatan->isi_html))
                ->header('Content-Type', 'text/markdown; charset=utf-8')->header('Content-Disposition', 'attachment; filename="' . $nama . '.md"'),
            'html' => response('<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' . e($catatan->judul) . '</title></head><body><h1>' . e($catatan->judul) . '</h1>' . $html . '</body></html>')
                ->header('Content-Type', 'text/html; charset=utf-8')->header('Content-Disposition', 'attachment; filename="' . $nama . '.html"'),
            'txt' => response($catatan->judul . "\n\n" . $catatan->isi_teks)
                ->header('Content-Type', 'text/plain; charset=utf-8')->header('Content-Disposition', 'attachment; filename="' . $nama . '.txt"'),
            'zip' => $this->eksporZip($catatan, $nama),
            default => abort(404),
        };
    }

    /** Foto lampiran disematkan data URI agar PDF, Word, dan HTML ekspor berdiri sendiri. */
    private function sematkanFoto(string $html, Catatan $catatan): string {
        return preg_replace_callback('#/catatan/lampiran/(\d+)/berkas#', function ($m) use ($catatan) {
            $l = $catatan->lampirans->firstWhere('id', (int) $m[1]);
            if (! $l || $l->jenis !== 'foto' || $l->ukuran > 2 * 1024 * 1024
                || ! Storage::disk('local')->exists($l->path)) return $m[0];
            return 'data:' . $l->mime . ';base64,' . base64_encode(Storage::disk('local')->get($l->path));
        }, $html) ?? $html;
    }

    private function eksporZip(Catatan $catatan, string $nama) {
        $tmp = tempnam(sys_get_temp_dir(), 'catatan');
        $zip = new \ZipArchive(); $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString($nama . '.txt', $catatan->judul . "\n\n" . $catatan->isi_teks);
        $zip->addFromString($nama . '.md', '# ' . $catatan->judul . "\n\n" . CatatanHtml::keMarkdown($catatan->isi_html));
        foreach ($catatan->lampirans as $l) {
            if (Storage::disk('local')->exists($l->path)) $zip->addFile(Storage::disk('local')->path($l->path), 'lampiran/' . basename($l->nama));
        }
        $zip->close();
        return response()->download($tmp, $nama . '.zip')->deleteFileAfterSend(true);
    }

    public function ai(Request $request, int $id) {
        $catatan = $this->cari($id);
        $aksi = $request->validate(['aksi' => 'required|in:ringkas,rapikan,judul,label,tabel,grafik'])['aksi'];
        $usulan = (new CatatanAi())->usulan($aksi, $catatan, $this->tokoAktif());
        session(['catatan_usulan_' . $catatan->id => $usulan + ['aksi' => $aksi]]);
        return back()->with('sukses', 'Usulan AI siap ditinjau. Belum diterapkan, setujui dulu untuk memasangnya.');
    }

    public function aiSetujui(int $id) {
        $catatan = $this->cari($id);
        $usulan = session('catatan_usulan_' . $catatan->id);
        if (! $usulan) return back()->with('galat', 'Tidak ada usulan AI yang menunggu persetujuan.');
        $this->simpanVersi($catatan);
        $html = CatatanHtml::sanitasi($usulan['html'] ?? $catatan->isi_html);
        $catatan->update(['judul' => mb_substr((string) ($usulan['judul'] ?? $catatan->judul), 0, 200),
            'isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html)]);
        if (! empty($usulan['label'])) $this->sinkronLabel($catatan, implode(',', (array) $usulan['label']));
        session()->forget('catatan_usulan_' . $catatan->id);
        return back()->with('sukses', 'Usulan AI diterapkan. Versi sebelumnya tersimpan di riwayat.');
    }

    public function aiTolak(int $id) {
        session()->forget('catatan_usulan_' . $this->cari($id)->id);
        return back()->with('sukses', 'Usulan AI ditolak, catatan tidak berubah.');
    }

    public function versiPulihkan(int $id, int $versi) {
        $catatan = $this->cari($id);
        $v = CatatanVersi::where('catatan_id', $catatan->id)->findOrFail($versi);
        $this->simpanVersi($catatan);
        $html = CatatanHtml::sanitasi($v->isi_html);
        $catatan->update(['judul' => $v->judul, 'isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html)]);
        return back()->with('sukses', 'Versi lama dipulihkan. Isi sebelum pemulihan ikut tersimpan sebagai versi.');
    }

    public function shareBuat(Request $request, int $id) {
        $catatan = $this->cari($id);
        $data = $request->validate(['password' => 'nullable|string|min:4|max:100', 'hari' => 'nullable|integer|min:1|max:365']);
        $token = Str::random(48);
        CatatanShare::create(['catatan_id' => $catatan->id, 'token_hash' => hash('sha256', $token),
            'password_hash' => ! empty($data['password']) ? Hash::make($data['password']) : null,
            'expires_at' => ! empty($data['hari']) ? now()->addDays((int) $data['hari']) : null]);
        session(['catatan_tautan_' . $catatan->id => url('/catatan-bersama/' . $token)]);
        return back()->with('sukses', 'Tautan berbagi dibuat. Salin sekarang, token hanya ditampilkan sekali dan tersimpan sebagai hash.');
    }

    public function shareCabut(int $id, int $share) {
        $catatan = $this->cari($id);
        CatatanShare::where('catatan_id', $catatan->id)->findOrFail($share)->update(['revoked_at' => now()]);
        return back()->with('sukses', 'Tautan berbagi dicabut.');
    }

    public function presentasi(int $id) {
        $catatan = $this->cari($id);
        $html = CatatanHtml::renderBlok($catatan->isi_html, $this->tokoAktif());
        $slide = preg_split('/(?=<h[12][ >])|<hr\s*\/?>/i', $html) ?: [];
        $slide = array_values(array_filter(array_map('trim', $slide), fn ($s) => strip_tags($s) !== '' || str_contains($s, '<img')));
        if ($slide === []) $slide = ['<h1>' . e($catatan->judul) . '</h1>'];
        array_unshift($slide, '<h1>' . e($catatan->judul) . '</h1><p>' . e($this->tokoAktif()->name) . '</p>');
        return view('catatan.presentasi', ['title' => 'Presentasi ' . $catatan->judul, 'catatan' => $catatan, 'slide' => $slide]);
    }

    // Berbagi publik hanya-baca.
    private function shareDariToken(string $token): CatatanShare {
        $share = CatatanShare::with('catatan')->where('token_hash', hash('sha256', $token))->first();
        abort_unless($share && $share->aktif() && $share->catatan && ! $share->catatan->trashed(), 404);
        return $share;
    }

    public function bersama(string $token) {
        $share = $this->shareDariToken($token);
        if ($share->password_hash && ! session('catatan_bersama_' . $share->id)) {
            return view('catatan.bersama-masuk', ['title' => 'Catatan bersama', 'token' => $token]);
        }
        $share->increment('dibuka');
        $catatan = $share->catatan->load('lampirans');
        $toko = \App\Models\Store::find($catatan->store_id);
        $html = CatatanHtml::renderBlok($catatan->isi_html, $toko);
        $html = preg_replace('#/catatan/lampiran/(\d+)/berkas#', '/catatan-bersama/' . $token . '/lampiran/$1', $html);
        return view('catatan.bersama', ['title' => $catatan->judul, 'catatan' => $catatan, 'html' => $html, 'share' => $share, 'token' => $token]);
    }

    public function bersamaMasuk(Request $request, string $token) {
        $share = $this->shareDariToken($token);
        if (! $share->password_hash || ! Hash::check((string) $request->input('password'), $share->password_hash)) {
            return back()->with('galat', 'Kata sandi salah.');
        }
        session(['catatan_bersama_' . $share->id => true]);
        return redirect('/catatan-bersama/' . $token);
    }

    public function bersamaLampiran(string $token, int $lampiran) {
        $share = $this->shareDariToken($token);
        if ($share->password_hash && ! session('catatan_bersama_' . $share->id)) abort(403);
        $l = CatatanLampiran::where('catatan_id', $share->catatan_id)->findOrFail($lampiran);
        abort_unless(Storage::disk('local')->exists($l->path), 404);
        return Storage::disk('local')->response($l->path, $l->nama, ['Content-Type' => $l->mime,
            'Content-Disposition' => ($l->jenis === 'foto' ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $l->nama) . '"',
            'X-Content-Type-Options' => 'nosniff']);
    }
}
