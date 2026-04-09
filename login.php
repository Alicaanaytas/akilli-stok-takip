<?php
require_once __DIR__ . '/log.php';
require_once "db.php";
session_start();
$error = "";

if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php");
    exit();
}

if(isset($_POST['giris'])){
    $kullanici_adi = $_POST['kullanici_adi'];
    $sifre = $_POST['sifre'];

    $stmt = $conn->prepare("SELECT id, kullanici_adi, sifre, rol FROM kullanicilar WHERE kullanici_adi = ? LIMIT 1");
    $stmt->bind_param("s", $kullanici_adi);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res->num_rows > 0){
        $user = $res->fetch_assoc();
        if(password_verify($sifre, $user['sifre'])){
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['kullanici_adi'] = $user['kullanici_adi'];
            $_SESSION['rol'] = $user['rol'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Şifre yanlış!";
        }
    } else {
        $error = "Kullanıcı bulunamadı!";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş | Stok Yönetimi</title>
    <style>
        /* Kurumsal ve Sade Tasarım */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f4f7f6; /* Çok açık gri/mavi arka plan */
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .box {
            background: #ffffff;
            padding: 40px;
            border-radius: 8px; /* Daha keskin, ciddi köşeler */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); /* Hafif, belli belirsiz gölge */
            width: 100%;
            max-width: 380px;
            border: 1px solid #e1e4e8;
        }

        h2 {
            text-align: left;
            color: #2c3e50; /* Koyu lacivert/gri tonu */
            margin-bottom: 10px;
            font-size: 24px;
            font-weight: 700;
        }

        p.subtitle {
            color: #7f8c8d;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .error {
            background-color: #fdf2f2;
            color: #d32f2f;
            padding: 12px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 20px;
            border-left: 4px solid #d32f2f;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-bottom: 6px;
            color: #34495e;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input {
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 15px;
            transition: all 0.2s;
        }

        input:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        button {
            padding: 12px;
            background-color: #2c3e50; /* Ciddi bir koyu ton */
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: background 0.2s;
            margin-top: 5px;
        }

        button:hover {
            background-color: #1a252f;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 12px;
            color: #bdc3c7;
        }
    </style>
</head>
<body>

<div class="box">
    <h2>Giriş Yap</h2>
    <p class="subtitle">Akıllı Stok Yönetim Paneli</p>
    
    <?php if($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Kullanıcı Adı</label>
        <input type="text" name="kullanici_adi" required autocomplete="off">
        
        <label>Şifre</label>
        <input type="password" name="sifre" required>
        
        <button type="submit" name="giris">Sisteme Eriş</button>
    </form>

    <div class="footer">
        © <?php echo date("Y"); ?> Stok Takip Yazılımı
    </div>
</div>

</body>
</html>