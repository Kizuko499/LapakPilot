<?php
namespace App\Support;
class AvatarAnonimGambar {
    public static function semua(): array {
        return collect(['anonim-netral','anonim-kacamata','anonim-hijab','anonim-topi','anonim-robot','anonim-kucing','anonim-hantu','anonim-keranjang'])
            ->mapWithKeys(fn ($n) => [$n => "/images/avatar/{$n}.svg"])->all();
    }
}
