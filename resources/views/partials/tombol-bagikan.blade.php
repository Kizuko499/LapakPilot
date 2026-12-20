@php
    $urlBagikan = url('/toko/produk/' . $p->id);
    $judulBagikan = $p->name . ' di ' . ($p->store->name ?? 'LapakPilot');
    $teksBagikan = $p->name . ' Rp' . number_format($p->price, 0, ',', '.') . ($p->negotiable ? ', bisa nego ke agen AI.' : '.');
@endphp
<button type="button" data-bagikan data-url="{{ $urlBagikan }}" data-judul="{{ $judulBagikan }}" data-teks="{{ $teksBagikan }}"
    class="{{ $class ?? 'btn-press inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600' }}"
    aria-label="Bagikan {{ $p->name }}">
    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="12" r="2.5"/><circle cx="17.5" cy="5.5" r="2.5"/><circle cx="17.5" cy="18.5" r="2.5"/><path d="m8.2 10.8 7-4M8.2 13.2l7 4"/></svg>
    <span data-bagikan-label>Bagikan</span>
</button>
@once
<script>
document.addEventListener('click', async function (e) {
    var b = e.target.closest('[data-bagikan]');
    if (!b) return;
    e.preventDefault(); e.stopPropagation();
    var data = { title: b.dataset.judul, text: b.dataset.teks, url: b.dataset.url };
    var label = b.querySelector('[data-bagikan-label]');
    function kabar(teks) {
        if (!label) return;
        var lama = label.textContent; label.textContent = teks;
        setTimeout(function () { label.textContent = lama; }, 2200);
    }
    if (navigator.share) {
        try { await navigator.share(data); kabar('Dibagikan'); return; }
        catch (err) { if (err && err.name === 'AbortError') return; }
    }
    try {
        await navigator.clipboard.writeText(data.url);
        kabar('Tautan tersalin');
    } catch (err) {
        var ta = document.createElement('textarea');
        ta.value = data.url; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); kabar('Tautan tersalin'); }
        catch (e2) { kabar('Salin gagal'); }
        ta.remove();
    }
});
</script>
@endonce
