<?php
$rol = $_SESSION['rol'] ?? 'personel';
$ad  = $_SESSION['kullanici_adi'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);

if (!function_exists('isActive')) {
    function isActive($page, $current_page) {
        return $page === $current_page ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
    }
}
?>

<style>
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<header class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-slate-200">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="h-16 flex items-center justify-between gap-4">
      
      <div class="flex-shrink-0">
        <a href="dashboard.php" class="flex items-center gap-2 group">
          <div class="h-10 w-10 rounded-xl bg-slate-900 flex items-center justify-center shadow-lg shadow-slate-900/20 group-hover:scale-105 transition-transform">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <span class="text-xl font-bold tracking-tight text-slate-900 hidden sm:block">Akıllı<span class="text-slate-500">Stok</span></span>
        </a>
      </div>

      <nav class="flex items-center bg-slate-100/50 p-1 rounded-2xl border border-slate-200 overflow-x-auto no-scrollbar">
        <div class="flex items-center whitespace-nowrap">
            <a href="dashboard.php" class="px-3 py-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all <?= isActive('dashboard.php', $current_page) ?>">
              Depo Hareketleri
            </a>
            <a href="urunler.php" class="px-3 py-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all <?= isActive('urunler.php', $current_page) ?>">
              Ürünler
            </a>
            <a href="urun_transfer.php" class="px-3 py-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all <?= isActive('urun_transfer.php', $current_page) ?>">
              Transfer
            </a>
            <?php if ($rol === 'admin'): ?>
              <a href="kullanicilar.php" class="px-3 py-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all <?= isActive('kullanicilar.php', $current_page) ?>">
                Kullanıcılar
              </a>
              <a href="ayarlar.php" class="px-3 py-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all <?= isActive('ayarlar.php', $current_page) ?>">
                Ayarlar
              </a>
            <?php endif; ?>
        </div>
      </nav>

      <div class="flex items-center gap-2 flex-shrink-0">
        <a href="urun_ekle.php" class="flex items-center gap-2 bg-slate-900 text-white px-3 py-2 sm:px-4 rounded-xl text-sm font-bold hover:bg-slate-800 transition shadow-md shadow-slate-900/10">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          <span class="hidden lg:inline">Yeni Ürün</span>
        </a>

        <div class="h-8 w-[1px] bg-slate-200 mx-1 hidden lg:block"></div>

        <div class="flex items-center gap-3">
          <div class="text-right hidden xl:block">
            <p class="text-sm font-bold text-slate-900 leading-none"><?= htmlspecialchars($ad) ?></p>
            <p class="text-[10px] font-medium text-slate-500 uppercase tracking-widest mt-1"><?= $rol ?></p>
          </div>
          <a href="logout.php" class="h-10 w-10 flex items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-100 hover:bg-rose-50 transition shadow-sm" title="Çıkış Yap">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
          </a>
        </div>
      </div>

    </div>
  </div>
</header>

