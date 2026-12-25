<?php

namespace App\Http\Controllers;

use App\Support\RekapOptimasiTab;
use Illuminate\Http\Request;

/**
 * Satu menu Rekap dan Optimasi dengan enam tab.
 *
 * Data tiap tab diambil dari pengendali asalnya supaya angka tetap satu
 * sumber server: bab rekap dari RekapController dan RekapPenjual, tugas
 * dan staf dari OptimasiController, digest mingguan di tab Ringkasan.
 * Route lama diarahkan ke tab yang benar, ekspor dan aksi POST lama
 * tetap hidup di alamatnya masing masing.
 */
class RekapOptimasiController extends Controller
{
    public function index(Request $request, RekapController $rekap, OptimasiController $optimasi, DigestController $digest)
    {
        $tab = RekapOptimasiTab::tabSah($request->query('tab'));
        $bab = RekapOptimasiTab::babSah($tab, $request->query('bab'));
        $data = [
            'title' => 'Rekap dan Optimasi',
            'tabAktif' => $tab,
            'tabList' => RekapOptimasiTab::TAB,
        ];
        if ($bab !== null) {
            $data += $rekap->dataRekap($request, $bab);
            $data['babList'] = RekapOptimasiTab::babList($tab);
            $data['title'] = 'Rekap dan Optimasi · ' . RekapOptimasiTab::TAB[$tab];
        }
        if ($tab === 'ringkasan') {
            $data += $digest->dataDigest();
        }
        if ($tab === 'tugas' || $tab === 'staf') {
            $data += $optimasi->dataOptimasi($request);
            $data['bagianOptimasi'] = $tab;
            $data['title'] = 'Rekap dan Optimasi · ' . RekapOptimasiTab::TAB[$tab];
        }
        return view('rekap-optimasi.index', $data);
    }

    /** /rekap lama, bab dan saring periode diteruskan apa adanya. */
    public function lamaRekap(Request $request)
    {
        $bab = (string) $request->query('bab', 'keseluruhan');
        $tab = RekapOptimasiTab::tabUntukBab($bab);
        $query = array_intersect_key($request->query(),
            array_flip(['dari', 'sampai', 'rentang', 'banding', 'saring']));
        $query['bab'] = RekapOptimasiTab::babSah($tab, $bab);
        return redirect(RekapOptimasiTab::url($tab, $query));
    }

    /** /optimasi lama menjadi tab Tugas Optimasi. */
    public function lamaOptimasi()
    {
        return redirect(RekapOptimasiTab::url('tugas'));
    }

    /** /digest lama menjadi bagian digest di tab Ringkasan. */
    public function lamaDigest()
    {
        return redirect(RekapOptimasiTab::url('ringkasan') . '#digest');
    }
}
