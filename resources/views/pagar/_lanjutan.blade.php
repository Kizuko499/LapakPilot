@include('pagar._persetujuan-agen')
@include('partials.batasan-nara-profil', ['konteksNara' => 'terpadu', 'user' => auth()->user(), 'pref' => [], 'batasanNara' => $batasanNara, 'auditNara' => $auditNara])
