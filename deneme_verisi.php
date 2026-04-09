<?php
// Hataları görmemizi sağlar
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "functions.php"; 

set_time_limit(0);

echo "<h2 style='font-family:sans-serif;'>🏬 Şube Depo Verisi Oluşturuluyor...</h2>";

// 1. Şube Depo var mı kontrol et, yoksa oluştur
$depo_ad = "Şube Depo";
$depo_kontrol = $conn->prepare("SELECT id FROM depolar WHERE isim = ?");
$depo_kontrol->bind_param("s", $depo_ad);
$depo_kontrol->execute();
$res = $depo_kontrol->get_result();

if ($res->num_rows > 0) {
    $depo_id = $res->fetch_assoc()['id'];
} else {
    $conn->query("INSERT INTO depolar (isim) VALUES ('$depo_ad')");
    $depo_id = $conn->insert_id;
    echo "ℹ️ '$depo_ad' mevcut değildi, yeni oluşturuldu (ID: $depo_id).<br>";
}

// 2. Kategori kontrolü
$kat_kontrol = $conn->query("SELECT id FROM kategoriler LIMIT 1");
if ($kat_kontrol->num_rows == 0) {
    die("<b style='color:red;'>HATA:</b> Önce en az 1 adet Kategori eklemiş olmalısın!");
}
$kat_id = $kat_kontrol->fetch_assoc()['id'];

$adet = 10000; 
$baslangic = microtime(true);

// Rastgele isim havuzu
$markalar = ['Sütaş', 'Ülker', 'Eti', 'Nestle', 'Pınar', 'Torku', 'Lipton', 'Coca Cola', 'Doğuş', 'Filiz'];
$urun_tipleri = ['Süt', 'Bisküvi', 'Çikolata', 'Yoğurt', 'Çay', 'Meyve Suyu', 'Peynir', 'Su', 'Makarna', 'Pirinç'];
$birimler = ['Adet', 'KG', 'Litre', 'Paket'];

$stmt = $conn->prepare("INSERT INTO urunler (barkod, ad, alis_fiyati, satis_fiyati, birim, kategori_id, depo_id, stok, uyari_limiti, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

for ($i = 0; $i < $adet; $i++) {
    // Şubedeki ürünler farklı barkodlara sahip olsun diye rastgelelik payını artırıyoruz
    $barkod = "868" . str_pad(rand(0, 9999999999), 10, "0", STR_PAD_LEFT);
    $ad = $markalar[array_rand($markalar)] . " " . $urun_tipleri[array_rand($urun_tipleri)] . " (Şube " . rand(1, 999) . ")";
    $alis = rand(10, 300) + (rand(0, 99) / 100);
    $satis = $alis * 1.35; 
    $birim = $birimler[array_rand($birimler)];
    $stok = rand(10, 200);
    $uyari = 5;

    $stmt->bind_param("ssddsiiii", $barkod, $ad, $alis, $satis, $birim, $kat_id, $depo_id, $stok, $uyari);
    $stmt->execute();
}

$bitis = microtime(true);
$sure = round($bitis - $baslangic, 2);

echo "<div style='font-family:sans-serif; padding:20px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:12px; color:#1e40af;'>";
echo "📦 <b>$adet</b> adet ürün <b>$depo_ad</b> bünyesine eklendi!<br>";
echo "⏱️ İşlem Süresi: <b>$sure</b> saniye.<br>";
echo "<br><a href='urunler.php?depo_id=$depo_id' style='color:#1d4ed8; font-weight:bold;'>Şube Depodaki Ürünleri Gör →</a>";
echo "</div>";
?>