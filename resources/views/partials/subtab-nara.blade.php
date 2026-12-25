{{-- Bar tab Pengaturan Nara: satu tab satu fungsi. Batasan, persetujuan, dan pagar harga
     digabung di tab Pengaturan Nara. Chat dan statistik bukan tab, keduanya dibuka
     dari bundaran Nara dan chip aksi, jadi tidak dobel di bar ini. --}}
@php
    $segmenSub = request()->segment(1);
    $tabSub = [
        ['kunci' => 'lanjutan', 'label' => 'Pengaturan Nara', 'href' => '/pengaturan-nara?tab=lanjutan'],
        ['kunci' => 'margin', 'label' => 'Audit Margin', 'href' => '/pengaturan-nara?tab=margin'],
        ['kunci' => 'pemasok', 'label' => 'Pemasok', 'href' => '/pengaturan-nara?tab=pemasok'],
    ];
    $aktifSub = match ($segmenSub) {
        'pengaturan-nara' => in_array(request()->query('tab'), ['margin','pemasok'], true) ? request()->query('tab') : 'lanjutan',
        'margin' => 'margin',
        'pemasok' => 'pemasok',
        default => 'lanjutan',
    };
@endphp
<nav class="lp-segmented lp-subtab lp-subtab-nara mb-4" data-segmented data-subtab-nara data-aktif-kunci="{{ $aktifSub }}" aria-label="Subtab Pengaturan Nara">
    @foreach ($tabSub as $tab)
        <a href="{{ $tab['href'] }}"
           data-kunci="{{ $tab['kunci'] }}" class="lp-subtab-item {{ $aktifSub === $tab['kunci'] ? 'aktif-seg' : '' }}"
           @if ($aktifSub === $tab['kunci']) aria-current="page" @endif>{{ $tab['label'] }}</a>
    @endforeach
</nav>
