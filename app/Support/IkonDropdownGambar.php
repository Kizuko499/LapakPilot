<?php
namespace App\Support;
class IkonDropdownGambar {
    private const IKON = ['bawah'=>'/images/ikon-dropdown/bawah.webp','atas'=>'/images/ikon-dropdown/atas.webp','kanan'=>'/images/ikon-dropdown/kanan.webp','kiri'=>'/images/ikon-dropdown/kiri.webp','scroll'=>'/images/ikon-dropdown/scroll.webp','geser'=>'/images/ikon-dropdown/geser.webp'];
    public static function get(string $nama): string { return self::IKON[$nama] ?? self::IKON['bawah']; }
    public static function semua(): array { return self::IKON; }
}
