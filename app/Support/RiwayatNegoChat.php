<?php

namespace App\Support;

use App\Models\Conversation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/**
 * Query riwayat nego dan chat untuk detail pesanan penjual.
 *
 * Selalu dibatasi satu conversation milik pesanan yang sudah lolos cek toko.
 * Hanya kolom tampilan yang diambil dan hasilnya dipaginasi server, jadi chat
 * panjang tidak lagi dimuat seluruhnya ke memori lalu dipotong di Blade.
 */
class RiwayatNegoChat
{
    public const PER_HALAMAN = 20;

    public const STATUS = [
        'semua' => 'Semua status',
        'tawaran' => 'Tawaran pembeli',
        'agen' => 'Balasan Nara',
        'menunggu' => 'Menunggu keputusan',
        'deal' => 'Deal',
        'penjual' => 'Penjual ambil alih',
        'sistem' => 'Sistem',
    ];

    public const URUT = [
        'terbaru' => 'Terbaru dulu',
        'terlama' => 'Terlama dulu',
    ];

    /** Saringan aman dari query string, nilai asing jatuh ke bawaan. */
    public static function saring(Request $request): array
    {
        $status = (string) $request->query('status_nego', 'semua');
        $urut = (string) $request->query('urut_nego', 'terbaru');

        return [
            'q' => mb_substr(trim((string) $request->query('q_nego', '')), 0, 80),
            'status' => array_key_exists($status, self::STATUS) ? $status : 'semua',
            'urut' => array_key_exists($urut, self::URUT) ? $urut : 'terbaru',
            'halaman' => max(1, min(10000, (int) $request->query('halaman_nego', 1))),
        ];
    }

    public static function paginasi(?Conversation $conversation, array $saring): ?LengthAwarePaginator
    {
        if (! $conversation) {
            return null;
        }

        $query = $conversation->messages()
            ->select(['id', 'conversation_id', 'sender', 'body', 'created_at']);

        self::terapkanStatus($query, $conversation, $saring['status']);

        if ($saring['q'] !== '') {
            $q = $saring['q'];
            $pengirim = self::pengirimDariKata($q);
            $query->where(function ($w) use ($q, $pengirim) {
                $w->where('body', 'like', '%' . $q . '%');
                if ($pengirim) {
                    $w->orWhereIn('sender', $pengirim);
                }
            });
        }

        $query->orderBy('id', $saring['urut'] === 'terlama' ? 'asc' : 'desc');

        return $query->paginate(self::PER_HALAMAN, ['*'], 'halaman_nego', $saring['halaman']);
    }

    private static function terapkanStatus($query, Conversation $conversation, string $status): void
    {
        match ($status) {
            // Tawaran adalah pesan pembeli, isi chat tidak diubah atau ditafsir ulang.
            'tawaran' => $query->where('sender', 'buyer'),
            'agen' => $query->where('sender', 'agent'),
            'penjual' => $query->where('sender', 'owner'),
            'sistem' => $query->where('sender', 'system'),
            'deal' => $query->whereIn('sender', ['agent', 'owner', 'system'])
                ->where(function ($w) {
                    $w->where('body', 'like', '%deal%')
                        ->orWhere('body', 'like', '%sepakat%')
                        ->orWhere('body', 'like', '%disetujui%');
                }),
            // Status menunggu adalah keadaan conversation, bukan label karangan per pesan.
            'menunggu' => $conversation->status === 'waiting_human'
                ? $query
                : $query->whereRaw('1 = 0'),
            default => $query,
        };
    }

    /** Kata pengirim yang wajar diketik penjual di kotak cari. */
    private static function pengirimDariKata(string $q): array
    {
        $q = mb_strtolower($q);
        $hasil = [];
        if (str_contains($q, 'pembeli')) $hasil[] = 'buyer';
        if (str_contains($q, 'agen') || str_contains($q, 'nara')) $hasil[] = 'agent';
        if (str_contains($q, 'penjual')) $hasil[] = 'owner';
        if (str_contains($q, 'sistem')) $hasil[] = 'system';

        return $hasil;
    }
}
