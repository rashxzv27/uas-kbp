<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "uas_kbp_toko";

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $db");
    $pdo->exec("USE $db");
    
    $queryTable = "CREATE TABLE IF NOT EXISTS transaksi_toko (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pemasukan INT NOT NULL,
        pengeluaran INT NOT NULL,
        uang_fisik INT NOT NULL,
        status VARCHAR(50) NOT NULL,
        waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($queryTable);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

class User {
    private $username;
    private $password;

    public function __construct($uname, $pass) {
        $this->username = $uname;
        $this->password = $pass;
    }

    public function login($uname, $pass) {
        return ($this->username === $uname && $this->password === $pass);
    }

    public function getUsername() {
        return $this->username;
    }
}

class Transaksi {
    private $pemasukan;
    private $pengeluaran;

    public function __construct($masuk, $keluar) {
        $this->pemasukan = $masuk;
        $this->pengeluaran = $keluar;
    }

    public function hitungSaldoBuku() {
        return $this->pemasukan - $this->pengeluaran;
    }
}

class ValidasiToko extends Transaksi {
    private $uangFisik;

    public function __construct($masuk, $keluar, $fisik) {
        parent::__construct($masuk, $keluar);
        $this->uangFisik = $fisik;
    }

    public function cekKecocokan() {
        $saldoSeharusnya = $this->hitungSaldoBuku();
        
        if ($this->uangFisik == $saldoSeharusnya) {
            return "COCOK (MATCH)";
        } elseif ($this->uangFisik < $saldoSeharusnya) {
            $selisih = $saldoSeharusnya - $this->uangFisik;
            return "TIDAK COCOK (Kurang Rp $selisih)";
        } else {
            $selisih = $this->uangFisik - $saldoSeharusnya;
            return "TIDAK COCOK (Kelebihan Rp $selisih)";
        }
    }
}

$userAktif = new User("raffi", "toko123");
$isLoggedIn = false;
$notif = "";

if (isset($_POST['proses'])) {
    if ($_POST['proses'] == 'login') {
        if ($userAktif->login($_POST['user'], $_POST['pass'])) {
            $isLoggedIn = true;
        } else {
            $notif = "<p style='color:red;'>Login salah!</p>";
        }
    } elseif ($_POST['proses'] == 'hitung') {
        $isLoggedIn = true; 
        
        $masuk = $_POST['masuk'];
        $keluar = $_POST['keluar'];
        $fisik = $_POST['fisik'];
        
        $toko = new ValidasiToko($masuk, $keluar, $fisik);
        $statusHasil = $toko->cekKecocokan();
        
        try {
            $stmt = $pdo->prepare("INSERT INTO transaksi_toko (pemasukan, pengeluaran, uang_fisik, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$masuk, $keluar, $fisik, $statusHasil]);
            
            if ($statusHasil == "COCOK (MATCH)") {
                $notif = "<h3 style='color: green;'>STATUS: $statusHasil (Data Tersimpan)</h3>";
            } else {
                $notif = "<h3 style='color: red;'>STATUS: $statusHasil (Data Tersimpan)</h3>";
            }
        } catch (PDOException $e) {
            $notif = "<p style='color:red;'>Gagal menyimpan data: " . $e->getMessage() . "</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>UAS KBP - Validasi Kas Toko</title>
</head>
<body style="font-family: sans-serif; margin: 50px;">

    <h2>Aplikasi Cek Kecocokan Kas Toko</h2>
    <hr>

    <?php if (!$isLoggedIn): ?>
        <h4>Login Penjual</h4>
        <?php echo $notif; ?>
        <form method="POST">
            <input type="hidden" name="proses" value="login">
            <input type="text" name="user" placeholder="Username" required><br><br>
            <input type="password" name="pass" placeholder="Password" required><br><br>
            <button type="submit">Login</button>
        </form>
    <?php else: ?>
        <p>User Aktif: <b><?php echo $userAktif->getUsername(); ?></b></p>
        <form method="POST">
            <input type="hidden" name="proses" value="hitung">
            <label>1. Total Pemasukan Hari Ini:</label><br>
            <input type="number" name="masuk" required><br><br>
            
            <label>2. Total Pengeluaran Hari Ini:</label><br>
            <input type="number" name="keluar" required><br><br>
            
            <label>3. Total Uang Fisik di Laci/Tangan:</label><br>
            <input type="number" name="fisik" required><br><br>
            
            <button type="submit">Cek Kecocokan & Simpan</button>
        </form>

        <br>
        <?php echo $notif; ?>
    <?php endif; ?>

</body>
</html>