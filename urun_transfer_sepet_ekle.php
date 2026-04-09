<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

if (session_status() === PHP_SESSION_NONE) session_start();
$session_id = session_id();

header("Content-Type: text/html; charset=utf-8");

$urun_id = (int)($_POST["urun_id"] ?? 0);
$miktar  = (int)($_POST["miktar"] ?? 1);
if ($miktar < 1) $miktar = 1;

if ($urun_id <= 0) {
    http_response_code(400);
    echo "<div class='rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800'>Geçersiz ürün.</div>";
    exit;
}

// Ürünün stokunu kontrol et
$st = $conn->prepare("SELECT stok FROM urunler WHERE id = ? LIMIT 1");
$st->bind_param("i", $urun_id);
$st->execute();
$r = $st->get_result()->fetch_assoc();
$st->close();

if (!$r) {
    http_response_code(404);
    echo "<div class='rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800'>Ürün bulunamadı.</div>";
    exit;
}

$stok = (int)$r["stok"];
if ($stok <= 0) {
    echo "<div class='rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900'>Bu ürünün stoğu yok.</div>";
    exit;
}

// Sepette var mı?
$st2 = $conn->prepare("SELECT id, miktar FROM transfer_cart WHERE session_id = ? AND urun_id = ? LIMIT 1");
$st2->bind_param("si", $session_id, $urun_id);
$st2->execute();
$ex = $st2->get_result()->fetch_assoc();
$st2->close();

$uyari = "";
if ($ex) {
    $yeni = (int)$ex["miktar"] + $miktar;
    if ($yeni > $stok) {
        $yeni = $stok;
        $uyari = "Stok sınırı nedeniyle miktar {$stok} olarak ayarlandı.";
    }
    $up = $conn->prepare("UPDATE transfer_cart SET miktar = ? WHERE id = ?");
    $up->bind_param("ii", $yeni, $ex["id"]);
    $up->execute();
    $up->close();
} else {
    $ekle = $miktar;
    if ($ekle > $stok) {
        $ekle = $stok;
        $uyari = "Stok sınırı nedeniyle miktar {$stok} olarak ayarlandı.";
    }
    $ins = $conn->prepare("INSERT INTO transfer_cart (session_id, urun_id, miktar) VALUES (?, ?, ?)");
    $ins->bind_param("sii", $session_id, $urun_id, $ekle);
    $ins->execute();
    $ins->close();
}

// Güncel sepeti döndür
$st3 = $conn->prepare("
    SELECT tc.id, tc.miktar, u.ad
    FROM transfer_cart tc
    JOIN urunler u ON u.id = tc.urun_id
    WHERE tc.session_id = ?
    ORDER BY tc.id DESC
");
$st3->bind_param("s", $session_id);
$st3->execute();
$sepet = $st3->get_result();
$st3->close();

// Tailwind uyumlu HTML çıktı
if ($uyari) {
    echo "<div class='mb-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900'>".htmlspecialchars($uyari)."</div>";
}

if ($sepet->num_rows == 0) {
    echo "<div class='rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-700'>Sepet boş.</div>";
    exit;
}

echo "<div class='space-y-2'>";
while ($s = $sepet->fetch_assoc()) {
    echo "
    <div class='rounded-2xl border border-slate-200 bg-white/80 p-4'>
      <div class='text-sm font-medium text-slate-900'>".htmlspecialchars($s['ad'])."</div>
      <div class='mt-1 text-xs text-slate-600'>
        Miktar:
        <span class='inline-flex items-center rounded-full bg-slate-900/5 px-2.5 py-1 font-medium text-slate-800'>".(int)$s['miktar']." adet</span>
      </div>
    </div>";
}
echo "</div>";
