<?php
require_once __DIR__ . '/log.php';
include "functions.php";
requireLogin();

if (session_status() === PHP_SESSION_NONE) session_start();
$session_id = session_id();

// ✅ AJAX yolları
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($basePath === '') $basePath = '/';
$cartUrl  = $basePath . "/urun_transfer_sepet_ekle.php";
$onayUrl  = $basePath . "/urun_transfer_onay.php";

// 1. SAYFALAMA AYARLARI
$limit = 12; // Her sayfada kaç ürün görünsün?
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Depoları ve Kategorileri çek
$depolar_rs = $conn->query("SELECT id, isim FROM depolar ORDER BY id ASC");
$depolar = [];
while($row = $depolar_rs->fetch_assoc()){ $depolar[] = $row; }

$kategoriler_rs = $conn->query("SELECT id, ad FROM kategoriler ORDER BY ad ASC");
$kategoriler = [];
while($row = $kategoriler_rs->fetch_assoc()){ $kategoriler[] = $row; }

$kategori_id     = (int)($_GET["kategori"] ?? 0);
$kaynak_depo_id  = (int)($_GET["kaynak"] ?? 0);
$hedef_depo_id   = (int)($_GET["hedef"] ?? 0);
$search          = trim($_GET["search"] ?? "");

// ✅ Kaynak depo varsayılan seçimi (Önceki mantık korundu)
if ($kaynak_depo_id === 0) {
    $st = $conn->prepare("SELECT id FROM depolar WHERE isim = ? LIMIT 1");
    $merkez = "Merkez Depo"; $st->bind_param("s", $merkez); $st->execute();
    $r = $st->get_result()->fetch_assoc(); $st->close();
    if ($r) { $kaynak_depo_id = (int)$r["id"]; } 
    else if (!empty($depolar)) { $kaynak_depo_id = (int)$depolar[0]["id"]; }
}

$kaynak_depo_isim = "";
if ($kaynak_depo_id) {
    $st2 = $conn->prepare("SELECT isim FROM depolar WHERE id = ? LIMIT 1");
    $st2->bind_param("i", $kaynak_depo_id);
    $st2->execute(); $r2 = $st2->get_result()->fetch_assoc(); $st2->close();
    if ($r2) $kaynak_depo_isim = $r2["isim"];
}

// 2. FİLTRELERE GÖRE ÜRÜNLERİ VE TOPLAM SAYIYI ÇEK
$urunler = null;
$totalRecords = 0;
if ($kaynak_depo_id > 0) {
    $where = "WHERE depo_id = ? AND stok > 0";
    $params = [$kaynak_depo_id];
    $types = "i";

    if ($kategori_id) { $where .= " AND kategori_id = ?"; $params[] = $kategori_id; $types .= "i"; }
    if ($search !== "") { $where .= " AND ad LIKE ?"; $params[] = "%".$search."%"; $types .= "s"; }

    // Toplam sayıyı bul
    $stmtCount = $conn->prepare("SELECT COUNT(*) as toplam FROM urunler $where");
    $stmtCount->bind_param($types, ...$params);
    $stmtCount->execute();
    $totalRecords = $stmtCount->get_result()->fetch_assoc()['toplam'];
    $stmtCount->close();

    // Ürünleri limitli çek
    $sql = "SELECT id, ad, stok FROM urunler $where ORDER BY ad ASC LIMIT ? OFFSET ?";
    $stmtU = $conn->prepare($sql);
    $paramsWithLimit = array_merge($params, [$limit, $offset]);
    $stmtU->bind_param($types . "ii", ...$paramsWithLimit);
    $stmtU->execute();
    $urunler = $stmtU->get_result();
    $stmtU->close();
}

$totalPages = ceil($totalRecords / $limit);

// Sepeti çek
$stmtC = $conn->prepare("SELECT tc.id, tc.miktar, u.ad FROM transfer_cart tc JOIN urunler u ON u.id = tc.urun_id WHERE tc.session_id = ? ORDER BY tc.id DESC");
$stmtC->bind_param("s", $session_id);
$stmtC->execute(); $sepet = $stmtC->get_result(); $stmtC->close();

// Sayfalama Link Fonksiyonu
function pagerUrl($p) {
    $params = $_GET;
    $params['page'] = $p;
    return "?" . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Depo Transfer</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .glass{-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);}
    .pagination-item:hover:not(.active) { transform: translateY(-2px); background-color: #f8fafc; }
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-100 text-slate-900">
<?php include "menu.php"; ?>

<main id="main-content" class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
  <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
    <div>
      <h1 class="text-2xl md:text-3xl font-semibold tracking-tight italic">Ürün Transfer Paneli</h1>
      <p class="mt-1 text-sm text-slate-600 font-medium italic">Kaynak: <span class="text-indigo-600 font-bold"><?= htmlspecialchars($kaynak_depo_isim ?: "-") ?></span> (Bulunan: <?= $totalRecords ?> ürün)</p>
    </div>
  </div>

  <section class="mt-6 rounded-2xl border border-slate-200/70 bg-white/70 glass shadow-sm">
    <form method="GET" class="p-4 sm:p-6 grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-end">
      <div class="lg:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1 ml-1">Kaynak Depo</label>
        <select name="kaynak" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-4 focus:ring-slate-900/10 transition font-semibold">
          <?php foreach ($depolar as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= ($kaynak_depo_id == (int)$d['id']) ? "selected" : "" ?>><?= htmlspecialchars($d['isim']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1 ml-1">Hedef Depo</label>
        <select name="hedef" id="target_warehouse_select" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-4 focus:ring-slate-900/10 transition font-semibold">
          <option value="">Hedef Seçiniz</option>
          <?php foreach ($depolar as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= ($hedef_depo_id == (int)$d['id']) ? "selected" : "" ?>><?= htmlspecialchars($d['isim']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1 ml-1">Kategori</label>
        <select name="kategori" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-4 focus:ring-slate-900/10 transition">
          <option value="">Tümü</option>
          <?php foreach ($kategoriler as $k): ?>
            <option value="<?= (int)$k['id'] ?>" <?= ($kategori_id == (int)$k['id']) ? "selected" : "" ?>><?= htmlspecialchars($k['ad']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1 ml-1">Ürün Ara</label>
        <input type="text" name="search" placeholder="İsimle ara..." value="<?= htmlspecialchars($search) ?>" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-4 focus:ring-slate-900/10 transition">
      </div>
    </form>
  </section>

  <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
    <section class="lg:col-span-8">
        <div class="rounded-2xl border border-slate-200/70 bg-white/70 glass shadow-sm overflow-hidden mb-6">
            <div class="p-4 sm:p-6 border-b border-slate-200/70 bg-slate-50/50">
                <h2 class="text-base font-bold text-slate-800 uppercase tracking-wider">Transfer İçin Ürün Seçin</h2>
            </div>
            <div class="p-4 sm:p-6">
                <?php if ($urunler && $urunler->num_rows > 0): ?>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <?php while ($u = $urunler->fetch_assoc()): ?>
                    <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm hover:border-indigo-200 transition">
                        <div class="font-bold text-slate-800 mb-1 truncate"><?= htmlspecialchars($u["ad"]) ?></div>
                        <div class="text-xs font-semibold text-slate-400 mb-4 uppercase">Mevcut: <span class="text-emerald-600"><?= (int)$u["stok"] ?></span></div>
                        <div class="flex items-center gap-2">
                            <input type="number" id="miktar_<?= (int)$u['id'] ?>" value="1" min="1" max="<?= (int)$u['stok'] ?>" class="w-16 rounded-xl border border-slate-200 px-2 py-2 text-xs font-bold outline-none focus:border-indigo-500 transition text-center">
                            <button type="button" onclick="sepeteEkle(<?= (int)$u['id'] ?>)" class="flex-1 rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-600 transition active:scale-95">Sepete Ekle</button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="py-10 text-center text-slate-400 italic font-medium">Bu kriterlerde ürün bulunamadı.</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="flex items-center justify-center gap-1.5 mb-8">
            <?php if ($page > 1): ?>
                <a href="<?= pagerUrl($page - 1) ?>" class="pagination-item flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"/></svg>
                </a>
            <?php endif; ?>

            <?php
            $range = 2;
            for ($i = 1; $i <= $totalPages; $i++):
                if ($i == 1 || $i == $totalPages || ($i >= $page - $range && $i <= $page + $range)): 
                    $active = ($i == $page) ? 'bg-slate-900 text-white shadow-lg active' : 'bg-white text-slate-600 border-slate-200';
            ?>
                    <a href="<?= pagerUrl($i) ?>" class="pagination-item flex h-10 w-10 items-center justify-center rounded-xl border text-sm font-bold shadow-sm transition <?= $active ?>">
                        <?= $i ?>
                    </a>
                <?php elseif ($i == $page - $range - 1 || $i == $page + $range + 1): ?>
                    <span class="px-1 text-slate-300">...</span>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= pagerUrl($page + 1) ?>" class="pagination-item flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7"/></svg>
                </a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>

    <aside class="lg:col-span-4 rounded-2xl border border-slate-200/70 bg-white/70 glass shadow-sm overflow-hidden h-fit sticky top-8">
      <div class="p-4 sm:p-6 border-b border-slate-200/70 bg-slate-900 text-white">
        <h2 class="text-sm font-bold uppercase tracking-widest flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            Transfer Sepeti
        </h2>
      </div>
      <div class="p-4 sm:p-6" id="sepet_icerik">
        <?php if ($sepet->num_rows == 0): ?>
          <p class="text-sm text-slate-500 italic text-center py-4">Sepetiniz henüz boş.</p>
        <?php else: ?>
          <div class="space-y-3">
            <?php while($s = $sepet->fetch_assoc()): ?>
              <div class="rounded-xl border border-slate-100 bg-white/80 p-3 shadow-sm flex justify-between items-center">
                <div>
                    <div class="text-xs font-bold text-slate-800"><?= htmlspecialchars($s['ad']) ?></div>
                    <div class="text-[10px] font-bold text-indigo-500 uppercase"><?= (int)$s['miktar'] ?> ADET</div>
                </div>
              </div>
            <?php endwhile; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="p-4 sm:p-6 border-t border-slate-200/70 bg-slate-50/50">
        <form method="POST" action="urun_transfer_onay.php" onsubmit="return onayKontrol()">
          <input type="hidden" name="kaynak" id="final_kaynak" value="<?= (int)$kaynak_depo_id ?>">
          <input type="hidden" name="hedef" id="final_hedef" value="<?= (int)$hedef_depo_id ?>">
          
          <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-4 text-sm font-black text-white shadow-xl shadow-emerald-100 hover:bg-emerald-700 transition active:scale-95 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            ONAYLA VE BAŞLAT
          </button>
        </form>
      </div>
    </aside>
  </div>
</main>

<script>
function onayKontrol() {
    const hedef = document.getElementById('target_warehouse_select').value;
    document.getElementById('final_hedef').value = hedef;
    
    if(!document.getElementById('final_kaynak').value || !hedef) {
        alert("⚠️ Lütfen Kaynak ve Hedef depoları seçiniz!");
        return false;
    }
    
    if(document.getElementById('final_kaynak').value == hedef) {
        alert("❌ Kaynak ve Hedef depo aynı olamaz!");
        return false;
    }
    return true;
}

const CART_URL = <?= json_encode($cartUrl) ?>;
function sepeteEkle(urun_id) {
    const miktar = document.getElementById("miktar_" + urun_id).value;
    const xhr = new XMLHttpRequest();
    xhr.open("POST", CART_URL, true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function() {
        if (xhr.status === 200) { document.getElementById("sepet_icerik").innerHTML = xhr.responseText; }
    };
    xhr.send("urun_id=" + encodeURIComponent(urun_id) + "&miktar=" + encodeURIComponent(miktar));
}
</script>
</body>
<?php include "footer.php"; ?>
</html>