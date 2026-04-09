<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

$msg = "";

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $ad = $_POST['ad'] ?? '';
    $stok = (int)($_POST['stok'] ?? 0);
    $depo_id = !empty($_POST['depo_id']) ? (int)$_POST['depo_id'] : null; 
    $barkod = $_POST['barkod'] ?? '';
    $alis_fiyati = (float)($_POST['alis_fiyati'] ?? 0);
    $satis_fiyati = (float)($_POST['satis_fiyati'] ?? 0);
    $birim = $_POST['birim'] ?? 'Adet';
    $kategori_id = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : null;
    $uyari_limiti = (int)($_POST['uyari_limiti'] ?? 5);

    if ($depo_id === null) {
        $msg = "<div class='flex items-center gap-2 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700 font-medium animate-pulse'>
                    <svg xmlns='http://www.w3.org/2000/svg' class='h-5 w-5' viewBox='0 0 20 20' fill='currentColor'><path fill-rule='evenodd' d='M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z' clip-rule='evenodd' /></svg>
                    Lütfen bir depo seçiniz!
                </div>";
    } else {
        $stmt = $conn->prepare("SELECT id, stok FROM urunler WHERE (barkod = ? AND barkod != '') OR (ad = ? AND depo_id = ?)");
        $stmt->bind_param("ssi", $barkod, $ad, $depo_id);
        $stmt->execute();
        $res = $stmt->get_result();

        if($res->num_rows > 0){
            $urun = $res->fetch_assoc();
            $yeni_stok = $urun['stok'] + $stok;
            $urun_id = $urun['id'];
            $upd = $conn->prepare("UPDATE urunler SET stok = ?, alis_fiyati = ?, satis_fiyati = ?, uyari_limiti = ?, updated_at = NOW() WHERE id = ?");
            $upd->bind_param("iddii", $yeni_stok, $alis_fiyati, $satis_fiyati, $uyari_limiti, $urun_id);
            $upd->execute();
            hareketKaydet($conn, $urun_id, 'GIRIS', $stok, '', $depo_id, "Mevcut stok güncellendi.");
            $msg = "<div class='flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 font-medium'>
                        <svg xmlns='http://www.w3.org/2000/svg' class='h-5 w-5' viewBox='0 0 20 20' fill='currentColor'><path fill-rule='evenodd' d='M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z' clip-rule='evenodd' /></svg>
                        Ürün bulundu, stok ve fiyatlar güncellendi.
                    </div>";
        } else {
            $ins = $conn->prepare("INSERT INTO urunler (barkod, ad, alis_fiyati, satis_fiyati, birim, kategori_id, depo_id, stok, uyari_limiti, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $ins->bind_param("ssddsiiii", $barkod, $ad, $alis_fiyati, $satis_fiyati, $birim, $kategori_id, $depo_id, $stok, $uyari_limiti);
            $ins->execute();
            $urun_id = $ins->insert_id;
            hareketKaydet($conn, $urun_id, 'GIRIS', $stok, '', $depo_id, "Yeni ürün eklendi.");
            $msg = "<div class='flex items-center gap-2 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-700 font-medium'>
                        <svg xmlns='http://www.w3.org/2000/svg' class='h-5 w-5' viewBox='0 0 20 20' fill='currentColor'><path fill-rule='evenodd' d='M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z' clip-rule='evenodd' /></svg>
                        Yeni ürün başarıyla kaydedildi.
                    </div>";
        }
    }
}

$kats = $conn->query("SELECT * FROM kategoriler");
$depolar = $conn->query("SELECT id, isim FROM depolar ORDER BY isim ASC");
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
  <title>Ürün Ekle | Stok Yönetimi</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/html5-qrcode"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
    .glass-card { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3); }
    #reader { width: 100% !important; border: none !important; }
    #reader video { border-radius: 12px !important; }
    .scanner-laser {
        position: absolute; top: 50%; left: 5%; right: 5%;
        height: 2px; background: #ef4444;
        box-shadow: 0 0 15px 2px #ef4444; z-index: 10;
        animation: scan 2s infinite ease-in-out;
    }
    @keyframes scan {
        0%, 100% { transform: translateY(-40px); opacity: 0.2; }
        50% { transform: translateY(40px); opacity: 1; }
    }
  </style>
</head>
<body class="bg-[#f8fafc] text-[#1e293b]">

<?php include "menu.php"; ?>

<main class="mx-auto max-w-4xl px-4 py-10">
  <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Ürün Tanımla</h1>
        <p class="text-slate-500 text-sm mt-1">Envanterinize yeni ürün ekleyin veya mevcut olanı güncelleyin.</p>
    </div>
    <a href="urunler.php" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:text-indigo-600 transition-all">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
        Listeye Dön
    </a>
  </div>

  <div class="mb-6"><?= $msg ?></div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <div class="lg:col-span-4 space-y-6">
        <div class="glass-card rounded-3xl p-6 shadow-xl shadow-slate-200/50">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-4">Barkod Tarayıcı</h2>
            <div class="relative overflow-hidden rounded-2xl bg-slate-900 aspect-square flex items-center justify-center">
                <div id="reader" class="hidden"></div>
                <div id="laser" class="scanner-laser hidden"></div>
                <div id="scan-placeholder" class="text-center p-6">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-indigo-500/10 text-indigo-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                    </div>
                    <p class="text-xs text-slate-400">Kamerayı kullanmak için butona basın</p>
                </div>
            </div>
            <button type="button" onclick="startScan()" id="btn-scan" class="mt-4 w-full flex items-center justify-center gap-2 rounded-xl bg-indigo-600 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 hover:bg-indigo-700 active:scale-[0.97] transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                Taramayı Başlat
            </button>
        </div>
    </div>

    <div class="lg:col-span-8">
        <form method="post" id="productForm" class="glass-card rounded-3xl p-8 shadow-xl shadow-slate-200/50">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Barkod Numarası</label>
                    <input type="text" name="barkod" id="barkod_input" placeholder="000000000000" class="w-full rounded-xl border border-slate-200 bg-white/50 p-3.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all font-mono">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Ürün Adı *</label>
                    <input type="text" name="ad" required placeholder="Örn: Kablosuz Mouse" class="w-full rounded-xl border border-slate-200 bg-white/50 p-3.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Alış Fiyatı</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm">₺</span>
                        <input type="number" step="0.01" name="alis_fiyati" placeholder="0.00" class="w-full rounded-xl border border-slate-200 bg-white/50 p-3.5 pl-8 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Satış Fiyatı</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm">₺</span>
                        <input type="number" step="0.01" name="satis_fiyati" placeholder="0.00" class="w-full rounded-xl border border-slate-200 bg-white/50 p-3.5 pl-8 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Birim</label>
                    <select name="birim" class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all appearance-none cursor-pointer">
                        <option value="Adet">Adet</option>
                        <option value="KG">Kilogram (KG)</option>
                        <option value="Litre">Litre</option>
                        <option value="Paket">Paket</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Hedef Depo *</label>
                    <select name="depo_id" required class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all cursor-pointer">
                        <option value="">-- Depo Seçin --</option>
                        <?php while($d = $depolar->fetch_assoc()): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['isim']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Eklenecek Miktar</label>
                    <input type="number" name="stok" value="1" required class="w-full rounded-xl border border-slate-200 bg-white/50 p-3.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-500 mb-2">Kritik Stok Uyarı Limiti</label>
                    <input type="number" name="uyari_limiti" value="5" class="w-full rounded-xl border border-slate-200 bg-white/50 p-3.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all">
                </div>
            </div>

            <button type="submit" class="mt-10 w-full rounded-2xl bg-slate-900 py-4 text-white font-bold hover:bg-indigo-600 active:scale-[0.98] transition-all shadow-xl shadow-slate-200 flex items-center justify-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                Ürünü Kaydet / Güncelle
            </button>
        </form>
    </div>
  </div>
</main>

<script>
function startScan() {
    const reader = document.getElementById('reader');
    const laser = document.getElementById('laser');
    const btn = document.getElementById('btn-scan');
    const placeholder = document.getElementById('scan-placeholder');
    
    reader.classList.remove('hidden');
    laser.classList.remove('hidden');
    placeholder.classList.add('hidden');
    btn.disabled = true;
    btn.innerText = "Kamera Hazırlanıyor...";
    
    const html5QrCode = new Html5Qrcode("reader");
    const config = { 
        fps: 25, 
        qrbox: { width: 280, height: 160 },
        aspectRatio: 1.0,
        formatsToSupport: [ 
            Html5QrcodeSupportedFormats.EAN_13, 
            Html5QrcodeSupportedFormats.EAN_8, 
            Html5QrcodeSupportedFormats.QR_CODE 
        ]
    };

    html5QrCode.start({ facingMode: "environment" }, config, (decodedText) => {
        document.getElementById('barkod_input').value = decodedText;
        if (navigator.vibrate) navigator.vibrate(100);
        
        html5QrCode.stop().then(() => {
            reader.classList.add('hidden');
            laser.classList.add('hidden');
            placeholder.classList.remove('hidden');
            btn.disabled = false;
            btn.innerHTML = `<span>Barkod Okundu: ${decodedText}</span>`;
            setTimeout(() => { btn.innerText = "Tekrar Tara"; }, 2000);
        });
    }).catch(err => {
        console.error(err);
        btn.disabled = false;
        btn.innerText = "Hata! Tekrar Dene";
        reader.classList.add('hidden');
        laser.classList.add('hidden');
        placeholder.classList.remove('hidden');
    });
}
</script>
</body>
</html>