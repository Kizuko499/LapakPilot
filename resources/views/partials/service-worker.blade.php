<script>
if ("serviceWorker" in navigator) {
    var lpSwPernahKontrol = !!navigator.serviceWorker.controller;
    navigator.serviceWorker.addEventListener("controllerchange", function () {
        // Versi baru mengambil alih: muat ulang sekali supaya HTML dan aset
        // tidak campur versi lama, penyebab bundaran Nara hilang timbul.
        if (!lpSwPernahKontrol) return;
        try {
            if (sessionStorage.getItem("lp-sw-muat-ulang-v14")) return;
            sessionStorage.setItem("lp-sw-muat-ulang-v14", "1");
        } catch (e) {}
        window.location.reload();
    });
    navigator.serviceWorker.register("/sw.js?v=15", { updateViaCache: "none" }).then(function (reg) {
        reg.update();
        document.addEventListener("visibilitychange", function () { if (!document.hidden) reg.update(); });
    }).catch(function () {});
}
</script>
