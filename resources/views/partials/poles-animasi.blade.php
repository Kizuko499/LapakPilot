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

    /* 5. Segmented tabs: thumb bergeser 250ms, crossfade isi, panah keyboard. */
    document.querySelectorAll('[data-segmented]').forEach(function (nav) {
        var tautan = Array.prototype.slice.call(nav.querySelectorAll(':scope > a, :scope > button'));
        if (!tautan.length) return;
        var aktif = nav.querySelector('[aria-current="page"], .aktif-seg') || tautan[0];
        aktif.classList.add('aktif-seg');
        var thumb = document.createElement('span');
        thumb.className = 'lp-thumb';
        thumb.setAttribute('aria-hidden', 'true');
        nav.prepend(thumb);
        function letakkan(el, animasi) {
            if (!animasi || !gerak()) thumb.style.transition = 'none';
            thumb.style.width = el.offsetWidth + 'px';
            thumb.style.transform = 'translateX(' + el.offsetLeft + 'px)';
            if (!animasi || !gerak()) requestAnimationFrame(function () { thumb.style.transition = ''; });
        }
        nav.classList.add('lp-thumb-siap');
        letakkan(aktif, false);
        window.addEventListener('resize', function () { letakkan(nav.querySelector('.aktif-seg') || aktif, false); });
        tautan.forEach(function (el, i) {
            el.addEventListener('click', function (e) {
                if (el.tagName !== 'A' || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                tautan.forEach(function (t) { t.classList.remove('aktif-seg'); });
                el.classList.add('aktif-seg');
                letakkan(el, true);
                var isi = document.querySelector('.konsol-isi');
                if (gerak() && isi && el.getAttribute('href') && el.getAttribute('href').charAt(0) === '/') {
                    e.preventDefault();
                    isi.classList.add('lp-crossfade-keluar');
                    window.setTimeout(function () { window.location.href = el.href; }, 160);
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
    var isiKonsol = document.querySelector('.konsol-isi');
    if (isiKonsol && gerak() && sessionStorage.getItem('lp-crossfade')) {
        sessionStorage.removeItem('lp-crossfade');
        isiKonsol.classList.add('lp-crossfade-masuk');
    }
    document.querySelectorAll('[data-segmented] > a').forEach(function (a) {
        a.addEventListener('click', function () { try { sessionStorage.setItem('lp-crossfade', '1'); } catch (e) {} });
    });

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
    var namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    function dua(n) { return String(n).padStart(2, '0'); }
    function uraiNilai(input) {
        var m = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/.exec(input.value || '');
        if (!m) return null;
        return { tahun: +m[1], bulan: +m[2], hari: +m[3], jam: m[4] || '09', menit: m[5] || '00' };
    }
    function labelTanggal(v) {
        if (!v) return 'Pilih tanggal';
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
        fallback.textContent = 'Ketik tanggal';
        fallback.setAttribute('aria-expanded', 'false');
        bungkus.appendChild(pill);
        bungkus.appendChild(fallback);
        input.classList.add('lp-tanggal-asli');
        input.hidden = true;
        bungkus.appendChild(input);
        function segarPill() {
            var v = uraiNilai(input);
            pill.querySelector('.lp-tanggal-nilai').textContent = labelTanggal(v) + (v && input.type === 'datetime-local' ? ' · ' + v.jam + '.' + v.menit : '');
            pill.setAttribute('aria-label', status + ': ' + pill.querySelector('.lp-tanggal-nilai').textContent + '. Buka pemilih tanggal roda');
        }
        segarPill();
        input.addEventListener('change', segarPill);
        fallback.addEventListener('click', function () {
            input.hidden = !input.hidden;
            fallback.setAttribute('aria-expanded', input.hidden ? 'false' : 'true');
            fallback.textContent = input.hidden ? 'Ketik tanggal' : 'Sembunyikan input';
            if (!input.hidden) input.focus();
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
            '<div class="lp-roda-kotak" role="dialog" aria-modal="true" aria-label="Pemilih tanggal ' + status + '">' +
            '<p class="lp-roda-judul"></p><p class="lp-roda-sub">Geser roda atau pakai panah atas bawah, lalu Simpan tanggal.</p>' +
            '<div class="lp-roda-kolom">' +
            '<div><p class="lp-roda-label">Hari</p><div class="lp-roda" data-roda="hari" role="listbox" aria-label="Hari" tabindex="0"></div></div>' +
            '<div><p class="lp-roda-label">Bulan</p><div class="lp-roda" data-roda="bulan" role="listbox" aria-label="Bulan" tabindex="0"></div></div>' +
            '<div><p class="lp-roda-label">Tahun</p><div class="lp-roda" data-roda="tahun" role="listbox" aria-label="Tahun" tabindex="0"></div></div>' +
            '</div>' +
            (input.type === 'datetime-local' ? '<label class="lp-roda-waktu">Jam <input type="time" data-roda-jam value="' + awal.jam + ':' + awal.menit + '"></label>' : '') +
            '<div class="lp-roda-aksi"><button type="button" class="lp-roda-batal">Batal</button>' +
            '<button type="button" class="lp-roda-simpan">Simpan tanggal</button>' +
            (input.required ? '' : '<button type="button" class="lp-roda-hapus">Kosongkan tanggal</button>') +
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
})();
</script>
