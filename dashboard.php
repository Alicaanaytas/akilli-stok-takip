<?php
require_once __DIR__ . '/log.php';
require_once "functions.php";
requireLogin();
// 7 günden eski kayıtları otomatik temizle
stokHareketTemizle($conn);

// Rapor butonuna basıldıysa CSV çıktısı ver
if (isset($_POST['export_dashboard'])) {
    exportMovementsCSV($conn);
}
/**
 * 7 GÜNLÜK KAYIT POLİTİKASI
 */
$conn->query("DELETE FROM stok_hareketleri WHERE tarih < DATE_SUB(NOW(), INTERVAL 7 DAY)");

// 1. İstatistikler
$toplam_urun = $conn->query("SELECT SUM(stok) as cnt FROM urunler")->fetch_assoc()['cnt'] ?? 0;
$toplam_user = $conn->query("SELECT COUNT(*) as cnt FROM kullanicilar")->fetch_assoc()['cnt'] ?? 0;

// 2. Filtreler
$q = $_GET['q'] ?? '';
$islem_filtre = $_GET['tip'] ?? '';
$gun_filtre = $_GET['gun'] ?? ''; 

// 3. Sayfalama
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// 4. Dinamik Sorgu
$where = ["sh.tarih >= DATE_SUB(NOW(), INTERVAL 7 DAY)"];
$params = [];
$types = "";

if(!empty($q)){
    $where[] = "(u.ad LIKE ? OR sh.aciklama LIKE ? OR sh.urun_ad LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $types .= "sss";
}
if(!empty($islem_filtre)){
    $where[] = "sh.islem_tipi = ?";
    $params[] = $islem_filtre; $types .= "s";
}

if($gun_filtre == 'bugun') {
    $where[] = "DATE(sh.tarih) = CURDATE()";
} elseif($gun_filtre == 'dun') {
    $where[] = "DATE(sh.tarih) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif(!empty($gun_filtre)) {
    $where[] = "DATE(sh.tarih) = ?";
    $params[] = $gun_filtre; $types .= "s";
}

$where_sql = implode(" AND ", $where);

// Toplam Kayıt Sayısı
$c_stmt = $conn->prepare("SELECT COUNT(*) as total FROM stok_hareketleri sh LEFT JOIN urunler u ON sh.urun_id = u.id WHERE $where_sql");
if(!empty($types)) { $c_stmt->bind_param($types, ...$params); }
$c_stmt->execute();
$total_rows = $c_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

// 5. ANA SORGU
$sql = "SELECT sh.*, u.ad as urun_adi, us.kullanici_adi as kullanici_ismi,
        DATE_FORMAT(sh.tarih, '%d.%m.%Y %H:%i') as formatli_tarih
        FROM stok_hareketleri sh
        LEFT JOIN urunler u ON sh.urun_id = u.id
        LEFT JOIN kullanicilar us ON sh.kullanici_id = us.id
        WHERE $where_sql
        ORDER BY sh.id DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types . "ii", ...array_merge($params, [$limit, $offset]));
$stmt->execute();
$hareketler = $stmt->get_result();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Akıllı Stok</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass { backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }
        .modal { transition: opacity 0.25s ease; }
        body.modal-active { overflow: hidden; }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 font-sans p-4 md:p-8">
    <?php include "menu.php"; ?>

    <main id="main-content" class="max-w-5xl mx-auto mt-6">

        <div class="flex justify-between items-center mb-6">
   
  
</div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="bg-slate-900 rounded-[2rem] p-6 text-white shadow-xl flex justify-between items-center">
                <div>
                    <p class="text-[9px] font-black opacity-50 uppercase tracking-widest mb-1">Envanter</p>
                    <h2 class="text-3xl font-black italic"><?= number_format($toplam_urun) ?></h2>
                </div>
                <div class="bg-white/10 p-3 rounded-2xl">📦</div>
            </div>
            <div class="bg-indigo-600 rounded-[2rem] p-6 text-white shadow-xl flex justify-between items-center">
                <div>
                    <p class="text-[9px] font-black opacity-50 uppercase tracking-widest mb-1">Yetkililer</p>
                    <h2 class="text-3xl font-black italic"><?= $toplam_user ?></h2>
                </div>
                <div class="bg-white/10 p-3 rounded-2xl">👤</div>
            </div>
        </div>

        <div class="bg-white rounded-[2rem] p-5 mb-6 border border-slate-100 shadow-sm">
            <form method="get" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="text-[9px] font-black text-slate-400 uppercase mb-1.5 block tracking-widest">Tarih</label>
                    <div class="flex gap-2">
                        <select name="gun" onchange="checkCustomDate(this)" class="w-full bg-slate-50 border-none rounded-xl px-3 py-2.5 text-xs font-bold ring-1 ring-slate-100">
                            <option value="">Son 7 Gün</option>
                            <option value="bugun" <?= $gun_filtre == 'bugun' ? 'selected' : '' ?>>Bugün</option>
                            <option value="dun" <?= $gun_filtre == 'dun' ? 'selected' : '' ?>>Dün</option>
                            <option value="custom" <?= (!in_array($gun_filtre, ['', 'bugun', 'dun']) && !empty($gun_filtre)) ? 'selected' : '' ?>>Takvim</option>
                        </select>
                        <input type="date" id="customDate" class="hidden bg-slate-50 border-none rounded-xl px-3 py-2.5 text-xs font-bold ring-1 ring-slate-100">
                    
                    </div>
                </div>
                <div>
                    <label class="text-[9px] font-black text-slate-400 uppercase mb-1.5 block tracking-widest">İşlem</label>
                    <select name="tip" class="w-full bg-slate-50 border-none rounded-xl px-3 py-2.5 text-xs font-bold ring-1 ring-slate-100">
                        <option value="">Tümü</option>
                        <option value="GIRIS" <?= $islem_filtre == 'GIRIS' ? 'selected' : '' ?>>GİRİŞ</option>
                        <option value="CIKIS" <?= $islem_filtre == 'CIKIS' ? 'selected' : '' ?>>ÇIKIŞ</option>
                        <option value="TRANSFER" <?= $islem_filtre == 'TRANSFER' ? 'selected' : '' ?>>TRANSFER</option>
                        <option value="SILME" <?= $islem_filtre == 'SILME' ? 'selected' : '' ?>>SİLME</option>
                    </select>
                </div>
                <div>
                    <label class="text-[9px] font-black text-slate-400 uppercase mb-1.5 block tracking-widest">Ara</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Ürün..." class="w-full bg-slate-50 border-none rounded-xl px-3 py-2.5 text-xs font-bold ring-1 ring-slate-100">
                </div>
                <button type="submit" class="bg-slate-900 text-white py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-black transition-all">Listele</button>
            </form>
        </div>
<div class="mb-4" style="text-align: -webkit-right;">
                          <form method="post">
        <button type="submit" name="export_dashboard" class="bg-emerald-50 text-emerald-600 px-5 py-2.5 rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-emerald-600 hover:text-white transition-all shadow-sm border border-emerald-100 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M16 10l-4 4m0 0l-4-4m4 4V4"></path></svg>
            Rapor İndir
        </button>
    </form>
                    </div>
        <div class="bg-white rounded-[2rem] border border-slate-100 shadow-lg overflow-hidden mb-6">
            <table class="w-full text-left">
                <thead class="bg-slate-900 text-white">
                    <tr>
                        <th class="px-4 py-4 text-[9px] font-black uppercase tracking-widest text-center">TİP</th>
                        <th class="px-4 py-4 text-[9px] font-black uppercase tracking-widest">ÜRÜN / VARLIK</th>
                        <th class="px-4 py-4 text-[9px] font-black uppercase tracking-widest text-center">İŞLEM</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php while($h = $hareketler->fetch_assoc()): 
                        $isSilme = ($h['islem_tipi'] == 'SILME');
                        $badge = match($h['islem_tipi']) {
                            'GIRIS' => 'bg-emerald-50 text-emerald-600',
                            'CIKIS' => 'bg-rose-50 text-rose-600',
                            'TRANSFER' => 'bg-indigo-50 text-indigo-600',
                            'SILME' => 'bg-slate-900 text-white',
                            default => 'bg-slate-100 text-slate-500'
                        };
                    ?>
                    <tr class="hover:bg-slate-50 transition group">
                        <td class="px-4 py-4 text-center">
                            <span class="px-2 py-1 rounded-lg text-[9px] font-black <?= $badge ?>"><?= $h['islem_tipi'] ?></span>
                        </td>
                        <td class="px-4 py-4">
                            <div class="font-bold text-xs <?= $isSilme ? 'text-slate-400 italic' : 'text-slate-800' ?>">
                                <?php echo htmlspecialchars(!empty($h['urun_adi']) ? $h['urun_adi'] : ($h['urun_ad'] ?: 'Silinen Ürün')); ?>
                            </div>
                            <div class="text-[8px] text-slate-400 font-bold uppercase tracking-tight">ID: #<?= $h['urun_id'] ?></div>
                        </td>
                        <td class="px-4 py-4 text-center">
                            <button onclick="showDetail('<?= $h['islem_tipi'] ?>', '<?= htmlspecialchars(!empty($h['urun_adi']) ? $h['urun_adi'] : ($h['urun_ad'] ?: 'Bilinmeyen')) ?>', '<?= htmlspecialchars($h['kaynak_depo']) ?>', '<?= htmlspecialchars($h['hedef_depo']) ?>', '<?= htmlspecialchars($h['aciklama']) ?>', '<?= $h['eski_deger'] ?>', '<?= $h['yeni_deger'] ?>', '<?= $h['formatli_tarih'] ?>', '<?= htmlspecialchars($h['kullanici_ismi'] ?: 'Sistem') ?>', '<?= $h['miktar_degisim'] ?>')" class="p-1.5 rounded-lg bg-slate-50 text-slate-400 hover:bg-slate-900 hover:text-white transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="detailModal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center z-50">
        <div class="modal-overlay absolute w-full h-full bg-slate-900/60 glass" onclick="toggleModal()"></div>
        <div class="modal-container bg-white w-11/12 md:max-w-md mx-auto rounded-[2.5rem] shadow-2xl z-50 border border-slate-100 overflow-hidden">
            <div class="p-8">
                <div class="flex justify-between items-center mb-6">
                    <p class="text-xl font-black italic uppercase text-slate-900" id="m-title"></p>
                    <button onclick="toggleModal()" class="text-slate-400 hover:text-slate-900"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                </div>
                
                <div class="space-y-4">
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[8px] font-black text-slate-400 uppercase mb-1">Ürün / Zaman</p>
                        <p class="text-sm font-bold text-slate-800" id="m-product"></p>
                        <p class="text-[10px] font-mono font-bold text-indigo-600 mt-1" id="m-date"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="text-[8px] font-black text-slate-400 uppercase mb-1">Değişim</p>
                            <p class="text-sm font-black italic" id="m-degisim"></p>
                        </div>
                        <div class="bg-slate-900 p-4 rounded-2xl">
                            <p class="text-[8px] font-black text-slate-400 uppercase mb-1 text-white/50">Yetkili</p>
                            <p class="text-sm font-black text-white italic" id="m-user"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 text-center">
                            <p class="text-[8px] font-black text-slate-400 uppercase mb-1">Önceki</p>
                            <p class="text-xs font-black text-rose-600" id="m-eski"></p>
                        </div>
                        <div class="bg-emerald-50 p-4 rounded-2xl border border-emerald-100 text-center">
                            <p class="text-[8px] font-black text-emerald-400 uppercase mb-1">Sonraki</p>
                            <p class="text-xs font-black text-emerald-600" id="m-yeni"></p>
                        </div>
                    </div>

                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-[8px] font-black text-slate-400 uppercase mb-1">İşlem Notu</p>
                        <p class="text-xs font-bold text-slate-600 italic" id="m-note"></p>
                    </div>
                </div>
                <button onclick="toggleModal()" class="w-full bg-slate-900 text-white py-4 rounded-2xl font-black uppercase tracking-widest mt-6 hover:bg-black transition-all">Kapat</button>
            </div>
        </div>
    </div>

    <script>
    function checkCustomDate(select) {
        const customDateInput = document.getElementById('customDate');
        if(select.value === 'custom') {
            customDateInput.classList.remove('hidden');
            customDateInput.name = 'gun'; select.name = '';
        } else {
            customDateInput.classList.add('hidden');
            customDateInput.name = 'custom_date'; select.name = 'gun';
        }
    }
    
    function showDetail(tip, urun, kaynak, hedef, not, eski, yeni, tarih, user, degisim) {
        document.getElementById('m-title').innerText = tip + " Detayı";
        document.getElementById('m-product').innerText = urun;
        document.getElementById('m-eski').innerText = eski;
        document.getElementById('m-yeni').innerText = yeni;
        document.getElementById('m-user').innerText = user;
        document.getElementById('m-date').innerText = "🗓 " + tarih;
        
        let degisimEl = document.getElementById('m-degisim');
        if(tip === 'SILME') {
            degisimEl.innerText = "-" + eski;
            degisimEl.className = "text-sm font-black italic text-rose-600";
        } else {
            degisimEl.innerText = (degisim > 0 ? "+" : "") + degisim;
            degisimEl.className = "text-sm font-black italic " + (degisim > 0 ? "text-emerald-600" : "text-rose-600");
        }

        let detayNotu = not;
        if(kaynak && hedef) { detayNotu = kaynak + " ➔ " + hedef + " | " + not; }
        document.getElementById('m-note').innerText = detayNotu || 'Açıklama girilmemiş.';
        toggleModal();
    }
    function toggleModal() {
        const modal = document.querySelector('#detailModal');
        modal.classList.toggle('opacity-0');
        modal.classList.toggle('pointer-events-none');
        document.body.classList.toggle('modal-active');
    }
    </script>
    <?php include "footer.php"; ?>
</body>
</html>