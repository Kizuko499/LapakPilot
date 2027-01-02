{{-- Formulir tindakan moderasi: wajib alasan dan centang konfirmasi. --}}
<details class="aksi-detail">
  <summary>{{ $label }}</summary>
  <form class="form-aksi" method="post" action="{{ $url }}">
    @csrf
    <label class="aksi-penuh">{{ $templateLabel ?? 'Template moderasi' }}
      <select onchange="this.form.alasan.value=this.value" style="width:100%;font:inherit;font-size:13px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:10px 12px">
        <option value="">Pilih alasan atau tulis sendiri</option>
        @foreach(($templatePilihan ?? \App\Models\PengaturanPlatform::templateModerasi()) as $template)
          <option value="{{ $template }}">{{ $template }}</option>
        @endforeach
      </select>
    </label>
    <label class="aksi-penuh">
      Alasan tindakan, tercatat di audit
      <input type="text" name="alasan" required minlength="5" maxlength="300" placeholder="Misalnya laporan terbukti, foto menyesatkan">
    </label>
    <label class="cek">
      <input type="checkbox" name="konfirmasi" value="1" required>
      <span>Saya sudah meninjau dan yakin menjalankan tindakan ini.</span>
    </label>
    <div>
      <button type="submit" class="tombol {{ $bahaya ?? true ? 'bahaya' : 'primer' }}">{{ $label }}</button>
    </div>
  </form>
</details>
