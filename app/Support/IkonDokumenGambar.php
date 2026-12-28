<?php
namespace App\Support;
class IkonDokumenGambar {
    private const IKON = ['pdf'=>'/images/ikon-dokumen/pdf.webp','xlsx'=>'/images/ikon-dokumen/xlsx.webp','docx'=>'/images/ikon-dokumen/docx.webp','csv'=>'/images/ikon-dokumen/csv.webp','md'=>'/images/ikon-dokumen/md.webp','zip'=>'/images/ikon-dokumen/zip.webp'];
    public static function semua(): array { return self::IKON; }
    public static function uri(?string $formatAtauNama): ?string {
        $nilai = strtolower(trim((string) $formatAtauNama));
        if (str_contains($nilai, '.')) $nilai = pathinfo($nilai, PATHINFO_EXTENSION);
        $kunci = match ($nilai) { 'excel','xls'=>'xlsx', 'word','doc'=>'docx', 'markdown'=>'md', default=>$nilai };
        return self::IKON[$kunci] ?? null;
    }
}
