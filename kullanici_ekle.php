<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

// ✅ Güvenlik: Sadece adminler kullanıcı ekleyebilir
if(!isAdmin()){
    header("Location: dashboard.php?hata=yetki"); exit();
}

$msg = "";

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $telefon = $_POST['telefon'];
    $sifre = $_POST['sifre'];
    $isim = $_POST['isim'];
    $rol = $_POST['rol']; // ✅ Formdan gelen rolü alıyoruz
    $kadi = $_POST['kullanici_adi'] ?: $telefon;

    // Kontrol: Telefon veya Kullanıcı Adı çakışması
    $stmt = $conn->prepare("SELECT id FROM kullanicilar WHERE telefon = ? OR kullanici_adi = ? LIMIT 1");
    $stmt->bind_param("ss", $telefon, $kadi);
    $stmt->execute();

    if($stmt->get_result()->num_rows > 0){
        $msg = "<div class='rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 font-bold'>Bu telefon veya kullanıcı adı zaten kayıtlı.</div>";
    } else {
        $hash = password_hash($sifre, PASSWORD_DEFAULT);
        // ✅ Rol kısmını dinamik yaptık (?,?,?,?,?)
        $ins = $conn->prepare("INSERT INTO kullanicilar (kullanici_adi, telefon, sifre, isim, rol, olusturma_tarihi) VALUES (?, ?, ?, ?, ?, NOW())");
        $ins->bind_param("sssss", $kadi, $telefon, $hash, $isim, $rol);

        if($ins->execute()){
            logAction($conn, $_SESSION['kullanici_adi'], 'KULLANICI EKLEME', "Yeni kullanıcı: $kadi ($rol)");
            $msg = "<div class='rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 font-bold'>Kullanıcı başarıyla eklendi.</div>";
        } else {
            $msg = "<div class='rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800'>Hata: ".$conn->error."</div>";
        }
        $ins->close();
    }
    $stmt->close();
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kullanıcı Ekle | Akıllı Stok</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>.glass { -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }</style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 font-sans">
<?php include "menu.php"; ?>

<main id="main-content" class="mx-auto max-w-3xl px-4 py-10">
  <div class="flex items-start justify-between gap-4 mb-6">
    <div>
      <h1 class="text-3xl font-black tracking-tight uppercase">Yeni Kullanıcı</h1>
      <p class="mt-1 text-sm text-slate-600 font-medium">Sistem erişimi için yeni bir hesap tanımlayın.</p>
    </div>
    <a href="kullanicilar.php" class="bg-white border border-slate-200 px-4 py-2 rounded-xl text-xs font-bold uppercase hover:bg-slate-50 transition">Listeye Dön</a>
  </div>

  <?= $msg ?>

  <section class="mt-4 rounded-3xl border border-slate-200 bg-white/70 glass shadow-sm overflow-hidden">
    <form method="post" class="p-6 space-y-5">
      
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Ad Soyad</label>
          <input type="text" name="isim" placeholder="Örn: Ahmet Yılmaz" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:ring-4 focus:ring-slate-900/5 transition">
        </div>

        <div>
          <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Kullanıcı Adı (Opsiyonel)</label>
          <input type="text" name="kullanici_adi" placeholder="Örn: ahmet123" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:ring-4 focus:ring-slate-900/5 transition">
        </div>

        <div>
          <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Yetki Seviyesi</label>
          <select name="rol" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none font-bold">
            <option value="personel">PERSONEL (Sınırlı Yetki)</option>
            <option value="admin">ADMİN (Tam Yetki)</option>
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Telefon <span class="text-rose-500">*</span></label>
          <input type="text" name="telefon" required placeholder="05xx..." class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:ring-4 focus:ring-slate-900/5 transition">
        </div>

        <div>
          <label class="block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Şifre <span class="text-rose-500">*</span></label>
          <input type="password" name="sifre" required placeholder="••••••••" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:ring-4 focus:ring-slate-900/5 transition">
        </div>
      </div>

      <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <button type="submit" class="w-full sm:w-48 bg-slate-900 text-white font-black py-4 rounded-2xl hover:bg-slate-800 transition shadow-lg shadow-slate-900/20 uppercase tracking-widest text-xs">Hesabı Oluştur</button>
      </div>
    </form>
  </section>
</main>
</body>
<?php include "footer.php"; ?>
</html>