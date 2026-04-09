<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die("Geçersiz Ürün ID.");

$msg = "";

// 1. Ürün bilgilerini çek
$stmt = $conn->prepare("SELECT u.*, d.isim as depo_adi FROM urunler u LEFT JOIN depolar d ON u.depo_id = d.id WHERE u.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$urun = $stmt->get_result()->fetch_assoc();
if (!$urun) die("Ürün bulunamadı.");

// 2. Stok Güncelleme İşlemi (Hatalar giderildi: isset kontrolü eklendi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem_tipi'])) {
    $islem_tipi = $_POST['islem_tipi']; 
    $miktar = (int)($_POST['miktar'] ?? 0);
    $not = trim($_POST['not'] ?? 'Manuel stok düzenleme');

    if ($miktar <= 0) {
        $msg = "<div class='p-4 mb-6 text-sm text-red-800 rounded-2xl bg-red-50 border border-red-100 font-bold italic animate-pulse'>⚠️ Lütfen geçerli bir miktar giriniz!</div>";
    } else {
        if ($islem_tipi === 'AZALT' && $urun['stok'] < $miktar) {
            $msg = "<div class='p-4 mb-6 text-sm text-red-800 rounded-2xl bg-red-50 border border-red-100 font-bold italic'>❌ Yetersiz stok! Mevcut: {$urun['stok']}</div>";
        } else {
            $yeni_stok = ($islem_tipi === 'ARTTIR') ? ($urun['stok'] + $miktar) : ($urun['stok'] - $miktar);
            $log_tip = ($islem_tipi === 'ARTTIR') ? 'GIRIS' : 'CIKIS';
            $degisim = ($islem_tipi === 'ARTTIR') ? $miktar : -$miktar;

            $upd = $conn->prepare("UPDATE urunler SET stok = ?, updated_at = NOW() WHERE id = ?");
            $upd->bind_param("ii", $yeni_stok, $id);
            
            if ($upd->execute()) {
                // Log kaydı
                $stmt_log = $conn->prepare("INSERT INTO stok_hareketleri (urun_id, kullanici_id, islem_tipi, miktar_degisim, aciklama, eski_deger, yeni_deger, tarih) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $user_id = $_SESSION['user_id'];
                $stmt_log->bind_param("iisisii", $id, $user_id, $log_tip, $degisim, $not, $urun['stok'], $yeni_stok);
                $stmt_log->execute();

                $msg = "<div class='p-4 mb-6 text-sm text-emerald-800 rounded-2xl bg-emerald-50 border border-emerald-100 font-black italic shadow-sm animate-bounce'>✓ STOK GÜNCELLENDİ: $yeni_stok</div>";
                
                // Güncel veriyi çek
                $stmt->execute();
                $urun = $stmt->get_result()->fetch_assoc();
            }
        }
    }
}
?>

<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stok Düzenle</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass { backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }
        .tab-btn:checked + label { border-color: #4f46e5; background: #eef2ff; color: #4f46e5; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans p-4 md:p-8">
    <?php include "menu.php"; ?>

    <main id="main-content" class="mx-auto max-w-3xl mt-6">
        <div class="flex items-center justify-between mb-8 px-2">
            <div>
                <h1 class="text-3xl font-black italic tracking-tighter uppercase text-slate-900">Stok Yönetimi</h1>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest italic mt-1">Hızlı Stok Artırma / Azaltma</p>
            </div>
            <a href="urunler.php" class="bg-white border-2 border-slate-100 px-6 py-3 rounded-2xl text-xs font-black uppercase hover:bg-slate-900 hover:text-white transition shadow-sm">Geri Dön</a>
        </div>

        <?= $msg ?>

        <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-xl overflow-hidden">
            <div class="bg-slate-900 p-8 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 p-8 opacity-10">
                    <svg class="w-24 h-24" fill="currentColor" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <div class="relative z-10">
                    <span class="bg-indigo-600 text-[9px] font-black uppercase px-3 py-1 rounded-full tracking-widest mb-4 inline-block"><?= htmlspecialchars($urun['depo_adi']) ?></span>
                    <h2 class="text-3xl font-black italic tracking-tight mb-2 uppercase"><?= htmlspecialchars($urun['ad']) ?></h2>
                    <div class="flex items-center gap-4 text-xs font-bold text-slate-400">
                        <span>BARKOD: <?= htmlspecialchars($urun['barkod'] ?: '---') ?></span>
                        <span class="w-1 h-1 bg-slate-700 rounded-full"></span>
                        <span>BIRIM: <?= htmlspecialchars($urun['birim']) ?></span>
                    </div>
                </div>
                
                <div class="mt-8 flex justify-between items-end border-t border-slate-800 pt-6">
                    <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Mevcut Envanter</div>
                    <div class="text-5xl font-black text-white italic"><?= $urun['stok'] ?></div>
                </div>
            </div>

            <form method="POST" class="p-8 space-y-8">
                <div class="grid grid-cols-2 gap-4">
                    <div class="relative">
                        <input type="radio" name="islem_tipi" id="arttir" value="ARTTIR" checked class="peer hidden">
                        <label for="arttir" class="flex flex-col items-center justify-center p-6 border-2 border-slate-100 rounded-3xl cursor-pointer hover:bg-slate-50 transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50/50">
                            <span class="text-2xl mb-1">📈</span>
                            <span class="text-xs font-black uppercase tracking-widest text-slate-400 peer-checked:text-indigo-600">Stok Ekle</span>
                        </label>
                    </div>
                    <div class="relative">
                        <input type="radio" name="islem_tipi" id="azalt" value="AZALT" class="peer hidden">
                        <label for="azalt" class="flex flex-col items-center justify-center p-6 border-2 border-slate-100 rounded-3xl cursor-pointer hover:bg-slate-50 transition peer-checked:border-rose-600 peer-checked:bg-rose-50/50">
                            <span class="text-2xl mb-1">📉</span>
                            <span class="text-xs font-black uppercase tracking-widest text-slate-400 peer-checked:text-rose-600">Stok Çıkar</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-1">
                        <label class="text-[10px] font-black text-slate-400 uppercase mb-2 block tracking-widest ml-1">Miktar</label>
                        <input type="number" name="miktar" value="1" min="1" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 text-2xl font-black outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all text-center">
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase mb-2 block tracking-widest ml-1">Açıklama / Not</label>
                        <input type="text" name="not" placeholder="Sayım farkı, hasar, iade vb." class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 text-sm font-bold outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all">
                    </div>
                </div>

                <button type="submit" class="w-full bg-slate-900 text-white py-5 rounded-3xl font-black uppercase tracking-[0.2em] hover:bg-indigo-600 shadow-2xl shadow-indigo-200 transition-all active:scale-95">
                    İşlemi Onayla ve Kaydet
                </button>
            </form>
        </div>
    </main>
</body>
<?php include "footer.php"; ?>
</html>