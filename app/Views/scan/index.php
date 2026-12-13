<div class="max-w-lg mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
    <h2 class="text-base font-bold text-slate-900 mb-1">Scan QR Label Aset</h2>
    <p class="text-xs text-slate-500 mb-4">Arahkan kamera HP ke stiker QR pada barang, atau ketik kode Asset ID secara manual.</p>

    <div id="reader" class="rounded-xl overflow-hidden border border-slate-200 mb-4"></div>

    <form method="GET" action="index.php" class="flex gap-2">
        <input type="hidden" name="route" value="assets/show">
        <input type="text" id="manualId" name="id" placeholder="Contoh: AST-2025-0001" required
               class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 font-mono text-sm">
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Buka Aset</button>
    </form>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const scanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: { width: 220, height: 220 } }, false);
scanner.render((decodedText) => {
    let id = decodedText.trim();
    try {
        if (id.startsWith('http')) {
            const u = new URL(id);
            if (u.searchParams.get('id')) id = u.searchParams.get('id');
        }
    } catch (e) {}
    window.location.href = <?= json_encode(View::url('assets/show')) ?> + "&id=" + encodeURIComponent(id);
});
</script>
