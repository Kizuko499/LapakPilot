<script>
(function () {
    'use strict';
    var diam = window.matchMedia('(prefers-reduced-motion: reduce)');
    function gerak() { return !diam.matches; }

    /* 2. Stagger fade slide kanan: tandai urutan anak, CSS yang menganimasikan. */
    function tandaiStagger(wadah) {
        if (!wadah) return;
        Array.prototype.forEach.call(wadah.children, function (anak, i) {
            anak.style.setProperty('--i', Math.min(i, 10));
        });
    }
    document.querySelectorAll('[data-stagger]').forEach(tandaiStagger);
    document.querySelectorAll('.konsol-submenu').forEach(tandaiStagger);
    document.querySelectorAll('.lp-bento').forEach(tandaiStagger);

    /* Panel Sambungan yang baru dibuka masuk bergeser dari kanan. */
    document.querySelectorAll('.lp-sambungan-panel').forEach(function (panel) {
        new MutationObserver(function () {
            if (!panel.hidden && gerak()) {
                panel.classList.remove('lp-masuk');
                void panel.offsetWidth;
                panel.classList.add('lp-masuk');
                tandaiStagger(panel);
            }
        }).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
    });

    /* Hasil agen baru di panel/chat masuk bergeser, sekali per simpul. */
    ['isi-panel-agen', 'isi-chat-agen'].forEach(function (id) {
        var wadah = document.getElementById(id);
        if (!wadah) return;
        new MutationObserver(function (mutasi) {
            mutasi.forEach(function (m) {
                m.addedNodes.forEach(function (simpul) {
                    if (simpul.nodeType === 1 && gerak() && !simpul.dataset.lpMasuk) {
                        simpul.dataset.lpMasuk = '1';
                        simpul.classList.add('lp-hasil-agen-masuk');
                    }
                });
            });
        }).observe(wadah, { childList: true });
    });

    /* 4. Count-up sekali saat terlihat, bar mengisi. Teks akhir dari server
       disimpan dan dikembalikan persis, jadi angka tidak pernah dikarang. */
    function formatNilai(nilai, format, desimal) {
        var teks = nilai.toLocaleString('id-ID', { minimumFractionDigits: desimal, maximumFractionDigits: desimal });
        if (format === 'rp') return 'Rp' + teks;
        if (format === 'persen') return teks + '%';
        return teks;
    }
    function jalankanMetrik(el) {
        if (el.dataset.lpJalan) return;
        el.dataset.lpJalan = '1';
        var bar = el.closest('[data-metrik]') ? el.closest('[data-metrik]').querySelector('.lp-bar-isi') : null;
        if (bar) requestAnimationFrame(function () { bar.classList.add('siap'); });
        var target = parseFloat(el.dataset.countUp);
        var akhir = el.dataset.teksAkhir || el.textContent;
        if (!gerak() || !isFinite(target) || target === 0) { el.textContent = akhir; return; }
        var format = el.dataset.format || 'angka';
        var desimal = parseInt(el.dataset.desimal || '0', 10);
        var mulai = null;
        function langkah(waktu) {
            if (!mulai) mulai = waktu;
            var t = Math.min(1, (waktu - mulai) / 900);
            var eased = 1 - Math.pow(1 - t, 3);
            el.textContent = t < 1 ? formatNilai(target * eased, format, desimal) : akhir;
            if (t < 1) requestAnimationFrame(langkah);
        }
        requestAnimationFrame(langkah);
    }
    var metrik = document.querySelectorAll('[data-count-up]');
    if ('IntersectionObserver' in window && gerak()) {
        var pengamat = new IntersectionObserver(function (entri) {
            entri.forEach(function (e) {
                if (e.isIntersecting) { jalankanMetrik(e.target); pengamat.unobserve(e.target); }
            });
        }, { threshold: 0.35 });
        metrik.forEach(function (el) { pengamat.observe(el); });
    } else {
        metrik.forEach(jalankanMetrik);
    }
    document.querySelectorAll('.lp-bar-isi').forEach(function (bar) {
        if (!bar.closest('[data-metrik]')) requestAnimationFrame(function () { bar.classList.add('siap'); });
    });

    /* 5. Segmented tabs: pill biru bergeser mengikuti hover, fokus, klik.
       Tab hash menganimasikan isi tujuan; tab halaman crossfade isi konsol.
       Nav segrup (mis. tab atas dan bar bawah Optimasi) selalu sinkron. */
    var pengendaliSegmented = [];
    document.querySelectorAll('[data-segmented]').forEach(function (nav) {
        var tautan = Array.prototype.slice.call(nav.querySelectorAll(':scope > a, :scope > button'));
        if (!tautan.length) return;
        function href(el) { return el.getAttribute('href') || ''; }
        var dariHash = window.location.hash
            ? tautan.filter(function (el) { return href(el) === window.location.hash; })[0]
            : null;
        var aktif = dariHash || nav.querySelector('[aria-current="page"], [aria-current="true"], .aktif-seg, .aktif') || tautan[0];
        /* Kunci aktif dari server per route menang atas hash/hover, supaya
           pill tidak nyangkut di tab pertama sesudah pindah halaman. */
        if (nav.dataset.aktifKunci) {
            var cocokKunci = tautan.filter(function (el) { return el.dataset.kunci === nav.dataset.aktifKunci; })[0];
            if (cocokKunci) aktif = cocokKunci;
        }
        var thumb = document.createElement('span');
        thumb.className = 'lp-thumb';
        thumb.setAttribute('aria-hidden', 'true');
        nav.prepend(thumb);
        function letakkan(el, animasi) {
            if (!el) return;
            if (!animasi || !gerak()) thumb.style.transition = 'none';
            thumb.style.width = el.offsetWidth + 'px';
            thumb.style.transform = 'translateX(' + el.offsetLeft + 'px)';
            if (!animasi || !gerak()) requestAnimationFrame(function () { thumb.style.transition = ''; });
        }
        nav.classList.add('lp-thumb-siap');
        var pilihanTetap = aktif;
        /* Hover/fokus hanya pratinjau: pill boleh singgah, tetapi aktif-seg
           tetap di tab aktif supaya teksnya tidak putih tanpa pill saat
           bar digeser (roda, swipe, kursor diam) dan mouseleave tak terpicu. */
        var pratinjauEl = null;
        var pratinjauSumber = '';
        var geserSampai = 0;
        function sorot(el, animasi, sumber) {
            pratinjauEl = (el && el !== pilihanTetap) ? el : null;
            pratinjauSumber = pratinjauEl ? (sumber || 'mouse') : '';
            tautan.forEach(function (t) {
                t.classList.toggle('aktif-seg', t === pilihanTetap);
                t.classList.toggle('pratinjau-seg', t === pratinjauEl);
            });
            nav.classList.toggle('lp-pratinjau', !!pratinjauEl);
            letakkan(pratinjauEl || pilihanTetap, animasi !== false);
        }
        function pulang(animasi) { sorot(pilihanTetap, animasi); }
        function batalPratinjauGeser() {
            /* Bar sedang digeser: tab yang lewat di bawah kursor diam tidak
               boleh mencuri pill. Tahan pratinjau mouse sesaat sesudahnya. */
            geserSampai = Date.now() + 400;
            if (pratinjauEl && pratinjauSumber === 'mouse') pulang(true);
        }
        function tandaiTetap(el, animasi) {
            pilihanTetap = el;
            tautan.forEach(function (t) {
                if (href(t).charAt(0) === '#') {
                    if (t === el) t.setAttribute('aria-current', 'true');
                    else t.removeAttribute('aria-current');
                }
            });
            sorot(el, animasi);
        }
        var kendali = {
            nav: nav,
            grup: nav.dataset.segmentedGrup || '',
            pilihHref: function (tujuan, animasi) {
                var cocok = tautan.filter(function (el) { return href(el) === tujuan; })[0];
                if (cocok) tandaiTetap(cocok, animasi);
            }
        };
        pengendaliSegmented.push(kendali);
        function sinkronGrup(el) {
            if (!kendali.grup) return;
            pengendaliSegmented.forEach(function (lain) {
                if (lain !== kendali && lain.grup === kendali.grup) lain.pilihHref(href(el), true);
            });
        }
        tandaiTetap(aktif, false);
        /* Subtab Nara: pill meluncur dari tab sebelumnya sesudah halaman baru
           termuat, jadi perpindahan antarhalaman tetap terasa satu gerakan. */
        if (nav.hasAttribute('data-subtab-nara')) {
            var dariIndeks = null;
            try { dariIndeks = sessionStorage.getItem('lp-subtab-dari'); sessionStorage.removeItem('lp-subtab-dari'); } catch (err) {}
            var asal = dariIndeks !== null ? tautan[parseInt(dariIndeks, 10)] : null;
            if (asal && asal !== aktif && gerak()) {
                letakkan(asal, false);
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () { letakkan(aktif, true); });
                });
                /* Jaminan posisi akhir pill persis di tab aktif route ini. */
                window.setTimeout(function () { if (pilihanTetap === aktif) letakkan(aktif, false); }, 380);
            }
            /* Geser bar-nya sendiri, bukan halaman, supaya tab aktif utuh terlihat. */
            nav.scrollTo({ left: Math.max(0, aktif.offsetLeft - 12), behavior: gerak() ? 'smooth' : 'auto' });
            nav.classList.toggle('bisa-geser', nav.scrollWidth > nav.clientWidth + 4);
            nav.addEventListener('scroll', function () {
                nav.classList.toggle('geser-habis', nav.scrollLeft + nav.clientWidth >= nav.scrollWidth - 4);
            }, { passive: true });
        }
        nav.addEventListener('mouseleave', function () { pulang(true); });
        nav.addEventListener('focusout', function (e) {
            if (!nav.contains(e.relatedTarget)) pulang(true);
        });
        /* Geser bar (roda, swipe sentuh, scrollbar) membatalkan pratinjau
           mouse; pill pulang ke tab aktif, tidak nyangkut di tab lain. */
        nav.addEventListener('scroll', batalPratinjauGeser, { passive: true });
        nav.addEventListener('wheel', batalPratinjauGeser, { passive: true });
        nav.addEventListener('pointercancel', function () { pulang(true); });
        window.addEventListener('blur', function () { pulang(false); });
        window.addEventListener('resize', function () { letakkan(pratinjauEl || pilihanTetap, false); });
        if ('ResizeObserver' in window) {
            new ResizeObserver(function () { letakkan(pratinjauEl || pilihanTetap, false); }).observe(nav);
        }
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () { letakkan(pratinjauEl || pilihanTetap, false); });
        }
        tautan.forEach(function (el, i) {
            el.addEventListener('mouseenter', function () {
                if (Date.now() < geserSampai) return;
                sorot(el, true, 'mouse');
            });
            el.addEventListener('focus', function () { sorot(el, true, 'fokus'); });
            el.addEventListener('pointerdown', function (e) {
                /* Sentuh yang berlanjut jadi swipe tidak boleh memindah pill;
                   ketukan sentuh ditangani klik. */
                if (e.pointerType === 'touch') return;
                sorot(el, true, 'mouse');
            });
            el.addEventListener('click', function (e) {
                tandaiTetap(el, true);
                sinkronGrup(el);
                if (el.hasAttribute('download') || href(el).indexOf('ekspor.') >= 0) return;
                if (el.tagName !== 'A' || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                if (href(el).charAt(0) === '#') {
                    var tujuan = document.getElementById(href(el).slice(1));
                    if (!tujuan) return;
                    e.preventDefault();
                    try { history.pushState(null, '', href(el)); } catch (err) {}
                    tujuan.scrollIntoView({ behavior: gerak() ? 'smooth' : 'auto', block: 'start' });
                    if (gerak()) {
                        tujuan.classList.remove('lp-tab-isi-masuk');
                        void tujuan.offsetWidth;
                        tujuan.classList.add('lp-tab-isi-masuk');
                        window.setTimeout(function () { tujuan.classList.remove('lp-tab-isi-masuk'); }, 380);
                    }
                    return;
                }
                var isi = document.querySelector('.konsol-isi');
                if (gerak() && isi && href(el).charAt(0) === '/') {
                    e.preventDefault();
                    try {
                        sessionStorage.setItem('lp-crossfade', '1');
                        if (nav.hasAttribute('data-subtab-nara')) {
                            sessionStorage.setItem('lp-subtab-dari', String(tautan.indexOf(pilihanTetap === el ? aktif : pilihanTetap)));
                        }
                    } catch (err) {}
                    isi.classList.add('lp-crossfade-keluar');
                    /* Subtab Nara ditahan sebentar supaya pill sempat sampai. */
                    window.setTimeout(function () { window.location.href = el.href; }, nav.hasAttribute('data-subtab-nara') ? 300 : 160);
                }
            });
            el.addEventListener('keydown', function (e) {
                var tujuan = null;
                if (e.key === 'ArrowRight') tujuan = tautan[(i + 1) % tautan.length];
                if (e.key === 'ArrowLeft') tujuan = tautan[(i - 1 + tautan.length) % tautan.length];
                if (e.key === 'Home') tujuan = tautan[0];
                if (e.key === 'End') tujuan = tautan[tautan.length - 1];
                if (tujuan) { e.preventDefault(); tujuan.focus(); }
            });
        });
    });
    window.addEventListener('hashchange', function () {
        pengendaliSegmented.forEach(function (kendali) { kendali.pilihHref(window.location.hash, true); });
    });
    var isiKonsol = document.querySelector('.konsol-isi');
    if (isiKonsol && gerak() && sessionStorage.getItem('lp-crossfade')) {
        sessionStorage.removeItem('lp-crossfade');
        isiKonsol.classList.add('lp-crossfade-masuk');
    }

    /* 6. Accordion generik: satu terbuka per grup, aria-expanded, keyboard. */
    document.querySelectorAll('[data-accordion-grup]').forEach(function (grup) {
        var item = Array.prototype.slice.call(grup.querySelectorAll('details[data-accordion]'));
        item.forEach(function (det, i) {
            var ringkas = det.querySelector(':scope > summary');
            if (!ringkas) return;
            ringkas.setAttribute('aria-expanded', det.open ? 'true' : 'false');
            det.addEventListener('toggle', function () {
                ringkas.setAttribute('aria-expanded', det.open ? 'true' : 'false');
                if (det.open) item.forEach(function (lain) { if (lain !== det) lain.open = false; });
            });
            ringkas.addEventListener('keydown', function (e) {
                var tujuan = null;
                if (e.key === 'ArrowDown') tujuan = item[(i + 1) % item.length];
                if (e.key === 'ArrowUp') tujuan = item[(i - 1 + item.length) % item.length];
                if (e.key === 'Home') tujuan = item[0];
                if (e.key === 'End') tujuan = item[item.length - 1];
                if (tujuan) { e.preventDefault(); tujuan.querySelector(':scope > summary').focus(); }
            });
        });
    });

    /* 3. Pemilih tanggal roda hari bulan tahun.
       Input asli tetap ada sebagai fallback ketik, nilai dikirim apa adanya. */
    var enTanggal = document.documentElement.lang === 'en';
    var namaBulan = enTanggal ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] : ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    function dua(n) { return String(n).padStart(2, '0'); }
    function uraiNilai(input) {
        var m = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/.exec(input.value || '');
        if (!m) return null;
        return { tahun: +m[1], bulan: +m[2], hari: +m[3], jam: m[4] || '09', menit: m[5] || '00' };
    }
    function labelTanggal(v) {
        if (!v) return enTanggal ? 'Choose date' : 'Pilih tanggal';
        return v.hari + ' ' + namaBulan[v.bulan - 1] + ' ' + v.tahun;
    }
    document.querySelectorAll('.konsol-isi input[type="date"], .konsol-isi input[type="datetime-local"]').forEach(function (input) {
        if (input.dataset.lpRoda) return;
        input.dataset.lpRoda = '1';
        var labelEl = input.closest('label');
        var status = input.dataset.statusTanggal || (labelEl ? labelEl.childNodes[0].textContent.trim().replace(/\s+/g, ' ') : 'Tanggal');
        if (!status || status.length > 28) status = 'Tanggal';
        var bungkus = document.createElement('span');
        bungkus.className = 'lp-tanggal-bungkus';
        input.parentNode.insertBefore(bungkus, input);
        var pill = document.createElement('button');
        pill.type = 'button';
        pill.className = 'lp-tanggal-pill';
        pill.setAttribute('aria-haspopup', 'dialog');
        pill.innerHTML = '<span class="lp-tanggal-status"></span><span class="lp-tanggal-nilai"></span>';
        pill.querySelector('.lp-tanggal-status').textContent = status;
        var fallback = document.createElement('button');
        fallback.type = 'button';
        fallback.className = 'lp-tanggal-fallback-tombol';
        fallback.textContent = enTanggal ? 'Type date' : 'Ketik tanggal';
        fallback.setAttribute('aria-expanded', 'false');
        bungkus.appendChild(pill);
        bungkus.appendChild(fallback);
        var ketik = document.createElement('input');
        ketik.type = 'text';
        ketik.className = 'lp-tanggal-ketik';
        ketik.placeholder = 'dd/mm/yyyy';
        ketik.inputMode = 'numeric';
        ketik.autocomplete = 'off';
        ketik.hidden = true;
        ketik.setAttribute('aria-label', status + (enTanggal ? ', type date dd/mm/yyyy' : ', ketik tanggal dd/mm/yyyy'));
        bungkus.appendChild(ketik);
        input.classList.add('lp-tanggal-asli');
        input.hidden = true;
        bungkus.appendChild(input);
        function segarPill() {
            var v = uraiNilai(input);
            pill.querySelector('.lp-tanggal-nilai').textContent = labelTanggal(v) + (v && input.type === 'datetime-local' ? ' · ' + v.jam + '.' + v.menit : '');
            pill.setAttribute('aria-label', status + ': ' + pill.querySelector('.lp-tanggal-nilai').textContent + (enTanggal ? '. Open date wheel picker' : '. Buka pemilih tanggal roda'));
        }
        segarPill();
        input.addEventListener('change', segarPill);
        fallback.addEventListener('click', function () {
            ketik.hidden = !ketik.hidden;
            fallback.setAttribute('aria-expanded', ketik.hidden ? 'false' : 'true');
            fallback.textContent = ketik.hidden ? (enTanggal ? 'Type date' : 'Ketik tanggal') : (enTanggal ? 'Hide input' : 'Sembunyikan input');
            if (!ketik.hidden) {
                var v = uraiNilai(input);
                ketik.value = v ? dua(v.hari) + '/' + dua(v.bulan) + '/' + v.tahun : '';
                ketik.focus(); ketik.select();
            }
        });
        function terapkanKetik() {
            var m = /^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/.exec(ketik.value.trim());
            if (!m) { ketik.setAttribute('aria-invalid', 'true'); return; }
            var hari = +m[1], bulan = +m[2], tahun = +m[3];
            var cek = new Date(tahun, bulan - 1, hari);
            if (cek.getFullYear() !== tahun || cek.getMonth() !== bulan - 1 || cek.getDate() !== hari) {
                ketik.setAttribute('aria-invalid', 'true'); return;
            }
            ketik.removeAttribute('aria-invalid');
            var jamLama = uraiNilai(input);
            input.value = tahun + '-' + dua(bulan) + '-' + dua(hari)
                + (input.type === 'datetime-local' ? 'T' + (jamLama ? jamLama.jam + ':' + jamLama.menit : '09:00') : '');
            input.dispatchEvent(new Event('change', { bubbles: true }));
            segarPill();
        }
        ketik.addEventListener('change', terapkanKetik);
        ketik.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); terapkanKetik(); }
            if (e.key === 'Escape') { ketik.hidden = true; fallback.focus(); }
        });
        pill.addEventListener('click', function () { bukaRoda(input, status, segarPill, pill); });
    });

    function bukaRoda(input, status, segarPill, pill) {
        var sekarang = new Date();
        var awal = uraiNilai(input) || { tahun: sekarang.getFullYear(), bulan: sekarang.getMonth() + 1, hari: sekarang.getDate(), jam: '09', menit: '00' };
        var pilih = { tahun: awal.tahun, bulan: awal.bulan, hari: awal.hari };
        var tahunMin = input.min ? +input.min.slice(0, 4) : sekarang.getFullYear() - 5;
        var tahunMaks = input.max ? +input.max.slice(0, 4) : sekarang.getFullYear() + 5;
        if (pilih.tahun < tahunMin) pilih.tahun = tahunMin;
        if (pilih.tahun > tahunMaks) pilih.tahun = tahunMaks;

        var latar = document.createElement('div');
        latar.className = 'lp-roda-latar';
        latar.innerHTML =
            '<div class="lp-roda-kotak" role="dialog" aria-modal="true" aria-label="' + (enTanggal ? 'Date picker ' : 'Pemilih tanggal ') + status + '">' +
            '<p class="lp-roda-judul"></p><p class="lp-roda-sub">' + (enTanggal ? 'Scroll the wheel or use the up and down arrows, then Save date.' : 'Geser roda atau pakai panah atas bawah, lalu Simpan tanggal.') + '</p>' +
            '<div class="lp-roda-kolom">' +
            '<div><p class="lp-roda-label">' + (enTanggal ? 'Day' : 'Hari') + '</p><div class="lp-roda" data-roda="hari" role="listbox" aria-label="' + (enTanggal ? 'Day' : 'Hari') + '" tabindex="0"></div></div>' +
            '<div><p class="lp-roda-label">' + (enTanggal ? 'Month' : 'Bulan') + '</p><div class="lp-roda" data-roda="bulan" role="listbox" aria-label="' + (enTanggal ? 'Month' : 'Bulan') + '" tabindex="0"></div></div>' +
            '<div><p class="lp-roda-label">' + (enTanggal ? 'Year' : 'Tahun') + '</p><div class="lp-roda" data-roda="tahun" role="listbox" aria-label="' + (enTanggal ? 'Year' : 'Tahun') + '" tabindex="0"></div></div>' +
            '</div>' +
            (input.type === 'datetime-local' ? '<label class="lp-roda-waktu">' + (enTanggal ? 'Time' : 'Jam') + ' <input type="time" data-roda-jam value="' + awal.jam + ':' + awal.menit + '"></label>' : '') +
            '<div class="lp-roda-aksi"><button type="button" class="lp-roda-batal">' + (enTanggal ? 'Cancel' : 'Batal') + '</button>' +
            '<button type="button" class="lp-roda-simpan">' + (enTanggal ? 'Save date' : 'Simpan tanggal') + '</button>' +
            (input.required ? '' : '<button type="button" class="lp-roda-hapus">' + (enTanggal ? 'Clear date' : 'Kosongkan tanggal') + '</button>') +
            '</div></div>';
        latar.querySelector('.lp-roda-judul').textContent = status;
        document.body.appendChild(latar);
        var kotak = latar.querySelector('.lp-roda-kotak');
        var gulirAwal = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        function hariDalamBulan() { return new Date(pilih.tahun, pilih.bulan, 0).getDate(); }
        function isiRoda(nama, nilaiList, labelList) {
            var roda = latar.querySelector('[data-roda="' + nama + '"]');
            roda.innerHTML = '';
            nilaiList.forEach(function (nilai, i) {
                var item = document.createElement('div');
                item.className = 'lp-roda-item';
                item.setAttribute('role', 'option');
                item.dataset.nilai = nilai;
                item.textContent = labelList[i];
                item.addEventListener('click', function () { tetapkan(nama, nilai, true); });
                roda.appendChild(item);
            });
            return roda;
        }
        var rodaHari, rodaBulan, rodaTahun;
        function bangunHari() {
            var maks = hariDalamBulan();
            if (pilih.hari > maks) pilih.hari = maks;
            var list = [];
            for (var h = 1; h <= maks; h++) list.push(h);
            rodaHari = isiRoda('hari', list, list.map(String));
            pasangRoda(rodaHari, 'hari');
        }
        function tandai(roda, nilai) {
            roda.querySelectorAll('.lp-roda-item').forEach(function (item) {
                var cocok = +item.dataset.nilai === nilai;
                item.classList.toggle('pilih', cocok);
                item.setAttribute('aria-selected', cocok ? 'true' : 'false');
            });
            roda.setAttribute('aria-activedescendant', '');
        }
        function keNilai(roda, nilai, halus) {
            var item = roda.querySelector('[data-nilai="' + nilai + '"]');
            if (!item) return;
            roda.scrollTo({ top: item.offsetTop - roda.offsetTop - 88, behavior: halus && gerak() ? 'smooth' : 'auto' });
            tandai(roda, nilai);
        }
        function tetapkan(nama, nilai, halus) {
            pilih[nama] = nilai;
            if (nama === 'bulan' || nama === 'tahun') bangunHari();
            keNilai(latar.querySelector('[data-roda="hari"]'), pilih.hari, halus);
            keNilai(latar.querySelector('[data-roda="bulan"]'), pilih.bulan, halus);
            keNilai(latar.querySelector('[data-roda="tahun"]'), pilih.tahun, halus);
        }
        function pasangRoda(roda, nama) {
            var timer = null;
            roda.addEventListener('scroll', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    var tengah = roda.scrollTop + 88 + 22;
                    var terdekat = null, jarak = Infinity;
                    roda.querySelectorAll('.lp-roda-item').forEach(function (item) {
                        var pusat = item.offsetTop - roda.offsetTop + 22;
                        if (Math.abs(pusat - tengah) < jarak) { jarak = Math.abs(pusat - tengah); terdekat = item; }
                    });
                    if (terdekat && +terdekat.dataset.nilai !== pilih[nama]) tetapkan(nama, +terdekat.dataset.nilai, false);
                    else if (terdekat) tandai(roda, +terdekat.dataset.nilai);
                }, 70);
            }, { passive: true });
            roda.addEventListener('keydown', function (e) {
                var item = Array.prototype.slice.call(roda.querySelectorAll('.lp-roda-item'));
                var idx = item.findIndex(function (it) { return +it.dataset.nilai === pilih[nama]; });
                var tujuan = null;
                if (e.key === 'ArrowDown') tujuan = Math.min(item.length - 1, idx + 1);
                if (e.key === 'ArrowUp') tujuan = Math.max(0, idx - 1);
                if (e.key === 'Home') tujuan = 0;
                if (e.key === 'End') tujuan = item.length - 1;
                if (e.key === 'PageDown') tujuan = Math.min(item.length - 1, idx + 5);
                if (e.key === 'PageUp') tujuan = Math.max(0, idx - 5);
                if (tujuan !== null) { e.preventDefault(); tetapkan(nama, +item[tujuan].dataset.nilai, true); }
                if (e.key === 'Enter') { e.preventDefault(); simpan(); }
                if (e.key === 'Escape') { e.preventDefault(); tutup(); }
            });
        }
        var bulanList = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
        rodaBulan = isiRoda('bulan', bulanList, namaBulan);
        pasangRoda(rodaBulan, 'bulan');
        var tahunList = [];
        for (var t = tahunMin; t <= tahunMaks; t++) tahunList.push(t);
        rodaTahun = isiRoda('tahun', tahunList, tahunList.map(String));
        pasangRoda(rodaTahun, 'tahun');
        bangunHari();
        requestAnimationFrame(function () { tetapkan('hari', pilih.hari, false); });

        function tutup() {
            latar.remove();
            document.body.style.overflow = gulirAwal;
            pill.focus();
        }
        function simpan() {
            var nilai = pilih.tahun + '-' + dua(pilih.bulan) + '-' + dua(pilih.hari);
            if (input.type === 'datetime-local') {
                var jam = latar.querySelector('[data-roda-jam]').value || '09:00';
                nilai += 'T' + jam;
            }
            if (input.min && nilai.slice(0, 10) < input.min.slice(0, 10)) nilai = input.min.slice(0, 10) + nilai.slice(10);
            if (input.max && nilai.slice(0, 10) > input.max.slice(0, 10)) nilai = input.max.slice(0, 10) + nilai.slice(10);
            input.value = nilai;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            segarPill();
            tutup();
        }
        latar.querySelector('.lp-roda-simpan').addEventListener('click', simpan);
        latar.querySelector('.lp-roda-batal').addEventListener('click', tutup);
        var hapus = latar.querySelector('.lp-roda-hapus');
        if (hapus) hapus.addEventListener('click', function () {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
            segarPill();
            tutup();
        });
        latar.addEventListener('click', function (e) { if (e.target === latar) tutup(); });
        kotak.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') tutup();
            if (e.key === 'Tab') {
                var fokus = kotak.querySelectorAll('button, input, [tabindex="0"]');
                var pertama = fokus[0], terakhir = fokus[fokus.length - 1];
                if (e.shiftKey && document.activeElement === pertama) { e.preventDefault(); terakhir.focus(); }
                else if (!e.shiftKey && document.activeElement === terakhir) { e.preventDefault(); pertama.focus(); }
            }
        });
        latar.querySelector('[data-roda="hari"]').focus();
    }
    /* Tema sidebar: titik warna, ring aktif menempel pada titik, tersimpan lokal dan akun. */
    (function () {
        var sidebar = document.getElementById('sidebar-konsol');
        var pemilih = document.querySelector('[data-tema-selector]');
        if (!sidebar || !pemilih) return;
        var titik = Array.prototype.slice.call(pemilih.querySelectorAll('[data-tema]'));
        var sah = ['navy', 'langit', 'putih', 'gelap'];
        function terapkan(tema, simpan) {
            if (sah.indexOf(tema) < 0) tema = 'navy';
            sidebar.setAttribute('data-theme', tema);
            titik.forEach(function (t) {
                var aktif = t.dataset.tema === tema;
                t.classList.toggle('aktif', aktif);
                t.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
            if (!simpan) return;
            try { localStorage.setItem('lp-tema-sidebar', tema); } catch (e) {}
            var token = document.querySelector('input[name="_token"]');
            if (token) {
                var badan = new URLSearchParams();
                badan.set('_token', token.value);
                badan.set('tema_sidebar', tema);
                fetch('/toko/pengaturan/saklar', { method: 'POST', body: badan,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {});
            }
        }
        var awal = sidebar.getAttribute('data-theme');
        try { awal = localStorage.getItem('lp-tema-sidebar') || awal; } catch (e) {}
        terapkan(awal, false);
        window.addEventListener('resize', function () { terapkan(sidebar.getAttribute('data-theme'), false); });
        titik.forEach(function (t) {
            t.addEventListener('click', function () { terapkan(t.dataset.tema, true); });
        });
    })();

    /* Kartu gabungan sidebar: lipat buka animasi, pilihan diingat lokal. */
    (function () {
        var kartu = document.getElementById('kartu-sidebar-konsol');
        var tombol = document.getElementById('lipat-kartu-sidebar');
        var isi = document.getElementById('isi-kartu-sidebar');
        if (!kartu || !tombol || !isi) return;
        var kunci = 'lp-kartu-sidebar-terbuka';
        var terbuka = !document.documentElement.classList.contains('kartu-sidebar-terlipat');
        try {
            var tersimpan = localStorage.getItem(kunci);
            if (tersimpan === '0') terbuka = false;
            if (tersimpan === '1') terbuka = true;
        } catch (e) {}
        function terapkan(simpan) {
            kartu.classList.toggle('terlipat', !terbuka);
            document.documentElement.classList.toggle('kartu-sidebar-terlipat', !terbuka);
            tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            tombol.setAttribute('aria-label', terbuka ? 'Tutup menu profil dan status Nara' : 'Buka menu profil dan status Nara');
            tombol.title = terbuka ? 'Tutup kartu' : 'Buka kartu';
            isi.setAttribute('aria-hidden', terbuka ? 'false' : 'true');
            if ('inert' in isi) isi.inert = !terbuka;
            if (!terbuka && isi.contains(document.activeElement)) tombol.focus({ preventScroll: true });
            if (simpan) {
                try { localStorage.setItem(kunci, terbuka ? '1' : '0'); } catch (e) {}
            }
        }
        terapkan(false);
        tombol.addEventListener('click', function () {
            terbuka = !terbuka;
            terapkan(true);
        });
    })();

})();
</script>
