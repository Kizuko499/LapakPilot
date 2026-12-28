<?php

namespace App\Support;

/**
 * Pilihan wilayah checkout. Provinsi memakai daftar resmi 38 provinsi.
 * Kota hanya saran autocomplete, pembeli tetap boleh menulis kota atau
 * kabupaten lain yang belum ada di daftar ringkas ini.
 */
class WilayahIndonesia
{
    public const PROVINSI = [
        'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau',
        'Jambi', 'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu',
        'Lampung', 'Banten', 'DKI Jakarta', 'Jawa Barat', 'Jawa Tengah',
        'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat',
        'Nusa Tenggara Timur', 'Kalimantan Barat', 'Kalimantan Tengah',
        'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara',
        'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat',
        'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku', 'Maluku Utara',
        'Papua', 'Papua Barat', 'Papua Selatan', 'Papua Tengah',
        'Papua Pegunungan', 'Papua Barat Daya',
    ];

    public const KOTA = [
        'Banda Aceh', 'Lhokseumawe', 'Langsa', 'Medan', 'Binjai', 'Deli Serdang',
        'Pematangsiantar', 'Padang', 'Bukittinggi', 'Payakumbuh', 'Pekanbaru',
        'Dumai', 'Batam', 'Tanjungpinang', 'Jambi', 'Palembang', 'Prabumulih',
        'Lubuklinggau', 'Pangkal Pinang', 'Bengkulu', 'Bandar Lampung', 'Metro',
        'Serang', 'Cilegon', 'Tangerang', 'Tangerang Selatan', 'Jakarta Pusat',
        'Jakarta Utara', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur',
        'Bandung', 'Bekasi', 'Bogor', 'Depok', 'Cimahi', 'Cirebon', 'Sukabumi',
        'Tasikmalaya', 'Garut', 'Karawang', 'Purwakarta', 'Subang', 'Indramayu',
        'Semarang', 'Surakarta', 'Salatiga', 'Pekalongan', 'Tegal', 'Magelang',
        'Rembang', 'Pati', 'Kudus', 'Jepara', 'Demak', 'Kendal', 'Batang',
        'Pemalang', 'Brebes', 'Cilacap', 'Banyumas', 'Purwokerto', 'Kebumen',
        'Wonosobo', 'Temanggung', 'Boyolali', 'Klaten', 'Sragen', 'Wonogiri',
        'Yogyakarta', 'Sleman', 'Bantul', 'Kulon Progo', 'Gunungkidul',
        'Surabaya', 'Malang', 'Batu', 'Kediri', 'Blitar', 'Madiun', 'Mojokerto',
        'Pasuruan', 'Probolinggo', 'Sidoarjo', 'Gresik', 'Lamongan', 'Tuban',
        'Bojonegoro', 'Jombang', 'Nganjuk', 'Ngawi', 'Magetan', 'Ponorogo',
        'Pacitan', 'Trenggalek', 'Tulungagung', 'Banyuwangi', 'Jember',
        'Bondowoso', 'Situbondo', 'Lumajang', 'Bangkalan', 'Sampang',
        'Pamekasan', 'Sumenep', 'Denpasar', 'Badung', 'Gianyar', 'Tabanan',
        'Mataram', 'Bima', 'Lombok Barat', 'Lombok Tengah', 'Lombok Timur',
        'Kupang', 'Pontianak', 'Singkawang', 'Sambas', 'Ketapang',
        'Palangka Raya', 'Sampit', 'Pangkalan Bun', 'Banjarmasin',
        'Banjarbaru', 'Martapura', 'Samarinda', 'Balikpapan', 'Bontang',
        'Tenggarong', 'Tarakan', 'Tanjung Selor', 'Manado', 'Bitung',
        'Tomohon', 'Gorontalo', 'Palu', 'Mamuju', 'Makassar', 'Parepare',
        'Palopo', 'Gowa', 'Maros', 'Bone', 'Kendari', 'Baubau', 'Ambon',
        'Ternate', 'Tidore Kepulauan', 'Jayapura', 'Merauke', 'Wamena',
        'Sorong', 'Manokwari', 'Nabire',
    ];
}
