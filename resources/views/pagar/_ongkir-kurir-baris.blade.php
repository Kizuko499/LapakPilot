<div class="grid grid-cols-2 gap-3">
    <label class="block"><span class="text-xs font-medium text-slate-500">Nama kurir</span>
        <input name="kurir[{{ $i }}][nama]" maxlength="60" value="{{ old('kurir.' . $i . '.nama', $k['nama']) }}" placeholder="Misalnya Reguler atau Ekspres" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
    <label class="block"><span class="text-xs font-medium text-slate-500">Biaya dasar tambahan (Rp)</span>
        <input type="number" name="kurir[{{ $i }}][biaya_dasar]" min="0" step="500" value="{{ old('kurir.' . $i . '.biaya_dasar', $k['biaya_dasar']) }}" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></label>
</div>
