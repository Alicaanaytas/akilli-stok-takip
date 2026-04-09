<script>
document.addEventListener('DOMContentLoaded', function() {
    const contentArea = document.getElementById('main-content');
    const links = document.querySelectorAll('nav a, .group, [data-ajax="true"]');

    // Menü aktiflik durumunu güncelleyen fonksiyon
    function updateActiveLink(targetHref) {
        document.querySelectorAll('nav a').forEach(link => {
            const linkHref = link.getAttribute('href');
            if (targetHref.includes(linkHref)) {
                link.classList.remove('text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
                link.classList.add('bg-slate-900', 'text-white');
            } else {
                link.classList.add('text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
                link.classList.remove('bg-slate-900', 'text-white');
            }
        });
    }

    links.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && href !== '#' && href !== 'logout.php') {
                e.preventDefault();
                loadPage(href);
            }
        });
    });

    function loadPage(url) {
        if (!contentArea) return;
        
        contentArea.style.opacity = '0.4';
        contentArea.style.transition = 'opacity 0.2s ease';

        fetch(url)
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                // Gelen sayfadaki #main-content'i bul, yoksa body'i al
                const newContent = doc.getElementById('main-content');
                
                if (newContent && contentArea) {
                    contentArea.innerHTML = newContent.innerHTML;
                    // Sayfa başlığını da güncelle
                    document.title = doc.title;
                } else {
                    // Eğer hedef sayfada #main-content yoksa tam sayfa yenileme yap (güvenlik için)
                    window.location.href = url;
                    return;
                }

                contentArea.style.opacity = '1';
                updateActiveLink(url);
                window.history.pushState({path: url}, '', url);
                
                // Sayfa değişince en üste kaydır
                window.scrollTo(0, 0);
            })
            .catch(err => {
                console.error('Hata:', err);
                window.location.href = url; // Hata olursa normal yükle
            });
    }

    window.onpopstate = function() {
        loadPage(window.location.pathname);
    };
});
</script>