<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();

// 1. SAYFALAMA AYARLARI
$limit = 20; 
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Export CSV
if(isset($_GET['export']) && $_GET['export'] === 'csv'){
    logAction($conn, $_SESSION['user_id'], 'export', null, null, 'exported products csv');
    exportProductsCSV($conn);
}

// 2. FİLTRELEME MANTIĞI
$where = [];
$params = [];
$types = "";

if(!empty($_GET['q'])){
    $where[] = "(u.ad LIKE ? OR u.barkod LIKE ?)";
    $params[] = "%".$_GET['q']."%";
    $params[] = "%".$_GET['q']."%";
    $types .= "ss";
}
if(!empty($_GET['kategori_id'])){
    $where[] = "u.kategori_id = ?";
    $params[] = $_GET['kategori_id'];
    $types .= "i";
}
// YENİ: Depo Filtresi
if(!empty($_GET['depo_id'])){
    $where[] = "u.depo_id = ?";
    $params[] = $_GET['depo_id'];
    $types .= "i";
}

$whereSql = count($where) > 0 ? " WHERE " . implode(" AND ", $where) : "";

// 3. TOPLAM ÜRÜN SAYISI
$countSql = "SELECT COUNT(*) as toplam FROM urunler u" . $whereSql;
$stmtCount = $conn->prepare($countSql);
if(!empty($types)) { $stmtCount->bind_param($types, ...$params); }
$stmtCount->execute();
$totalRecords = $stmtCount->get_result()->fetch_assoc()['toplam'];
$totalPages = ceil($totalRecords / $limit);

// 4. VERİLERİ ÇEK
$sql = "SELECT u.*, k.ad as kategori, d.isim as depo_adi 
        FROM urunler u 
        LEFT JOIN kategoriler k ON u.kategori_id = k.id 
        LEFT JOIN depolar d ON u.depo_id = d.id" . $whereSql . " ORDER BY u.id DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$typesWithLimit = $types . "ii";
$paramsWithLimit = array_merge($params, [$limit, $offset]);
$stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
$stmt->execute();
$urunler = $stmt->get_result();

// Filtre seçenekleri için verileri çek
$kats = $conn->query("SELECT * FROM kategoriler ORDER BY ad ASC");
$depolar = $conn->query("SELECT * FROM depolar ORDER BY isim ASC");

function pagerUrl($p) {
    $params = $_GET;
    $params['page'] = $p;
    return "?" . http_build_query($params);
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ürün Yönetimi</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .glass { -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }
    .pagination-item { transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); }
    .pagination-item:hover:not(.active) { transform: translateY(-2px); background-color: #f1f5f9; }
  </style>
</head>

<body class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-100 text-slate-900">
<?php include "menu.php"; ?>

<main id="main-content" class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
  <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
    <div>
      <h1 class="text-2xl md:text-3xl font-semibold tracking-tight italic text-slate-800">Ürün Envanteri</h1>
      <p class="mt-1 text-sm text-slate-500 font-medium">Toplam <span class="text-indigo-600 font-bold"><?= number_format($totalRecords) ?></span> kayıt listeleniyor.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="urun_ekle.php" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-200 hover:bg-indigo-700 transition active:scale-95">
        + Yeni Ürün
      </a>
      <a href="?export=csv" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
        CSV Dışa Aktar
      </a>
    </div>
  </div>

  <section class="mt-6 rounded-2xl border border-slate-200/70 bg-white/70 glass shadow-sm overflow-hidden">
    <form method="get" class="p-4 sm:p-6 grid grid-cols-1 gap-4 md:grid-cols-4 lg:grid-cols-12 items-end">
      
      <div class="lg:col-span-4">
        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Ürün / Barkod Ara</label>
        <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
               placeholder="İsim veya barkod..."
               class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-400 transition">
      </div>

      <div class="lg:col-span-3">
        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Kategori</label>
        <select name="kategori_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 transition">
          <option value="">Tüm Kategoriler</option>
          <?php while($k = $kats->fetch_assoc()): ?>
            <option value="<?= $k['id'] ?>" <?= (($_GET['kategori_id'] ?? '') == $k['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($k['ad']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="lg:col-span-3">
        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Depo Konumu</label>
        <select name="depo_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-4 focus:ring-indigo-500/10 transition">
          <option value="">Tüm Depolar</option>
          <?php while($d = $depolar->fetch_assoc()): ?>
            <option value="<?= $d['id'] ?>" <?= (($_GET['depo_id'] ?? '') == $d['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($d['isim']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="lg:col-span-2 flex gap-2">
        <button type="submit" class="flex-1 bg-slate-900 text-white rounded-xl px-4 py-2.5 text-sm font-bold hover:bg-slate-800 transition shadow-md">
          Uygula
        </button>
        <a href="urunler.php" class="flex-1 inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-sm font-medium text-slate-500 hover:bg-slate-50 transition">
           Sıfırla
        </a>
      </div>

    </form>
  </section>

  <section class="mt-6 rounded-3xl border border-slate-200/70 bg-white/70 glass shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50/50 text-slate-500 border-b border-slate-100">
          <tr>
            <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[10px]">Bilgiler</th>
            <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[10px]">Kategori</th>
            <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[10px]">Stok Durumu</th>
            <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[10px]">Depo</th>
            <th class="px-6 py-4 text-right font-bold uppercase tracking-wider text-[10px]">Aksiyon</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php if($urunler->num_rows > 0): ?>
            <?php while($u = $urunler->fetch_assoc()): ?>
              <tr class="hover:bg-white/80 transition group">
                <td class="px-6 py-4">
                    <div class="font-bold text-slate-800 group-hover:text-indigo-600 transition"><?= htmlspecialchars($u['ad']) ?></div>
                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">#<?= $u['id'] ?> | Barkod: <?= htmlspecialchars($u['barkod'] ?: '---') ?></div>
                </td>
                <td class="px-6 py-4">
                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                        <?= htmlspecialchars($u['kategori'] ?? 'Genel') ?>
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-col">
                        <span class="text-sm <?= ($u['stok'] <= ($u['uyari_limiti'] ?? 5)) ? 'text-red-600 font-black italic' : 'text-slate-700 font-bold' ?>">
                            <?= number_format($u['stok']) ?> <?= htmlspecialchars($u['birim']) ?>
                        </span>
                        <?php if($u['stok'] <= ($u['uyari_limiti'] ?? 5)): ?>
                            <span class="text-[9px] text-red-400 font-bold">⚠️ Kritik Seviye!</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-1.5 text-slate-500 font-medium">
                        <div class="w-2 h-2 rounded-full bg-indigo-400"></div>
                        <?= htmlspecialchars($u['depo_adi'] ?? 'Atanmamış') ?>
                    </div>
                </td>
                <td class="px-6 py-4 text-right whitespace-nowrap">
                  <a href="urun_guncelle.php?id=<?= $u['id'] ?>" class="text-slate-400 hover:text-indigo-600 p-2 transition"><span class="font-bold">Düzenle</span></a>
                  <a href="urun_sil.php?id=<?= $u['id'] ?>" onclick="return confirm('Bu ürünü silmek istediğinizden emin misiniz?')" class="text-slate-400 hover:text-red-600 p-2 transition ml-1"><span class="font-bold">Sil</span></a>
                </td>
              </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400 italic font-medium">Kriterlere uygun ürün bulunamadı.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($totalPages > 1): ?>
  <nav class="mt-10 flex items-center justify-center gap-1.5">
    <?php if ($page > 1): ?>
        <a href="<?= pagerUrl($page - 1) ?>" class="pagination-item flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"/></svg>
        </a>
    <?php endif; ?>

    <?php
    $range = 2;
    for ($i = 1; $i <= $totalPages; $i++):
        if ($i == 1 || $i == $totalPages || ($i >= $page - $range && $i <= $page + $range)): 
            $active = ($i == $page) ? 'bg-indigo-600 text-white shadow-lg active ring-2 ring-indigo-200' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300';
    ?>
            <a href="<?= pagerUrl($i) ?>" class="pagination-item flex h-10 w-10 items-center justify-center rounded-xl border text-sm font-bold <?= $active ?>">
                <?= $i ?>
            </a>
        <?php elseif ($i == $page - $range - 1 || $i == $page + $range + 1): ?>
            <span class="px-1 text-slate-300">...</span>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="<?= pagerUrl($page + 1) ?>" class="pagination-item flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7"/></svg>
        </a>
    <?php endif; ?>
  </nav>
  <?php endif; ?>
</main>
<?php include "footer.php"; ?>

</body>
</html>