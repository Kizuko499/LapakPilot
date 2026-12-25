@if (! empty($o->shipping_detail))
    <div class="mt-3 rounded-2xl bg-lp-sky/10 px-3.5 py-3 text-xs leading-relaxed text-slate-600">
        <p class="font-semibold text-lp-ink">Rincian ongkir saat checkout</p>
        <p class="mt-1">{{ ucfirst($o->shipping_detail['label'] ?? 'Ongkir tercatat') }}.</p>
        <p class="tnum mt-1">
            Berat pesanan ini {{ number_format($o->shipping_weight_gram ?? ($o->shipping_detail['berat_gram'] ?? 0), 0, ',', '.') }} gram
            @if (($o->shipping_detail['mode'] ?? 'flat') === 'berat')
                · total keranjang toko {{ number_format($o->shipping_detail['berat_gram'] ?? 0, 0, ',', '.') }} gram dihitung {{ $o->shipping_detail['kg_ditagih'] ?? 1 }} kg
                @if (! empty($o->shipping_detail['tarif_kg_pertama']))
                    · kg pertama Rp{{ number_format($o->shipping_detail['tarif_kg_pertama'], 0, ',', '.') }}, kg berikutnya Rp{{ number_format($o->shipping_detail['tarif_kg_berikutnya'] ?? 0, 0, ',', '.') }}
                @endif
            @endif
            @if (! empty($o->shipping_detail['kurir']))
                · kurir {{ $o->shipping_detail['kurir'] }}{{ ($o->shipping_detail['biaya_kurir'] ?? 0) > 0 ? ' tambahan Rp' . number_format($o->shipping_detail['biaya_kurir'], 0, ',', '.') : '' }}
            @endif
            @if (! empty($o->shipping_detail['digabung_pesanan_pertama_toko']))
                · ongkir toko digabung di pesanan pertama, pesanan ini Rp0
            @endif
        </p>
    </div>
@endif
