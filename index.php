<?php
// Oturumu başlatıyoruz ki giriş yapılıp yapılmadığını anlayalım
session_start();

// Kullanıcının giriş yapıp yapmadığını kontrol ediyoruz
// (Giriş yaparken session'a ne isim verdiysen onu kontrol et, genelde 'kullanici_id' veya 'logined' kullanılır)
if (isset($_SESSION['kullanici_id']) || isset($_SESSION['kullanici_adi'])) {
    
    // Kullanıcı zaten giriş yapmış, doğrudan Dashboard'a gönderiyoruz
    header("Location: dashboard.php");
    exit();

} else {
    
    // Kullanıcı giriş yapmamış, Giriş Sayfasına gönderiyoruz
    header("Location: login.php");
    exit();

}
?>