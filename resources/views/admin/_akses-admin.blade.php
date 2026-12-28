<label>Tingkat admin
  <select name="tingkat" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
    <option value="admin" selected>Admin, tab terbatas sesuai preset</option>
    <option value="head">Pengelola Utama, akses penuh dan kelola admin</option>
  </select>
</label>
<label>Preset akses
  <select name="preset" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
    @foreach(\App\Models\User::PRESET_ADMIN as $kunci => $preset)
      <option value="{{ $kunci }}" {{ $kunci === 'moderator' ? 'selected' : '' }}>{{ $preset['label'] }}</option>
    @endforeach
  </select>
</label>
<label>Masa akses sementara, hari. Kosongkan untuk permanen
  <input type="number" name="masa_hari" min="1" max="365" placeholder="Contoh 30">
</label>
