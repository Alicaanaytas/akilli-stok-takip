<?php
require_once "functions.php";
requireLogin();

// ✅ Sadece adminler girebilir
if (!isAdmin()) {
    header("Location: dashboard.php?hata=yetki");
    exit();
}

$msg = "";

// Kullanıcı Silme
if (isset($_GET['sil'])) {
    $sil_id = (int)$_GET['sil'];
    if ($sil_id === (int)$_SESSION['user_id']) {
        $msg = "<div class='mb-4 p-3 bg-rose-100 text-rose-800 rounded-xl text-sm font-bold'>Kendi hesabınızı silemezsiniz!</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM kullanicilar WHERE id = ?");
        $stmt->bind_param("i", $sil_id);
        $stmt->execute();
        logAction($conn, $_SESSION['kullanici_adi'], 'KULLANICI SİLİNDİ', "ID: $sil_id");
        $msg = "<div class='mb-4 p-3 bg-emerald-100 text-emerald-800 rounded-xl text-sm font-bold uppercase'>Kullanıcı başarıyla silindi.</div>";
    }
}

// Kullanıcıları Listele (Senin sütun isimlerinle: isim, telefon, olusturma_tarihi)
$kullanicilar = $conn->query("SELECT id, kullanici_adi, isim, telefon, rol, olusturma_tarihi FROM kullanicilar ORDER BY id DESC");
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Kullanıcı Yönetimi | Akıllı Stok</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>.glass { backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans">
<?php include "menu.php"; ?>

<main id="main-content" class="mx-auto max-w-7xl px-4 py-10">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-black tracking-tight uppercase">Kullanıcı Yönetimi</h1>
            <p class="text-slate-500 text-sm font-medium">Sistem yetkililerini ve personel hesaplarını yönetin.</p>
        </div>
        <a href="kullanici_ekle.php" class="bg-slate-900 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-slate-800 transition shadow-lg shadow-slate-900/20 uppercase text-xs">
            + Yeni Kullanıcı Ekle
        </a>
    </div>

    <?= $msg ?>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-widest">KULLANICI / İSİM</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-widest">İLETİŞİM</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-widest">YETKİ</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-widest">KAYIT</th>
                    <th class="px-6 py-4 text-right text-[10px] font-black text-slate-400 uppercase tracking-widest">İŞLEMLER</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php while($k = $kullanicilar->fetch_assoc()): ?>
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-full bg-slate-900/5 flex items-center justify-center font-black text-slate-600 uppercase text-xs">
                                <?= substr($k['isim'] ?? $k['kullanici_adi'], 0, 1) ?>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900"><?= esc($k['isim'] ?: 'İsimsiz Kullanıcı') ?></div>
                                <div class="text-[10px] text-slate-500 font-mono">@<?= esc($k['kullanici_adi']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-slate-700 font-medium"><?= esc($k['telefon'] ?: '-') ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-md text-[10px] font-black tracking-wider uppercase <?= $k['rol'] === 'admin' ? 'bg-amber-100 text-amber-700 ring-1 ring-amber-600/20' : 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20' ?>">
                            <?= $k['rol'] ?: 'Tanımsız' ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-slate-400 text-[11px] font-mono">
                        <?= date("d.m.Y", strtotime($k['olusturma_tarihi'])) ?>
                    </td>
                    <td class="px-6 py-4 text-right space-x-3">
                        <a href="kullanici_duzenle.php?id=<?= $k['id'] ?>" class="text-slate-900 hover:underline font-bold text-xs uppercase">Düzenle</a>
                        <?php if($k['id'] != $_SESSION['user_id']): ?>
<a href="?sil=<?= $k['id'] ?>" 
   onclick="return confirm('Bu kullanıcıyı silmek istediğinize emin misiniz?')" 
   class="inline-flex items-center justify-center px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all duration-200 active:scale-95 shadow-lg shadow-rose-200 hover:shadow-rose-300">

   Sil
</a>                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
<?php include "footer.php"; ?>
</html>