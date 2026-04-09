<?php
require_once "functions.php";
requireLogin();

// Veritabanındaki rol ve kullanıcı bilgilerini alıyoruz
$rol = $_SESSION['rol'] ?? 'kullanici'; 
$msg = "";
$user_id = $_SESSION['user_id'];

// --- İŞLEMLER (POST) ---

// 1. Profil ve Şifre Güncelleme
if (isset($_POST['profil_guncelle'])) {
    $isim = $_POST['isim'];
    $tel = $_POST['telefon'];
    $yeni_sifre = $_POST['yeni_sifre'];
    
    if(!empty($yeni_sifre)) {
        // Şifre değişecekse hashleyerek kaydet
        $hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE kullanicilar SET isim = ?, telefon = ?, sifre = ? WHERE id = ?");
        $upd->bind_param("sssi", $isim, $tel, $hash, $user_id);
    } else {
        // Şifre boşsa dokunma, sadece isim ve telefonu güncelle
        $upd = $conn->prepare("UPDATE kullanicilar SET isim = ?, telefon = ? WHERE id = ?");
        $upd->bind_param("ssi", $isim, $tel, $user_id);
    }
    
    if($upd->execute()) {
        $msg = "<div class='p-4 bg-emerald-100 text-emerald-800 rounded-2xl text-xs font-bold mb-4 shadow-sm border border-emerald-200 uppercase'>Profil ve Güvenlik Ayarları Güncellendi.</div>";
        $_SESSION['isim'] = $isim; // Menüdeki ismin anında değişmesi için
    }
}

// 2. Global Kritik Stok Limiti Güncelleme (Sadece Admin)
if ($rol === 'admin' && isset($_POST['limit_guncelle'])) {
    $yeni_limit = (int)$_POST['global_limit'];
    $conn->query("UPDATE sistem_ayarlari SET ayar_deger = '$yeni_limit' WHERE ayar_anahtar = 'global_kritik_limit'");
    $msg = "<div class='p-4 bg-amber-100 text-amber-800 rounded-2xl text-xs font-bold mb-4 shadow-sm border border-amber-200 uppercase'>Genel Kritik Stok Eşiği Güncellendi.</div>";
}

// 3. Kategori Ekleme (Sadece Admin)
if ($rol === 'admin' && isset($_POST['kat_ekle'])) {
    $kat_adi = trim($_POST['kat_adi']);
    if(!empty($kat_adi)) {
        $ins = $conn->prepare("INSERT IGNORE INTO kategoriler (ad) VALUES (?)");
        $ins->bind_param("s", $kat_adi);
        $ins->execute();
    }
}

// 4. Depo Ekleme (Sadece Admin)
if ($rol === 'admin' && isset($_POST['depo_ekle'])) {
    $depo_adi = trim($_POST['depo_adi']);
    if(!empty($depo_adi)) {
        $ins = $conn->prepare("INSERT IGNORE INTO depolar (isim) VALUES (?)");
        $ins->bind_param("s", $depo_adi);
        $ins->execute();
    }
}

// 5. Silme İşlemleri (Kategori & Depo)
if ($rol === 'admin' && isset($_GET['sil_kat'])) {
    $id = (int)$_GET['sil_kat'];
    $conn->query("DELETE FROM kategoriler WHERE id = $id");
    header("Location: ayarlar.php"); exit();
}

// --- VERİ ÇEKME (LİSTELEME) ---
$me = $conn->query("SELECT * FROM kullanicilar WHERE id = $user_id")->fetch_assoc();
$depolar = $conn->query("SELECT * FROM depolar ORDER BY isim ASC");
$kategoriler = $conn->query("SELECT * FROM kategoriler ORDER BY ad ASC");
$limit_res = $conn->query("SELECT ayar_deger FROM sistem_ayarlari WHERE ayar_anahtar = 'global_kritik_limit'");
$global_limit = ($limit_res && $limit_res->num_rows > 0) ? $limit_res->fetch_assoc()['ayar_deger'] : 10;
?>

<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Ayarları | Akıllı Stok</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass { backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-900">

<?php include "menu.php"; ?>

<main id="main-content" class="mx-auto max-w-7xl px-4 py-10">
    <header class="mb-10">
        <h1 class="text-3xl font-black uppercase tracking-tighter text-slate-900">Sistem Yönetimi</h1>
        <p class="text-slate-500 text-sm font-medium">Profilinizi ve merkezi sistem ayarlarını buradan yönetin.</p>
    </header>

    <?= $msg ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <section class="lg:col-span-1 bg-white rounded-3xl border border-slate-200 p-8 shadow-sm h-fit">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-slate-900 text-white rounded-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <h2 class="text-lg font-black uppercase tracking-tight text-slate-800">Profil & Güvenlik</h2>
            </div>

            <form method="post" class="space-y-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Kullanıcı Adı</label>
                    <input type="text" disabled value="<?= esc($me['kullanici_adi']) ?>" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm text-slate-400 cursor-not-allowed font-mono">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Ad Soyad</label>
                    <input type="text" name="isim" value="<?= esc($me['isim']) ?>" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-slate-900/5 outline-none transition">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Telefon</label>
                    <input type="text" name="telefon" value="<?= esc($me['telefon']) ?>" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-slate-900/5 outline-none transition">
                </div>
                <div class="pt-4 border-t border-slate-100">
                    <label class="block text-[10px] font-black text-rose-500 uppercase mb-1 tracking-widest">Şifre Değiştir (İsteğe Bağlı)</label>
                    <input type="password" name="yeni_sifre" placeholder="••••••••" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-rose-500/10 outline-none transition">
                </div>
                <button type="submit" name="profil_guncelle" class="w-full bg-slate-900 text-white font-black py-4 rounded-2xl hover:bg-slate-800 transition shadow-lg shadow-slate-900/20 uppercase text-xs tracking-widest active:scale-95">
                    Ayarları Güncelle
                </button>
            </form>
        </section>

        <div class="lg:col-span-2 space-y-8">
            
            <?php if($rol === 'admin'): ?>
            <section class="bg-amber-50 rounded-3xl border border-amber-200 p-8 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="p-2 bg-amber-600 text-white rounded-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h2 class="text-sm font-black uppercase text-amber-900 tracking-tight">Genel Kritik Stok Eşiği</h2>
                </div>
                <p class="text-amber-700 text-xs mb-6 font-medium italic">Ürüne özel limit tanımlanmayan tüm stoklar için bu eşik değeri geçerlidir.</p>
                <form method="post" class="flex gap-3">
                    <input type="number" name="global_limit" value="<?= $global_limit ?>" class="w-24 border border-amber-200 rounded-xl px-4 py-2 text-sm font-bold outline-none focus:ring-4 focus:ring-amber-500/10 transition">
                    <button type="submit" name="limit_guncelle" class="bg-amber-600 text-white px-6 py-2 rounded-xl font-black text-[10px] uppercase hover:bg-amber-700 transition active:scale-95">
                        Limiti Kaydet
                    </button>
                </form>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <section class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-sm font-black uppercase mb-6 text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 bg-emerald-500 rounded-full"></span> Kategori Yönetimi
                    </h2>
                    <form method="post" class="flex gap-2 mb-6">
                        <input type="text" name="kat_adi" placeholder="Yeni kategori..." required class="flex-1 border border-slate-200 rounded-xl px-3 py-2 text-xs outline-none focus:border-emerald-500 transition">
                        <button type="submit" name="kat_ekle" class="bg-emerald-600 text-white px-4 py-2 rounded-xl font-bold text-[10px] uppercase hover:bg-emerald-700 transition">Ekle</button>
                    </form>
                    <div class="flex flex-wrap gap-2 max-h-48 overflow-y-auto custom-scrollbar">
                        <?php while($k = $kategoriler->fetch_assoc()): ?>
                            <div class="flex items-center gap-2 bg-slate-50 border border-slate-100 px-3 py-1.5 rounded-lg group">
                                <span class="text-[10px] font-bold text-slate-600 uppercase"><?= esc($k['ad']) ?></span>
                                <a href="?sil_kat=<?= $k['id'] ?>" class="text-slate-300 hover:text-rose-500 transition font-bold" onclick="return confirm('Silinsin mi?')">×</a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </section>

                <section class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-sm font-black uppercase mb-6 text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 bg-blue-500 rounded-full"></span> Depo Yönetimi
                    </h2>
                    <form method="post" class="flex gap-2 mb-6">
                        <input type="text" name="depo_adi" placeholder="Yeni depo..." required class="flex-1 border border-slate-200 rounded-xl px-3 py-2 text-xs outline-none focus:border-blue-500 transition">
                        <button type="submit" name="depo_ekle" class="bg-blue-600 text-white px-4 py-2 rounded-xl font-bold text-[10px] uppercase hover:bg-blue-700 transition">Ekle</button>
                    </form>
                    <div class="space-y-2 max-h-48 overflow-y-auto custom-scrollbar">
                        <?php while($d = $depolar->fetch_assoc()): ?>
                            <div class="flex justify-between items-center p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-[10px] font-bold text-slate-600 uppercase"><?= esc($d['isim']) ?></span>
                                <span class="text-[9px] font-mono text-slate-300">ID: <?= $d['id'] ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </section>

            </div>
            <?php endif; ?>

        </div>
    </div>
</main>
<?php include "footer.php"; ?>
</body>
</html>