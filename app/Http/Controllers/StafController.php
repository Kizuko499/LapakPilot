<?php

namespace App\Http\Controllers;

use App\Models\IzinStafToko;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Kelola staf toko dan terima undangan.
 *
 * Pemilik atau Admin mengundang lewat email dan peran. Tautan undangan
 * sekali pakai kedaluwarsa 7 hari, hanya hash-nya yang disimpan, dan
 * tautan mentah hanya ditampilkan sekali kepada pengundang untuk
 * diteruskan sendiri (email pengirim belum aktif, tidak diklaim terkirim).
 * Staf mendaftar atau masuk dengan akunnya sendiri, lalu terikat ke
 * toko itu saja. Mencabut akses berlaku seketika di permintaan berikutnya.
 */
class StafController extends Controller
{
    private function pastikanSiap(): void
    {
        abort_unless(IzinStafToko::siap(), 404, 'Fitur staf belum termigrasi di server ini.');
    }

    /** Undang staf baru atau perbarui peran dan izin staf yang sudah ada. */
    public function undang(Request $request)
    {
        $this->pastikanSiap();
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'undang staf')) return $redirect;
        $data = $request->validate([
            'email' => ['required', 'email', 'max:160'],
            'peran' => ['required', 'in:' . implode(',', array_merge(array_keys(IzinStafToko::PERAN), array_keys(IzinStafToko::PERAN_LAMA)))],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['in:' . implode(',', array_merge(array_keys(IzinStafToko::IZIN), ['nego']))],
        ], ['email.email' => 'Isi email staf yang benar.']);
        $toko = $this->tokoAktif();
        $email = Str::lower(trim($data['email']));
        $pemilik = User::where('store_id', $toko->id)->where('role', 'seller')->first();
        if ($pemilik && $email === Str::lower($pemilik->email)) {
            return back()->with('gagal', 'Email pemilik tidak perlu diundang sebagai staf, pemilik sudah punya akses penuh.');
        }
        $data['peran'] = IzinStafToko::peranNormal($data['peran']);
        $izinMentah = array_map(fn ($i) => $i === 'nego' ? 'kotak' : $i, $data['izin'] ?? []);
        $izin = array_values(array_unique($izinMentah)) ?: IzinStafToko::izinBawaan($data['peran']);
        $baris = IzinStafToko::where('store_id', $toko->id)->where('email', $email)->first();
        $sudahAktif = $baris && $baris->aksesHidup();

        $token = null;
        DB::transaction(function () use (&$baris, &$token, $toko, $email, $data, $izin, $request, $sudahAktif) {
            if (! $baris) {
                $baris = new IzinStafToko(['store_id' => $toko->id, 'email' => $email]);
            }
            $baris->peran = $data['peran'];
            $baris->izin = $izin;
            $baris->aktif = true;
            $baris->dicabut_pada = null;
            $baris->diundang_oleh = $request->user()->id;
            if (! $sudahAktif) {
                $token = Str::random(48);
                $baris->token_hash = hash('sha256', $token);
                $baris->token_kedaluwarsa_at = now()->addDays(7);
                $baris->user_id = null;
                $baris->diterima_pada = null;
            }
            $baris->save();
        });

        $oleh = $request->user()->name . ' (' . $request->user()->peranKonsolLabel() . ')';
        IzinStafToko::audit($toko->id, $sudahAktif ? 'peran_diubah' : 'diundang', $oleh,
            ($sudahAktif ? 'Peran staf diubah menjadi ' : 'Staf diundang sebagai ')
            . IzinStafToko::PERAN[$data['peran']] . ' untuk ' . $toko->name);

        if ($sudahAktif) {
            return back()->with('sukses', 'Peran ' . $email . ' diperbarui menjadi '
                . IzinStafToko::PERAN[$data['peran']] . ' dan berlaku seketika.');
        }
        return back()
            ->with('sukses', 'Undangan staf ' . $email . ' sebagai ' . IzinStafToko::PERAN[$data['peran']]
                . ' dibuat. Teruskan tautan di bawah ke staf itu, berlaku 7 hari dan sekali pakai. '
                . 'Email tidak dikirim otomatis dari LapakPilot.')
            ->with('undangan_staf', url('/staf/undangan/' . $token))
            ->with('undangan_staf_email', $email);
    }

    /** Buat tautan undangan baru, tautan lama langsung tidak berlaku. */
    public function kirimUlang(Request $request, int $staf)
    {
        $this->pastikanSiap();
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'undang ulang staf')) return $redirect;
        $baris = IzinStafToko::where('store_id', $this->tokoAktif()->id)->findOrFail($staf);
        if ($baris->aksesHidup()) {
            return back()->with('gagal', 'Staf ' . $baris->email . ' sudah aktif, tidak perlu undangan baru.');
        }
        $token = Str::random(48);
        $baris->update([
            'aktif' => true, 'dicabut_pada' => null, 'user_id' => null, 'diterima_pada' => null,
            'token_hash' => hash('sha256', $token), 'token_kedaluwarsa_at' => now()->addDays(7),
            'diundang_oleh' => $request->user()->id,
        ]);
        IzinStafToko::audit($baris->store_id, 'diundang_ulang',
            $request->user()->name . ' (' . $request->user()->peranKonsolLabel() . ')',
            'Undangan staf ' . $baris->peranLabel() . ' dibuat ulang untuk ' . $baris->store->name);
        return back()
            ->with('sukses', 'Tautan undangan baru untuk ' . $baris->email . ' dibuat, tautan lama tidak berlaku lagi. Teruskan tautan di bawah, berlaku 7 hari dan sekali pakai.')
            ->with('undangan_staf', url('/staf/undangan/' . $token))
            ->with('undangan_staf_email', $baris->email);
    }

    /** Cabut akses staf seketika. Akun stafnya sendiri tidak dihapus. */
    public function cabut(Request $request, int $staf)
    {
        $this->pastikanSiap();
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'cabut staf')) return $redirect;
        $baris = IzinStafToko::where('store_id', $this->tokoAktif()->id)->findOrFail($staf);
        $baris->update(['aktif' => false, 'dicabut_pada' => now(), 'token_hash' => null, 'token_kedaluwarsa_at' => null]);
        $this->hapusPushStaf($baris);
        IzinStafToko::audit($baris->store_id, 'dicabut',
            $request->user()->name . ' (' . $request->user()->peranKonsolLabel() . ')',
            'Akses staf ' . $baris->peranLabel() . ' dicabut dari ' . $baris->store->name);
        return back()->with('sukses', 'Akses staf ' . $baris->email . ' dicabut. Ia tidak bisa masuk konsol toko ini lagi mulai permintaan berikutnya.');
    }

    /** Hapus baris staf dari daftar toko ini. */
    public function hapus(Request $request, int $staf)
    {
        $this->pastikanSiap();
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'hapus staf')) return $redirect;
        $baris = IzinStafToko::where('store_id', $this->tokoAktif()->id)->findOrFail($staf);
        $this->hapusPushStaf($baris);
        $email = $baris->email;
        $label = $baris->peranLabel();
        $storeId = $baris->store_id;
        $namaToko = $baris->store->name;
        $baris->delete();
        IzinStafToko::audit($storeId, 'dihapus',
            $request->user()->name . ' (' . $request->user()->peranKonsolLabel() . ')',
            'Staf ' . $label . ' dihapus dari daftar ' . $namaToko);
        return back()->with('sukses', 'Staf ' . $email . ' dihapus dari daftar toko ini.');
    }

    /** Langganan WebPush peran penjual staf dicabut ikut dihapus. */
    private function hapusPushStaf(IzinStafToko $baris): void {
        if (! $baris->user_id) return;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('web_push_langganan')) {
                \App\Models\WebPushLangganan::where('user_id', $baris->user_id)
                    ->where('peran', 'penjual')->delete();
            }
        } catch (\Throwable) {}
    }

    private function barisDariToken(string $token): ?IzinStafToko
    {
        if (! IzinStafToko::siap() || strlen($token) < 32) {
            return null;
        }
        return IzinStafToko::with('store')
            ->where('token_hash', hash('sha256', $token))
            ->where('aktif', true)->whereNull('dicabut_pada')->whereNull('user_id')
            ->where('token_kedaluwarsa_at', '>', now())
            ->first();
    }

    public function terimaForm(string $token)
    {
        $baris = $this->barisDariToken($token);
        if (! $baris) {
            return view('auth.staf-undangan', ['baris' => null, 'token' => $token]);
        }
        $akunAda = User::where('email', $baris->email)->exists();
        return view('auth.staf-undangan', ['baris' => $baris, 'token' => $token, 'akunAda' => $akunAda]);
    }

    /**
     * Terima undangan: akun baru dibuat dengan kata sandi pilihan staf,
     * atau akun yang sudah ada membuktikan kata sandinya. Email akun
     * wajib sama dengan email undangan. Token hangus sesudah dipakai.
     */
    public function terima(Request $request, string $token)
    {
        $baris = $this->barisDariToken($token);
        if (! $baris) {
            return back()->with('gagal', 'Tautan undangan tidak berlaku, sudah dipakai, atau kedaluwarsa. Minta tautan baru ke pemilik toko.');
        }
        $akun = User::where('email', $baris->email)->first();
        if ($akun && $akun->penjual()) {
            return back()->with('gagal', 'Email undangan ini milik akun pemilik toko, jadi tidak bisa menjadi staf. Minta undangan ke email lain.');
        }
        if ($akun && $akun->role === 'staff' && $akun->store_id && (int) $akun->store_id !== (int) $baris->store_id
            && $akun->staf()) {
            return back()->with('gagal', 'Akun ini masih menjadi staf toko lain. Minta pemilik toko lama mencabut aksesmu dulu, atau pakai email lain.');
        }

        if ($akun) {
            $data = $request->validate(['password' => ['required', 'string']],
                ['password.required' => 'Isi kata sandi akunmu untuk menerima undangan.']);
            if (! Hash::check($data['password'], $akun->password)) {
                return back()->withErrors(['password' => 'Kata sandi akun ' . $baris->email . ' salah.']);
            }
        } else {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:60'],
                'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(10)->numbers()],
            ], ['name.required' => 'Isi namamu.']);
            $akun = new User(['name' => $data['name'], 'email' => $baris->email, 'password' => $data['password']]);
        }

        DB::transaction(function () use ($akun, $baris) {
            $akun->role = 'staff';
            $akun->store_id = $baris->store_id;
            $akun->save();
            $baris->update([
                'user_id' => $akun->id, 'diterima_pada' => now(),
                'token_hash' => null, 'token_kedaluwarsa_at' => null,
                'aktif' => true, 'dicabut_pada' => null,
            ]);
        });

        IzinStafToko::audit($baris->store_id, 'diterima',
            $akun->name . ' (Staf ' . $baris->peranLabel() . ')',
            'Undangan staf ' . $baris->peranLabel() . ' diterima untuk ' . $baris->store->name);
        \App\Models\AktivitasKeamanan::catat($akun, 'Undangan staf diterima', $request);

        Auth::login($akun);
        $request->session()->regenerate();
        return redirect('/konsol')->with('sukses', 'Selamat datang, ' . $akun->name . '. Kamu staf '
            . $baris->peranLabel() . ' di ' . $baris->store->name . '. Menu yang tampil sesuai izin dari pemilik.');
    }
}
