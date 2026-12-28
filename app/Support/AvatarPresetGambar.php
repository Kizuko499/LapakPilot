<?php
namespace App\Support;
/** Avatar preset sebagai berkas statis agar browser bisa cache, bukan data URI di setiap HTML. */
class AvatarPresetGambar {
    public static function semua(): array {
        return collect(['hijab-biru','pemuda-biru','perempuan-cokelat','kacamata','hijab-krem','bapak-polo','hoodie-biru','topi-biru'])
            ->mapWithKeys(fn ($n) => [$n => "/images/avatar/{$n}.jpg"])->all();
    }
}
