<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

// ✅ Sadece adminler kullanıcı düzenleyebilir
if ($_SESSION['rol'] !== 'admin') {
    header("Location: dashboard.php?hata=yetki"); exit();
}

$msg = "";
$id = (int)($_GET['id'] ?? 0);

// 1. Mevcut kullanıcı verilerini çek
$stmt = $conn->prepare("SELECT * FROM kullanicilar WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Kullanıcı bulunamadı.");
}

// 2. Güncelleme işlemi POST edildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isim = $_POST['isim'];
    $telefon = $_POST['telefon'];
    $kadi = $_POST['kullanici_adi'];
    $rol = $_POST['rol'];
    $yeni_sifre = $_POST['sifre'];

    if (!empty($yeni_sifre)) {
        // Şifre de değişecekse
        $hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE kullanicilar SET isim=?, telefon=?, kullanici_adi=?, rol=?, sifre=? WHERE id=?");
        $upd->bind_param("sssssi", $isim, $telefon, $kadi, $rol, $hash, $id);
    } else {
        // Şifreye dokunulmayacaksa
        $upd = $conn->prepare("UPDATE kullanicilar SET isim=?, telefon=?, kullanici_adi=?, rol=? WHERE id=?");
        $upd->bind_param("ssssi", $isim, $telefon, $kadi, $rol, $id);
    }

    if ($upd->execute()) {
        logAction($conn, $_SESSION['kullanici_adi'], 'KULLANICI GÜNCELLEME', "Güncellenen: $kadi");
        $msg = "<div class='p-4 bg-emerald-50 text-emerald-700 rounded-2xl text-sm font-bold uppercase'>Kullanıcı bilgileri başarıyla güncellendi.</div>";
        // Güncel veriyi tekrar çek
        header("Refresh: 2; url=kullanicilar.php");
    } else {
        $msg = "<div class='p-4 bg-rose-50 text-rose-700 rounded-2xl text-sm font-bold'>Hata: " . $conn->error . "</div>";
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Kullanıcı Düzenle | Akıllı Stok</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">
    <?php include "menu.php"; ?>
    
    <main class="mx-auto max-w-2xl px-4 py-12">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <div>
                    <h2 class="text-2xl font-black uppercase tracking-tight">Kullanıcı Düzenle</h2>
                    <p class="text-slate-500 text-sm italic">ID: #<?= $id ?></p>
                </div>
                <a href="kullanicilar.php" class="text-xs font-bold uppercase text-slate-400 hover:text-slate-900 transition">Listeye Dön</a>
            </div>
            
            <form method="post" class="p-8 space-y-5">
                <?= $msg ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Ad Soyad</label>
                        <input type="text" name="isim" value="<?= esc($user['isim']) ?>" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-slate-900/5 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Telefon</label>
                        <input type="text" name="telefon" value="<?= esc($user['telefon']) ?>" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-slate-900/5 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Kullanıcı Adı</label>
                    <input type="text" name="kullanici_adi" value="<?= esc($user['kullanici_adi']) ?>" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-slate-900/5 outline-none">
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Yeni Şifre (Boş bırakırsanız değişmez)</label>
                    <input type="password" name="sifre" placeholder="••••••••" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-4 focus:ring-slate-900/5 outline-none">
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Yetki Seviyesi</label>
                    <select name="rol" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none bg-slate-50 font-bold">
                        <option value="personel" <?= $user['rol'] === 'personel' ? 'selected' : '' ?>>PERSONEL</option>
                        <option value="admin" <?= $user['rol'] === 'admin' ? 'selected' : '' ?>>ADMİN</option>
                    </select>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-slate-900 text-white font-black py-4 rounded-2xl hover:bg-slate-800 transition shadow-lg shadow-slate-900/20 uppercase tracking-widest text-xs">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>