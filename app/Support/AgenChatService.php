<?php
namespace App\Support;

use App\Models\AgenChat;
use App\Models\Store;
use Illuminate\Support\Facades\Schema;

/** Daftar chat agen penjual persisten, dipakai panel kanan dan tab Chat Agen. */
class AgenChatService {
    public static function tersedia(): bool {
        try { return Schema::hasTable('agen_chats') && Schema::hasTable('agen_chat_pesan'); }
        catch (\Throwable) { return false; }
    }

    public static function daftar(Store $store): array {
        if (! self::tersedia()) return [];
        self::imporSesiLama($store);
        return AgenChat::where('store_id', $store->id)
            ->withCount('pesan')
            ->orderByDesc('pin')->orderByDesc('updated_at')->limit(50)->get()
            ->map(fn ($c) => self::ringkas($c))->all();
    }

    public static function ringkas(AgenChat $chat): array {
        return [
            'id' => $chat->id,
            'judul' => $chat->judul,
            'konteks' => $chat->konteks,
            'catatan_id' => $chat->catatan_id,
            'pin' => (bool) $chat->pin,
            'arsip' => (bool) $chat->arsip,
            'jumlah_pesan' => $chat->pesan_count ?? $chat->pesan()->count(),
            'diperbarui' => optional($chat->updated_at)->translatedFormat('d M Y H:i'),
        ];
    }

    public static function milik(Store $store, $id): ?AgenChat {
        if (! $id || ! self::tersedia()) return null;
        return AgenChat::where('store_id', $store->id)->find((int) $id);
    }

    public static function aktif(Store $store, ?string $kunciSesi = 'agen_chat_aktif'): ?AgenChat {
        $chat = self::milik($store, session($kunciSesi));
        if ($chat) return $chat;
        if (! self::tersedia()) return null;
        self::imporSesiLama($store);
        $chat = AgenChat::where('store_id', $store->id)->where('arsip', false)
            ->orderByDesc('pin')->orderByDesc('updated_at')->first();
        if ($chat) session([$kunciSesi => $chat->id]);
        return $chat;
    }

    public static function baru(Store $store, ?string $konteks = null, ?int $catatanId = null): ?AgenChat {
        if (! self::tersedia()) return null;
        // Klik + berulang pada obrolan kosong memakai obrolan yang sama.
        // Tanpa ini daftar Chats dipenuhi "Obrolan baru" kosong dan obrolan lama
        // terdorong ke bawah sampai terlihat hilang.
        $aktif = self::aktif($store);
        if ($aktif && ! $aktif->arsip && $aktif->pesan()->count() === 0) {
            $aktif->update(['konteks' => $konteks, 'catatan_id' => $catatanId]);
            return $aktif->fresh();
        }
        $chat = AgenChat::create([
            'store_id' => $store->id, 'user_id' => auth()->id(),
            'judul' => 'Obrolan baru', 'konteks' => $konteks, 'catatan_id' => $catatanId,
        ]);
        session(['agen_chat_aktif' => $chat->id]);
        return $chat;
    }

    public static function pastikan(Store $store, $id, ?string $konteks = null, ?int $catatanId = null): ?AgenChat {
        $chat = self::milik($store, $id) ?: self::aktif($store);
        if (! $chat) $chat = self::baru($store, $konteks, $catatanId);
        if ($chat) {
            session(['agen_chat_aktif' => $chat->id]);
            $ubah = [];
            if ($konteks) $ubah['konteks'] = $konteks;
            if ($catatanId !== null) $ubah['catatan_id'] = $catatanId;
            if ($ubah) $chat->update($ubah);
        }
        return $chat;
    }

    public static function catat(?AgenChat $chat, string $peran, string $teks, array $extra = []): ?int {
        if (! $chat) return null;
        $pesan = $chat->pesan()->create([
            'peran' => $peran,
            'teks' => $teks,
            'konteks' => $extra['konteks'] ?? $chat->konteks,
            'mesin' => $extra['mesin'] ?? null,
            'agen_berkas_id' => $extra['berkas']['id'] ?? null,
            'catatan_id' => $extra['catatan_id'] ?? $chat->catatan_id,
            'meta' => $extra['meta'] ?? null,
            'balas_id' => $extra['balas_id'] ?? null,
        ]);
        $ubah = ['updated_at' => now()];
        if ($peran === 'kamu' && in_array($chat->judul, ['Obrolan baru', 'Obrolan sebelumnya'], true)) {
            $ubah['judul'] = mb_substr(trim(preg_replace('/\s+/', ' ', $teks)), 0, 60) ?: 'Obrolan baru';
        }
        $chat->forceFill($ubah)->save();
        return $pesan->id;
    }

    public static function pesanArray(?AgenChat $chat): array {
        if (! $chat) return [];
        // Ambil 200 pesan terakhir, bukan 200 pertama, lalu kembalikan urutan kronologis.
        return $chat->pesan()->with('berkas')->reorder('id', 'desc')->limit(200)->get()->reverse()->values()->map(function ($p) {
            return [
                'id' => $p->id,
                'dari' => $p->peran === 'kamu' || $p->peran === 'pemilik' ? 'kamu' : 'agen',
                'peran' => $p->peran,
                'teks' => $p->teks,
                'konteks' => $p->konteks,
                'mesin' => $p->mesin,
                'catatan_id' => $p->catatan_id,
                'meta' => NaraDiagram::bersihkanMeta($p->meta),
                'balas_id' => $p->balas_id,
                'reaksi' => $p->reaksi ?? [],
                'berkas' => $p->berkas && ! $p->berkas->kedaluwarsa()
                    ? BerkasAgen::kartu($p->berkas) : null,
            ];
        })->all();
    }

    public static function memori(?AgenChat $chat): array {
        return collect(self::pesanArray($chat))->slice(-12)
            ->map(fn ($p) => ['dari' => $p['dari'], 'teks' => $p['teks']])->values()->all();
    }

    /** Impor satu kali riwayat sesi panel lama agar tidak hilang. */
    public static function imporSesiLama(Store $store): void {
        if (! self::tersedia() || session('agen_chat_impor_sesi')) return;
        session(['agen_chat_impor_sesi' => true]);
        $sumber = [
            ['agen_panel_riwayat', 'Panel agen'],
            ['chat_agen_riwayat', 'Nara'],
        ];
        foreach ($sumber as [$kunci, $konteks]) {
            $riwayat = session($kunci, []);
            if (! is_array($riwayat) || $riwayat === []) continue;
            $pertama = collect($riwayat)->first(fn ($p) => in_array($p['dari'] ?? $p['peran'] ?? '', ['kamu','pemilik'], true));
            $chat = AgenChat::create([
                'store_id' => $store->id, 'user_id' => auth()->id(),
                'judul' => mb_substr((string) ($pertama['teks'] ?? 'Obrolan sebelumnya'), 0, 60),
                'konteks' => $konteks,
            ]);
            foreach (array_slice($riwayat, -100) as $p) {
                $peran = $p['dari'] ?? $p['peran'] ?? 'agen';
                self::catat($chat, in_array($peran, ['kamu','pemilik'], true) ? 'kamu' : 'agen',
                    (string) ($p['teks'] ?? ''), [
                        'konteks' => $p['konteks'] ?? $konteks,
                        'mesin' => $p['mesin'] ?? null,
                        'berkas' => $p['berkas'] ?? null,
                        'catatan_id' => $p['catatan_id'] ?? null,
                    ]);
            }
            session(['agen_chat_aktif' => $chat->id]);
        }
    }
}
