<?php
ob_start();
require 'config/koneksi.php';

// Logika Language Switcher
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = ($_GET['lang'] === 'en') ? 'en' : 'id';
}
$current_lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'id';
require "lang/" . $current_lang . ".php";

$is_logged_in = isset($_SESSION['login']);

// Ambil foto profil user terbaru jika sudah login
$nav_foto = '';
$nav_inisial = 'U';
if ($is_logged_in) {
    $uid_nav = (int) $_SESSION['user_id'];
    $q_nav_user = mysqli_query($conn, "SELECT nama, foto FROM users WHERE id = $uid_nav");
    if ($r_nav = mysqli_fetch_assoc($q_nav_user)) {
        $nav_foto = $r_nav['foto'];
        $nav_inisial = strtoupper(substr(trim($r_nav['nama']), 0, 1));
    }
}

// Daftar modul yang diizinkan
$allowed_modules = array('home', 'detail', 'login', 'register', 'logout', 'dashboard', 'tambah', 'edit', 'hapus', 'profil', 'favorit', 'riwayat');
$module = isset($_GET['module']) && in_array($_GET['module'], $allowed_modules) ? $_GET['module'] : 'home';

// Helper parameter URL untuk ganti bahasa
$query_params = $_GET;
unset($query_params['lang']);
$base_query = http_build_query($query_params);
$lang_prefix = !empty($base_query) ? "?$base_query&lang=" : "?lang=";
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $lang['title']; ?></title>
    <link rel="icon" type="image/jpeg" href="assets/img/logo-fst.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <!-- Logo FST Bulat + Judul Aplikasi -->
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <img src="assets/img/logo-fst.jpg" alt="Logo FST" class="rounded-circle bg-white" style="width: 38px; height: 38px; object-fit: cover; padding: 1px;">
            <span><?php echo $lang['title']; ?></span>
        </a>

        <div class="d-flex align-items-center gap-2">
            <!-- Language Switcher -->
            <div class="btn-group btn-group-sm me-2">
                <a href="<?php echo $lang_prefix; ?>id" class="btn <?php echo $current_lang === 'id' ? 'btn-primary' : 'btn-outline-light'; ?>">ID</a>
                <a href="<?php echo $lang_prefix; ?>en" class="btn <?php echo $current_lang === 'en' ? 'btn-primary' : 'btn-outline-light'; ?>">EN</a>
            </div>

            <?php if ($is_logged_in): ?>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="?module=dashboard" class="btn btn-warning btn-sm me-1"><?php echo $lang['btn_admin']; ?></a>
                <?php endif; ?>

                <!-- Ikon Foto Profil Bulat + Dropdown Menu -->
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-white" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo htmlspecialchars($_SESSION['nama']); ?>">
                        <?php if (!empty($nav_foto) && file_exists("uploads/profil/" . $nav_foto)): ?>
                            <img src="uploads/profil/<?php echo htmlspecialchars($nav_foto); ?>" alt="Profil" class="rounded-circle border border-2 border-warning" style="width: 38px; height: 38px; object-fit: cover;">
                        <?php else: ?>
                            <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center border border-2 border-light" style="width: 38px; height: 38px; font-size: 16px;">
                                <?php echo $nav_inisial; ?>
                            </div>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm mt-2">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small text-dark"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
                            <div class="text-muted" style="font-size: 11px;"><?php echo strtoupper($_SESSION['role']); ?></div>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="?module=profil">
                                <i class="bi bi-person text-muted"></i>
                                <span><?php echo $lang['menu_profil']; ?></span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="?module=favorit">
                                <i class="bi bi-bookmark-star text-muted"></i>
                                <span><?php echo $lang['menu_favorit']; ?></span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="?module=riwayat">
                                <i class="bi bi-clock-history text-muted"></i>
                                <span><?php echo $lang['menu_riwayat']; ?></span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="?module=logout">
                                <i class="bi bi-box-arrow-right"></i>
                                <span><?php echo $lang['btn_logout']; ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="?module=login" class="btn btn-outline-light btn-sm"><?php echo $lang['btn_login']; ?></a>
                <a href="?module=register" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- BAGIAN KONTEN DINAMIS (MODUL) -->
<main class="flex-grow-1">
    <?php include "konten/$module.php"; ?>
</main>

<!-- FOOTER RATA TENGAH & WARNA SAMA DENGAN NAVBAR -->
<footer class="footer-fst text-white mt-auto py-3">
    <div class="container text-center">
        <small class="text-white-50 d-block">
            &copy; <?php echo date('Y'); ?> Digital Repository FST — UIN Syarif Hidayatullah Jakarta.
        </small>
        <small class="text-warning" style="font-size: 11px;">
            <?php echo ($current_lang === 'en') 
                ? 'Academic Information System & Digital Library' 
                : 'Sistem Informasi Repositori & Perpustakaan Digital Akademik'; ?>
        </small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>