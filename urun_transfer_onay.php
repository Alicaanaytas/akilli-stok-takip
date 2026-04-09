<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

if (session_status() === PHP_SESSION_NONE) session_start();
$session_id = session_id();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: urun_transfer.php");
    exit;
}

$kaynak_id = (int)($_POST["kaynak"] ?? 0);
$hedef_id  = (int)($_POST["hedef"] ?? 0);

$error = "";
$success = false;
$ozet = [];

if ($kaynak_id <= 0 || $hedef_id <= 0) {
    $error = "Kaynak ve hedef depo seçilmelidir.";
} elseif ($kaynak_id === $hedef_id) {
    $error = "Kaynak ve hedef depo aynı olamaz.";
}

$kaynak_isim = "";
$hedef_isim = "";

if (!$error) {
    // Depo adlarını ID üzerinden çekiyoruz
    $st = $conn->prepare("SELECT id, isim FROM depolar WHERE id IN (?, ?) ");
    $st->bind_param("ii", $kaynak_id, $hedef_id);
    $st->execute();
    $rs = $st->get_result();
    while($r = $rs->fetch_assoc()){
        if ((int)$r["id"] === $kaynak_id) $kaynak_isim = $r["isim"];
        if ((int)$r["id"] === $hedef_id)  $hedef_isim  = $r["isim"];
    }
    $st->close();

    if ($kaynak_isim === "" || $hedef_isim === "") {
        $error = "Depo bilgileri bulunamadı.";
    }
}

if (!$error) {
    // Sepeti çek
    $stc = $conn->prepare("
        SELECT tc.urun_id, tc.miktar
        FROM transfer_cart tc
        WHERE tc.session_id = ?
        ORDER BY tc.id ASC
    ");
    $stc->bind_param("s", $session_id);
    $stc->execute();
    $cart = $stc->get_result();
    $stc->close();

    if ($cart->num_rows === 0) {
        $error = "Sepet boş. Önce ürün ekleyin.";
    } else {
        try {
            $conn->begin_transaction();

            // Hazır statement’lar (DÜZELTİLEN KISIM: depo yerine depo_id kullanıldı)
            $srcSel = $conn->prepare("SELECT id, ad, kategori_id, stok, depo_id, barkod, alis_fiyati, satis_fiyati, birim, uyari_limiti FROM urunler WHERE id = ? FOR UPDATE");
            $srcUpd = $conn->prepare("UPDATE urunler SET stok = ?, updated_at = NOW() WHERE id = ?");

            // Hedef depoda aynı barkod ve depo_id ile kontrol
            $tgtSel = $conn->prepare("SELECT id, stok FROM urunler WHERE barkod = ? AND depo_id = ? LIMIT 1 FOR UPDATE");
            $tgtUpd = $conn->prepare("UPDATE urunler SET stok = ?, updated_at = NOW() WHERE id = ?");
            $tgtIns = $conn->prepare("INSERT INTO urunler (ad, barkod, alis_fiyati, satis_fiyati, birim, kategori_id, depo_id, stok, uyari_limiti, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

            while($item = $cart->fetch_assoc()){
                $urun_id = (int)$item["urun_id"];
                $miktar  = (int)$item["miktar"];
                if ($miktar < 1) $miktar = 1;

                $srcSel->bind_param("i", $urun_id);
                $srcSel->execute();
                $src = $srcSel->get_result()->fetch_assoc();

                if (!$src) throw new Exception("Ürün bulunamadı (ID: $urun_id).");

                // Güvenlik: ID bazlı depo kontrolü
                if ((int)$src["depo_id"] !== $kaynak_id) {
                    throw new Exception("Ürün seçilen kaynak depoda değil: ".h($src["ad"]));
                }

                $src_stok = (int)$src["stok"];
                if ($src_stok < $miktar) {
                    throw new Exception("Yetersiz stok: ".h($src["ad"])." (Mevcut: $src_stok, İstenen: $miktar)");
                }

                // 1. Kaynak depodan düş
                $kalan = $src_stok - $miktar;
                $srcUpd->bind_param("ii", $kalan, $urun_id);
                $srcUpd->execute();

                // 2. Hedef depoya ekle veya yeni aç
                $barkod = (string)$src["barkod"];
                $tgtSel->bind_param("si", $barkod, $hedef_id);
                $tgtSel->execute();
                $tgt = $tgtSel->get_result()->fetch_assoc();

                $eski_deger_hedef = 0;
                $yeni_deger_hedef = 0;

                if ($tgt) {
                    $eski_deger_hedef = (int)$tgt["stok"];
                    $yeni_deger_hedef = $eski_deger_hedef + $miktar;
                    $tgtUpd->bind_param("ii", $yeni_deger_hedef, $tgt["id"]);
                    $tgtUpd->execute();
                } else {
                    $yeni_deger_hedef = $miktar;
                    $tgtIns->bind_param("ssddsiiii", 
                        $src["ad"], $src["barkod"], $src["alis_fiyati"], 
                        $src["satis_fiyati"], $src["birim"], $src["kategori_id"], 
                        $hedef_id, $miktar, $src["uyari_limiti"]
                    );
                    $tgtIns->execute();
                }

                // 3. SENİN ÖZEL STOK_HAREKETLERİ TABLONA LOG YAZMA
                $stmt_log = $conn->prepare("INSERT INTO stok_hareketleri (urun_id, kullanici_id, islem_tipi, miktar_degisim, kaynak_depo, hedef_depo, aciklama, eski_deger, yeni_deger, tarih) VALUES (?, ?, 'TRANSFER', ?, ?, ?, ?, ?, ?, NOW())");
                $user_id = $_SESSION['user_id'] ?? 0;
                $aciklama = h($src["ad"]) . " transfer edildi.";
                $degisim = $miktar; 
                
                $stmt_log->bind_param("iiisssii", 
                    $urun_id, $user_id, $degisim, $kaynak_isim, 
                    $hedef_isim, $aciklama, $src_stok, $yeni_deger_hedef
                );
                $stmt_log->execute();
                $stmt_log->close();

                $ozet[] = ["ad" => $src["ad"], "miktar" => $miktar];
            }

            // Sepeti temizle
            $del = $conn->prepare("DELETE FROM transfer_cart WHERE session_id = ?");
            $del->bind_param("s", $session_id);
            $del->execute();
            $del->close();

            $srcSel->close(); $srcUpd->close();
            $tgtSel->close(); $tgtUpd->close(); $tgtIns->close();

            $conn->commit();
            $success = true;

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transfer Onay | AkıllıStok</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-100 text-slate-900 font-sans">
<?php include "menu.php"; ?>

<main id="main-content" class="mx-auto max-w-3xl px-4 py-10">
  <div class="rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
    <div class="bg-slate-900 p-8 text-white">
        <h1 class="text-2xl font-black italic uppercase tracking-tighter">Transfer Sonucu</h1>
        <div class="mt-4 flex items-center gap-3 text-sm font-bold text-slate-400">
            <span class="bg-slate-800 px-3 py-1 rounded-lg text-white"><?= h($kaynak_isim) ?></span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M14 5l7 7m0 0l-7 7m7-7H3" stroke-width="2"></path></svg>
            <span class="bg-indigo-600 px-3 py-1 rounded-lg text-white"><?= h($hedef_isim) ?></span>
        </div>
    </div>

    <div class="p-8">
        <?php if ($error): ?>
          <div class="rounded-2xl border-2 border-rose-100 bg-rose-50 p-6 text-rose-800">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                <span class="font-black uppercase text-sm">Hata Oluştu</span>
            </div>
            <p class="mt-2 font-medium"><?= h($error) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="rounded-2xl border-2 border-emerald-100 bg-emerald-50 p-6 text-emerald-800">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <span class="font-black uppercase text-sm">İşlem Başarılı</span>
            </div>
            <p class="mt-1 font-medium italic">Envanter güncellendi ve log kaydı oluşturuldu.</p>
          </div>

          <?php if (!empty($ozet)): ?>
            <div class="mt-8">
              <h2 class="text-xs font-black uppercase text-slate-400 tracking-widest mb-4 ml-1">Aktarılan Ürün Detayları</h2>
              <div class="space-y-3">
                <?php foreach($ozet as $x): ?>
                  <div class="flex justify-between items-center rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <span class="font-bold text-slate-800 italic"><?= h($x["ad"]) ?></span>
                    <span class="bg-slate-900 text-white px-3 py-1 rounded-xl text-xs font-black italic"><?= (int)$x["miktar"] ?> ADET</span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <div class="mt-10 flex flex-col gap-3">
          <a href="urun_transfer.php" class="w-full bg-slate-900 text-white py-4 rounded-2xl font-black uppercase tracking-widest text-center hover:bg-black transition shadow-xl shadow-slate-200">
            Transfer Ekranına Dön
          </a>
          <a href="dashboard.php" class="w-full bg-white border-2 border-slate-100 text-slate-400 py-4 rounded-2xl font-black uppercase tracking-widest text-center hover:bg-slate-50 transition">
            Dashboard
          </a>
        </div>
    </div>
  </div>
</main>
<?php include "footer.php"; ?>
</body>
</html>