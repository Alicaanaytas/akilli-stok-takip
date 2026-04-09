<?php
require_once __DIR__ . '/log.php'; // Log fonksiyonu için şart
require_once "functions.php";
requireLogin();

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    // 1. SİLMEDEN ÖNCE ÜRÜN İSMİNİ AL (Dashboard'da görünmesi için)
    $stmt = $conn->prepare("SELECT ad, stok, depo_id FROM urunler WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $urun = $stmt->get_result()->fetch_assoc();

    if ($urun) {
        $urun_adi = $urun['ad'];
        $son_stok = $urun['stok'];
        $depo_id  = $urun['depo_id'];

        // 2. LOG KAYDI AT (Ürün silinmeden hemen önce ismi mühürle)
        // Parametreler: $conn, $urun_id, $islem_tipi, $miktar_degisim, $kaynak, $hedef, $aciklama, $eski, $yeni
        hareketKaydet($conn, $id, 'SILME', 0, '', '', "Ürün sistemden tamamen silindi: $urun_adi", $son_stok, 0);

        // 3. ŞİMDİ ÜRÜNÜ SİL
        $delete = $conn->prepare("DELETE FROM urunler WHERE id = ?");
        $delete->bind_param("i", $id);
        
        if ($delete->execute()) {
            // Başarılıysa listeye dön
            header("Location: urunler.php?msg=silindi");
            exit;
        }
    }
}

header("Location: urunler.php?error=bulunamadi");
exit;