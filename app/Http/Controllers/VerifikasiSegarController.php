<?php
namespace App\Http\Controllers;

use App\Support\VerifikasiSegar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Halaman verifikasi ulang sandi dan 2FA untuk aksi sensitif penjual. */
class VerifikasiSegarController extends Controller
{
    public function form(Request $request)
    {
        return view('keamanan.verifikasi-segar', [
            'title' => 'Verifikasi Kata Sandi',
            'pending' => VerifikasiSegar::pending($request),
            'duaFaktor' => (bool) ($request->user()?->two_factor_confirmed_at && $request->user()?->two_factor_secret),
        ]);
    }

    public function verifikasi(Request $request)
    {
        $data = $request->validate([
            'sandi' => ['required', 'string'],
            'kode_2fa' => ['nullable', 'string', 'max:32'],
        ], ['sandi.required' => 'Isi kata sandi akunmu.']);
        $user = $request->user();
        $kunci = 'verifikasi-segar-gagal:' . $user->id . ':' . $request->ip();
        $kunciAkun = 'verifikasi-segar-gagal-akun:' . $user->id;
        if (RateLimiter::tooManyAttempts($kunci, 5) || RateLimiter::tooManyAttempts($kunciAkun, 10)) {
            return back()->withErrors(['sandi' => 'Terlalu banyak kata sandi salah. Coba lagi sekitar '
                . max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60)) . ' menit lagi.']);
        }
        $salah = VerifikasiSegar::periksaBukti($request, $data['sandi'], (string) ($data['kode_2fa'] ?? ''));
        if ($salah !== null) {
            RateLimiter::hit($kunci, 900);
            RateLimiter::hit($kunciAkun, 900);
            \App\Models\AktivitasKeamanan::catat($user, 'Verifikasi segar aksi sensitif gagal', $request);
            return back()->withErrors(['sandi' => $salah]);
        }
        RateLimiter::clear($kunci);
        RateLimiter::clear($kunciAkun);
        \App\Models\AktivitasKeamanan::catat($user, 'Verifikasi segar aksi sensitif berhasil', $request);
        $pending = VerifikasiSegar::pending($request);
        if (! $pending) {
            return redirect('/konsol')->with('sukses', 'Verifikasi berhasil. Aksi sensitif bisa dijalankan dalam 10 menit ke depan.');
        }
        if (in_array($pending['method'] ?? 'GET', ['GET', 'HEAD'], true)) {
            return redirect($pending['path'])->with('sukses', 'Verifikasi berhasil, aksi dilanjutkan.');
        }
        if (! empty($pending['ada_berkas'])) {
            // Berkas unggahan tidak disimpan di sesi. Isian teks dipulihkan
            // lewat old input, berkas dipilih ulang oleh pengguna.
            return redirect($pending['kembali'] ?? '/konsol')
                ->withInput(is_array($pending['input'] ?? null) ? $pending['input'] : [])
                ->with('sukses', 'Verifikasi berhasil. Isianmu dipulihkan, pilih ulang berkasnya lalu kirim lagi dalam 10 menit.');
        }
        return redirect('/verifikasi-segar/lanjutkan')
            ->with('sukses', 'Verifikasi berhasil. Periksa ringkasan aksi tersimpan, lalu kirim ulang.');
    }

    /** Form kirim ulang aksi tersimpan, isian dari server bukan dari klien. */
    public function lanjutkan(Request $request)
    {
        $pending = VerifikasiSegar::pending($request);
        if (! $pending || in_array($pending['method'] ?? 'GET', ['GET', 'HEAD'], true) || ! VerifikasiSegar::segar($request)) {
            return redirect('/verifikasi-segar')->with('gagal', 'Aksi tersimpan sudah kedaluwarsa atau verifikasi belum segar. Ulangi aksinya dari halaman semula.');
        }
        return view('keamanan.verifikasi-segar-lanjutkan', [
            'title' => 'Kirim Ulang Aksi',
            'pending' => $pending,
            'isian' => $this->ratakan(is_array($pending['input'] ?? null) ? $pending['input'] : []),
        ]);
    }

    /** Ratakan input bersarang menjadi pasangan nama dan nilai form. */
    private function ratakan(array $input, string $awalan = ''): array
    {
        $hasil = [];
        foreach ($input as $kunci => $nilai) {
            $nama = $awalan === '' ? (string) $kunci : $awalan . '[' . $kunci . ']';
            if (is_array($nilai)) {
                $hasil = array_merge($hasil, $this->ratakan($nilai, $nama));
            } elseif (is_bool($nilai)) {
                $hasil[] = [$nama, $nilai ? '1' : '0'];
            } elseif ($nilai !== null) {
                $hasil[] = [$nama, (string) $nilai];
            }
        }
        return $hasil;
    }
}
