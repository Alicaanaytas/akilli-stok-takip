<?php
// Mevcut dosya loglama fonksiyonun (Aynen korundu)
function writeFileLog($kullanici, $islem_tipi, $islem_detay, $durum, $hata_mesaji = null) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) { mkdir($logDir, 0777, true); }
    $logFile = $logDir . '/' . date('Y-m-d') . '.log';

    $satir  = "Saat: " . date('H:i:s') . PHP_EOL;
    $satir .= "Kullanıcı: " . $kullanici . PHP_EOL;
    $satir .= "İşlem: " . $islem_tipi . PHP_EOL;
    $satir .= "Detay: " . $islem_detay . PHP_EOL;
    $satir .= "Durum: " . $durum . PHP_EOL;
    if ($hata_mesaji) { $satir .= "Hata: " . $hata_mesaji . PHP_EOL; }
    $satir .= str_repeat("-", 40) . PHP_EOL;

    file_put_contents($logFile, $satir, FILE_APPEND);
}

// YENİ: Dashboard için Veritabanı Loglama Fonksiyonu
function hareketKaydet($conn, $urun_id, $islem_tipi, $miktar_degisim, $kaynak = '', $hedef = '', $aciklama = '', $eski = 0, $yeni = 0) {
    // Ürünün o anki ismini veritabanından bulalım
    $st = $conn->prepare("SELECT ad FROM urunler WHERE id = ?");
    $st->bind_param("i", $urun_id);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $urun_ismi = $res['ad'] ?? 'Bilinmeyen Ürün'; // Ürün ismini yakaladık

    // Veritabanına urun_ad sütunu ile beraber kaydediyoruz
    $ins = $conn->prepare("INSERT INTO stok_hareketleri 
        (urun_id, urun_ad, kullanici_id, islem_tipi, miktar_degisim, kaynak_depo, hedef_depo, aciklama, eski_deger, yeni_deger, tarih) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $user_id = $_SESSION['user_id'] ?? 0;
    $ins->bind_param("isisisssii", $urun_id, $urun_ismi, $user_id, $islem_tipi, $miktar_degisim, $kaynak, $hedef, $aciklama, $eski, $yeni);
    
    // Aynı zamanda metin dosyasına da yazalım
    writeFileLog($_SESSION['username'] ?? 'Sistem', $islem_tipi, "Ürün: $urun_ismi, Miktar: $miktar_degisim, Not: $aciklama", "Başarılı");

    return $ins->execute();
}