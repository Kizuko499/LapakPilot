<div class="rounded-2xl border border-slate-200 p-3.5">
    <input type="hidden" name="zona[{{ $i }}][id]" value="{{ $z->id }}">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <label class="block"><span class="text-xs font-medium text-slate-500">Nama zona</span>
            <input name="zona[{{ $i }}][nama]" maxlength="80" value="{{ old('zona.' . $i . '.nama', $z->nama) }}" placeholder="Misalnya Jabodetabek" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
        <label class="block"><span class="text-xs font-medium text-slate-500">Jenis zona</span>
            <select name="zona[{{ $i }}][jenis]" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach (\App\Models\ZonaOngkir::JENIS as $nilai => $labelJenis)
                    <option value="{{ $nilai }}" @selected(old('zona.' . $i . '.jenis', $z->jenis) === $nilai)>{{ $labelJenis }}</option>
                @endforeach
            </select></label>
        <label class="block"><span class="text-xs font-medium text-slate-500">Tarif kg pertama (Rp)</span>
            <input type="number" name="zona[{{ $i }}][tarif_kg_pertama]" min="0" step="500" value="{{ old('zona.' . $i . '.tarif_kg_pertama', $z->tarif_kg_pertama) }}" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
        <label class="block"><span class="text-xs font-medium text-slate-500">Tarif kg berikutnya (Rp)</span>
            <input type="number" name="zona[{{ $i }}][tarif_kg_berikutnya]" min="0" step="500" value="{{ old('zona.' . $i . '.tarif_kg_berikutnya', $z->tarif_kg_berikutnya) }}" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
        <label class="block col-span-2"><span class="text-xs font-medium text-slate-500">Daftar kota khusus, pisahkan koma</span>
            <input name="zona[{{ $i }}][kota_list]" maxlength="1000" value="{{ old('zona.' . $i . '.kota_list', $z->kota_list) }}" placeholder="Hanya untuk jenis daftar kota atau provinsi" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
        <label class="block col-span-2"><span class="text-xs font-medium text-slate-500">Daftar provinsi khusus, pisahkan koma</span>
            <input name="zona[{{ $i }}][provinsi_list]" maxlength="1000" value="{{ old('zona.' . $i . '.provinsi_list', $z->provinsi_list) }}" placeholder="Misalnya Jawa Barat, Banten" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs font-medium">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="zona[{{ $i }}][aktif]" value="1" @checked(old('zona.' . $i . '.aktif', $z->aktif)) class="h-4 w-4 rounded accent-lp-primary">
            Zona aktif
        </label>
        @if ($z->id)
            <label class="flex items-center gap-2 text-slate-500">
                <input type="checkbox" name="zona[{{ $i }}][hapus]" value="1" class="h-4 w-4 rounded accent-lp-primary">
                Hapus zona ini saat disimpan
            </label>
        @endif
    </div>
</div>
