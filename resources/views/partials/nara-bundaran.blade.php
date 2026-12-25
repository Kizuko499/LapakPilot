@php
    // Satu pintu bundaran Nara untuk semua halaman penjual, konsol dan
    // pratinjau toko. Selalu tepat satu bundaran: chat bila boleh, status
    // bila mati atau di luar jam. Status dihitung satu sumber yang sama
    // dengan dashboard dan sidebar.
    $lpStore = $lpStore ?? auth()->user()?->store;
    $ringkasanNaraBundaran = \App\Support\BatasanNara::ringkasan($lpStore);
    $kunciAktif = $kunciAktif ?? ($title ?? 'Konsol');
@endphp
<div data-nara-bundaran-wadah data-nara-status="{{ $ringkasanNaraBundaran['status'] }}" data-nara-jenis="{{ $ringkasanNaraBundaran['jenis_bundaran'] }}">
@if ($ringkasanNaraBundaran['boleh_chat'])
@include('partials.agen-melayang')
@else
@include('partials.nara-status-bundaran')
@endif
</div>
