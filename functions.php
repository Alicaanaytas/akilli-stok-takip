<?php
require_once __DIR__ . "/log.php";
require_once "db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

/* ===============================
   GİRİŞ / YETKİ KONTROLLERİ
================================ */

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function isAdmin() {
    return (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin');
}

/* ===============================
   LOG KAYDI (DB + DOSYA)
================================ */

function logAction($conn, $kullanici, $islem_tipi, $islem_detay, $durum = 'BASARILI', $hata_mesaji = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';

    $stmt = $conn->prepare("INSERT INTO sistem_loglari (kullanici, islem_tipi, islem_detay, durum, hata_mesaji, ip_adresi, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");

    if ($stmt) {
        $stmt->bind_param("ssssss", $kullanici, $islem_tipi, $islem_detay, $durum, $hata_mesaji, $ip);
        $stmt->execute();
        $stmt->close();
    }

    if (function_exists('writeFileLog')) {
        writeFileLog($kullanici, $islem_tipi, $islem_detay, $durum, $hata_mesaji);
    }
}

/* ===============================
   CSV DIŞA AKTARMA - ÜRÜNLER
================================ */

function exportProductsCSV($conn) {
    $query = "SELECT u.barkod, u.ad, k.ad as kategori, u.stok, d.isim as depo_adi, u.created_at 
              FROM urunler u 
              LEFT JOIN kategoriler k ON u.kategori_id = k.id 
              LEFT JOIN depolar d ON u.depo_id = d.id 
              ORDER BY u.ad ASC";
              
    $result = $conn->query($query);
    if (!$result) die("Veritabanı Hatası: " . $conn->error);

    $filename = "urun_stok_listesi_" . date('d-m-Y') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, array('BARKOD NO', 'ÜRÜN ADI', 'KATEGORİ', 'STOK MİKTARI', 'DEPO KONUMU', 'KAYIT TARİHİ'), ';');

    while ($row = $result->fetch_assoc()) {
        fputcsv($output, array("\t" . $row['barkod'], $row['ad'], $row['kategori'] ?? 'Genel', $row['stok'], $row['depo_adi'] ?? 'Merkez Depo', $row['created_at']), ';');
    }
    fclose($output);
    exit;
}

/* ===============================
   CSV DIŞA AKTARMA - DASHBOARD (Düzeltildi)
================================ */

function exportMovementsCSV($conn) {
    $filename = 'stok_hareket_raporu_'.date('d-m-Y').'.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($output, ['İŞLEM TİPİ', 'ÜRÜN ADI', 'MİKTAR', 'KAYNAK DEPO', 'HEDEF DEPO', 'SORUMLU', 'TARİH'], ';');

    // LEFT JOIN kullanarak silinen ürünleri de kapsıyoruz
    $sql = "SELECT sh.*, u.ad as urun_adi_canli, k.kullanici_adi 
            FROM stok_hareketleri sh 
            LEFT JOIN urunler u ON sh.urun_id = u.id 
            LEFT JOIN kullanicilar k ON sh.kullanici_id = k.id 
            WHERE sh.tarih >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY sh.tarih DESC";
            
    $res = $conn->query($sql);

    while($row = $res->fetch_assoc()) {
        // Dashboard ile aynı mantık: Canlı isim yoksa mühürlü isim (urun_ad)
        $urun_ismi = !empty($row['urun_adi_canli']) ? $row['urun_adi_canli'] : ($row['urun_ad'] ?: $row['aciklama']);
        
        fputcsv($output, [
            $row['islem_tipi'], 
            $urun_ismi, 
            $row['miktar_degisim'], 
            $row['kaynak_depo'] ?: '-', 
            $row['hedef_depo'] ?: '-', 
            $row['kullanici_adi'] ?: 'Sistem', 
            $row['tarih']
        ], ';');
    }
    fclose($output);
    exit;
}

/* ===============================
   DİĞER ARAÇLAR
================================ */

function esc($v) {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function stokHareketTemizle($conn) {
    $conn->query("DELETE FROM stok_hareketleri WHERE tarih < DATE_SUB(NOW(), INTERVAL 7 DAY)");
}