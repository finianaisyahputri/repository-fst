<?php
// Ambil daftar prodi untuk dropdown
$prodi_list = mysqli_query($conn, "SELECT * FROM prodi ORDER BY nama_prodi ASC");
$semua_kategori = array('Jurnal', 'Skripsi', 'Penelitian', 'Artikel', 'Laporan');

// Cek status login
$is_logged_in = (!empty($_SESSION['user_id']) || !empty($_SESSION['login']) || !empty($_SESSION['id_user']));

// Tangkap parameter pencarian dan filter
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$prodi = isset($_GET['prodi']) ? trim($_GET['prodi']) : '';
$tahun_dari = (isset($_GET['tahun_dari']) && $_GET['tahun_dari'] != '') ? intval($_GET['tahun_dari']) : '';
$tahun_ke = (isset($_GET['tahun_ke']) && $_GET['tahun_ke'] != '') ? intval($_GET['tahun_ke']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'terbaru';

// Cek apakah filter lanjutan sedang aktif
$is_adv_active = ($tahun_dari != '' || $tahun_ke != '' || $sort != 'terbaru');

// Bangun kondisi WHERE dinamis
$where = array();
if ($keyword != '') {
    $kw = mysqli_real_escape_string($conn, $keyword);
    $where[] = "(dokumen.judul LIKE '%$kw%' OR dokumen.penulis LIKE '%$kw%' OR dokumen.abstrak LIKE '%$kw%' OR dokumen.tahun LIKE '%$kw%')";
}
if ($kategori != '') {
    $kat = mysqli_real_escape_string($conn, $kategori);
    $where[] = "dokumen.kategori = '$kat'";
}
if ($prodi != '') {
    $pr = intval($prodi);
    $where[] = "dokumen.prodi_id = $pr";
}
if ($tahun_dari != '') {
    $where[] = "dokumen.tahun >= $tahun_dari";
}
if ($tahun_ke != '') {
    $where[] = "dokumen.tahun <= $tahun_ke";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Pengurutan (Sort)
$order_sql = "ORDER BY dokumen.created_at DESC";
if ($sort == 'terlama') {
    $order_sql = "ORDER BY dokumen.tahun ASC, dokumen.created_at ASC";
} elseif ($sort == 'rating') {
    $order_sql = "ORDER BY rata_rating DESC, dokumen.created_at DESC";
}

// Pagination
$limit = 6;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$row_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM dokumen $where_sql"));
$total_data = intval($row_total['total']);
$total_pages = ceil($total_data / $limit);

// Query utama + rata-rata rating tiap dokumen
$query = "SELECT dokumen.*, prodi.nama_prodi, 
          COALESCE((SELECT AVG(rating) FROM ulasan WHERE ulasan.dokumen_id = dokumen.id), 0) AS rata_rating,
          (SELECT COUNT(*) FROM ulasan WHERE ulasan.dokumen_id = dokumen.id) AS jml_ulasan
          FROM dokumen 
          JOIN prodi ON dokumen.prodi_id = prodi.id 
          $where_sql 
          $order_sql 
          LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

// Helper untuk membuat URL filter tanpa menghilangkan pencarian yang sedang aktif
function build_filter_url($overrides) {
    $params = $_GET;
    unset($params['page']);
    foreach ($overrides as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $q = http_build_query($params);
    return !empty($q) ? "index.php?$q" : "index.php";
}

function build_page_url($target_page) {
    $params = $_GET;
    $params['page'] = intval($target_page);
    $q = http_build_query($params);
    return !empty($q) ? "index.php?$q" : "index.php";
}

$tahun_sekarang = intval(date('Y'));
$is_en = (isset($_GET['lang']) && $_GET['lang'] === 'en') || (isset($_SESSION['lang']) && $_SESSION['lang'] === 'en');
?>

<?php if (!$is_logged_in): ?>
<!-- TAMPILAN SAAT BELUM LOGIN / HABIS LOGOUT -->
<div class="py-5">
    <div class="container">
        <div class="bg-white p-4 p-md-5 rounded-3 shadow-sm border text-center mx-auto" style="max-width: 720px;">
            <span class="badge rounded-pill bg-primary px-3 py-2 mb-2">
                <?= $is_en ? 'Faculty of Science and Technology' : 'Fakultas Sains dan Teknologi'; ?>
            </span>
            <h2 class="fw-bold mb-2">
                <?= $is_en ? 'Welcome to Digital Repository FST' : 'Selamat datang di Digital Repository FST'; ?>
            </h2>
            <p class="text-muted mb-4">
                <?= $is_en
                    ? 'Already have an account? Please sign in to save favorites and reading history, or register a new account.'
                    : 'Sudah punya akun? Silakan masuk untuk menyimpan favorit dan riwayat baca, atau daftar akun baru.'; ?>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="?module=login" class="btn btn-primary px-4">
                    <?= $is_en ? 'Sign In' : 'Masuk'; ?>
                </a>
                <a href="?module=register" class="btn btn-outline-secondary px-4">
                    <?= $is_en ? 'Register' : 'Daftar'; ?>
                </a>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- HERO SEARCH BAR BERSIH (LATAR PUTIH/TERANG MENYATU) -->
<div class="pt-4 pb-3">
    <div class="container">
        <p class="mb-3 text-dark fw-medium"><?= $lang['hero_subtitle']; ?></p>
        
        <div class="bg-white p-3 rounded-3 shadow-sm border text-dark">
            <form method="GET" action="index.php">
                <?php if (isset($_GET['module'])): ?>
                    <input type="hidden" name="module" value="<?= htmlspecialchars($_GET['module']); ?>">
                <?php endif; ?>

                <!-- Baris Utama Search -->
                <div class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <input type="text" name="keyword" class="form-control" placeholder="<?= $lang['search_ph']; ?>" value="<?= htmlspecialchars($keyword); ?>">
                    </div>
                    <div class="col-md-2">
                        <select name="kategori" class="form-select">
                            <option value=""><?= $lang['all_cat']; ?></option>
                            <?php foreach ($semua_kategori as $kat): ?>
                                <option value="<?= $kat; ?>" <?= ($kategori == $kat) ? 'selected' : ''; ?>><?= $kat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="prodi" class="form-select">
                            <option value=""><?= $lang['all_prodi']; ?></option>
                            <?php while ($p = mysqli_fetch_assoc($prodi_list)): ?>
                                <option value="<?= $p['id']; ?>" <?= ($prodi == $p['id']) ? 'selected' : ''; ?>><?= htmlspecialchars($p['nama_prodi']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-1">
                        <button type="submit" class="btn btn-warning fw-bold flex-grow-1 text-dark">
                            <?= $lang['btn_search']; ?>
                        </button>
                        <button type="button" class="btn <?= $is_adv_active ? 'btn-primary' : 'btn-outline-secondary'; ?>" data-bs-toggle="collapse" data-bs-target="#advancedFilter" aria-expanded="<?= $is_adv_active ? 'true' : 'false'; ?>" title="<?= $lang['filter_time']; ?>">
                            <i class="bi bi-sliders"></i>
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary" title="Reset">↺</a>
                    </div>
                </div>

                <!-- Panel Filter Lanjutan -->
                <div class="collapse <?= $is_adv_active ? 'show' : ''; ?>" id="advancedFilter">
                    <div class="border-top mt-3 pt-3">
                        <div class="row g-3 align-items-end">
                            
                            <!-- Shortcut Rentang Waktu -->
                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-muted mb-1"><?= $lang['filter_time']; ?></label>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= build_filter_url(array('tahun_dari' => '', 'tahun_ke' => '')); ?>" 
                                       class="btn btn-sm <?= ($tahun_dari == '' && $tahun_ke == '') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                        <?= $lang['any_time']; ?>
                                    </a>
                                    <a href="<?= build_filter_url(array('tahun_dari' => $tahun_sekarang, 'tahun_ke' => '')); ?>" 
                                       class="btn btn-sm <?= ($tahun_dari == $tahun_sekarang && $tahun_ke == '') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                        <?= $lang['since']; ?> <?= $tahun_sekarang; ?>
                                    </a>
                                    <a href="<?= build_filter_url(array('tahun_dari' => $tahun_sekarang - 1, 'tahun_ke' => '')); ?>" 
                                       class="btn btn-sm <?= ($tahun_dari == ($tahun_sekarang - 1) && $tahun_ke == '') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                        <?= $lang['since']; ?> <?= $tahun_sekarang - 1; ?>
                                    </a>
                                    <a href="<?= build_filter_url(array('tahun_dari' => $tahun_sekarang - 4, 'tahun_ke' => '')); ?>" 
                                       class="btn btn-sm <?= ($tahun_dari == ($tahun_sekarang - 4) && $tahun_ke == '') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                        <?= $lang['since']; ?> <?= $tahun_sekarang - 4; ?>
                                    </a>
                                </div>
                            </div>

                            <!-- Input Custom Range Tahun -->
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted mb-1"><?= $lang['custom_range']; ?></label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="tahun_dari" class="form-control" placeholder="<?= $lang['year_from']; ?> (2015)" min="1990" max="2030" value="<?= $tahun_dari; ?>">
                                    <span class="input-group-text">–</span>
                                    <input type="number" name="tahun_ke" class="form-control" placeholder="<?= $lang['year_to']; ?> (<?= $tahun_sekarang; ?>)" min="1990" max="2030" value="<?= $tahun_ke; ?>">
                                    <button type="submit" class="btn btn-primary"><?= $lang['btn_apply']; ?></button>
                                </div>
                            </div>

                            <!-- Dropdown Urutkan -->
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1"><?= $lang['sort_by']; ?></label>
                                <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="terbaru" <?= ($sort == 'terbaru') ? 'selected' : ''; ?>><?= $lang['sort_newest']; ?></option>
                                    <option value="terlama" <?= ($sort == 'terlama') ? 'selected' : ''; ?>><?= $lang['sort_oldest']; ?></option>
                                    <option value="rating" <?= ($sort == 'rating') ? 'selected' : ''; ?>><?= $lang['sort_rating']; ?></option>
                                </select>
                            </div>

                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- DAFTAR HASIL DOKUMEN -->
<div class="container mb-5">
    <?php if ($total_data > 0): ?>
        <div class="row g-4">
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="col-md-6">
                <div class="card h-100 shadow-sm border-0 card-dokumen">
                    <div class="card-body d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <span class="badge bg-primary"><?= $row['kategori']; ?></span>
                                <span class="badge bg-warning text-dark"><?= htmlspecialchars($row['nama_prodi']); ?></span>
                                <span class="badge bg-light text-dark border"><?= $row['tahun']; ?></span>
                            </div>
                            <?php if ($row['jml_ulasan'] > 0): ?>
                                <small class="text-warning fw-bold">★ <?= number_format($row['rata_rating'], 1); ?></small>
                            <?php endif; ?>
                        </div>

                        <h5 class="card-title mb-2">
                            <a href="?module=detail&id=<?= $row['id']; ?>" class="text-decoration-none text-dark">
                                <?= htmlspecialchars($row['judul']); ?>
                            </a>
                        </h5>

                        <p class="text-muted small mb-2">
                            <?= $lang['author']; ?>: <strong><?= htmlspecialchars($row['penulis']); ?></strong>
                        </p>

                        <p class="card-text small text-secondary flex-grow-1">
                            <?= substr(htmlspecialchars($row['abstrak']), 0, 155); ?>...
                        </p>

                        <div class="mt-3 pt-2">
                            <a href="?module=detail&id=<?= $row['id']; ?>" class="btn btn-outline-primary btn-sm">
                                <?= $lang['btn_read']; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Info Jumlah & Pagination -->
        <?php
        $start_data = $offset + 1;
        $end_data = min($offset + $limit, $total_data);
        ?>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-4 pt-3 border-top">
            <small class="text-muted mb-2 mb-md-0">
                <?= $lang['showing']; ?> <strong><?= $start_data; ?>–<?= $end_data; ?></strong> <?= $lang['of']; ?> <strong><?= $total_data; ?></strong> <?= $lang['docs_unit']; ?>
            </small>

            <?php if ($total_pages > 1): ?>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?= build_page_url($page - 1); ?>">«</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?= build_page_url($i); ?>"><?= $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?= build_page_url($page + 1); ?>">»</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <h6 class="text-muted mb-3"><?= $lang['no_data']; ?></h6>
                <a href="index.php" class="btn btn-primary btn-sm">Reset Filter</a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>