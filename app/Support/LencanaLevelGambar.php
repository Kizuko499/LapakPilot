<?php
namespace App\Support;
class LencanaLevelGambar {
    public static function semua(): array {
        return [1=>'/images/latar-peringkat-pemula.svg',2=>'/images/latar-peringkat-pembeli-aktif.svg',3=>'/images/latar-peringkat-pembeli-setia.svg',4=>'/images/latar-peringkat-pembeli-andal.svg',5=>'/images/latar-peringkat-master-nego.svg'];
    }
    public static function untuk(int $tingkat): string { return self::semua()[$tingkat] ?? self::semua()[1]; }
}
