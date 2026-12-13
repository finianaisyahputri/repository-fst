<?php
if (!isset($_SESSION['login'])) {
    header("Location: index.php?module=login");
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$user_id = (int) $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// 1. Proses Toggle Simpan / Hapus Bookmark
if (isset($_POST['toggle_bookmark'])) {
    $cek_bm = mysqli_query($conn, "SELECT id FROM bookmarks WHERE user_id = $user_id AND dokumen_id = $id");
    if (mysqli_num_rows($cek_bm) > 0) {
        mysqli_query($conn, "DELETE FROM bookmarks WHERE user_id = $user_id AND dokumen_id = $id");
    } else {
        mysqli_query($conn, "INSERT INTO bookmarks (user_id, dokumen_id) VALUES ($user_id, $id)");
    }
    header("Location: index.php?module=detail&id=$id");
    exit;
}

// 2. Proses Simpan / Perbarui Rating & Komentar
if (isset($_POST['kirim_ulasan'])) {
    $rating   = isset($_POST['rating']) ? (int) $_POST['rating'] : 5;
    $rating   = max(1, min(5, $rating));
    $komentar = mysqli_real_escape_string($conn, trim($_POST['komentar']));

    if (!empty($komentar)) {
        $cek_ul = mysqli_query($conn, "SELECT id FROM ulasan WHERE user_id = $user_id AND dokumen_id = $id");
        if (mysqli_num_rows($cek_ul) > 0) {
            mysqli_query($conn, "UPDATE ulasan SET rating = $rating, komentar = '$komentar', created_at = NOW() WHERE user_id = $user_id AND dokumen_id = $id");
        } else {
            mysqli_query($conn, "INSERT INTO ulasan (user_id, dokumen_id, rating, komentar) VALUES ($user_id, $id, $rating, '$komentar')");
        }
    }
    header("Location: index.php?module=detail&id=$id#ulasan-section");
    exit;
}

// 3. Proses Hapus Komentar (Oleh Pemilik atau Admin)
if (isset($_GET['hapus_ulasan'])) {
    $ulasan_id = (int) $_GET['hapus_ulasan'];
    if ($user_role === 'admin') {
        mysqli_query($conn, "DELETE FROM ulasan WHERE id = $ulasan_id AND dokumen_id = $id");
    } else {
        mysqli_query($conn, "DELETE FROM ulasan WHERE id = $ulasan_id AND user_id = $user_id AND dokumen_id = $id");
    }
    header("Location: index.php?module=detail&id=$id#ulasan-section");
    exit;
}

// 4. Ambil Detail Dokumen
$query = "SELECT dokumen.*, prodi.nama_prodi, users.nama AS pengunggah 
          FROM dokumen 
          JOIN prodi ON dokumen.prodi_id = prodi.id 
          JOIN users ON dokumen.uploaded_by = users.id 
          WHERE dokumen.id = $id";
$result = mysqli_query($conn, $query);
$dok = mysqli_fetch_assoc($result);

if (!$dok) {
    echo "<div class='container my-5'><div class='alert alert-danger'>Dokumen tidak ditemukan. <a href='index.php'>Kembali ke beranda</a></div></div>";
    exit;
}

// 5. Catat otomatis ke tabel riwayat
$cek_rw = mysqli_query($conn, "SELECT id FROM riwayat WHERE user_id = $user_id AND dokumen_id = $id");
if (mysqli_num_rows($cek_rw) > 0) {
    mysqli_query($conn, "UPDATE riwayat SET waktu_akses = NOW() WHERE user_id = $user_id AND dokumen_id = $id");
} else {
    mysqli_query($conn, "INSERT INTO riwayat (user_id, dokumen_id, waktu_akses) VALUES ($user_id, $id, NOW())");
}

// 6. Cek Status Bookmark User
$cek_status_bm = mysqli_query($conn, "SELECT id FROM bookmarks WHERE user_id = $user_id AND dokumen_id = $id");
$is_bookmarked = (mysqli_num_rows($cek_status_bm) > 0);

// 7. Hitung Rata-rata Rating & Ambil Daftar Ulasan (Kompatibel PHP 5.3)
$q_avg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) AS rata, COUNT(*) AS total FROM ulasan WHERE dokumen_id = $id"));
$rata_rating  = ($q_avg['total'] > 0) ? number_format($q_avg['rata'], 1) : 0;
$total_ulasan = (int) $q_avg['total'];

$q_my_ulasan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT rating, komentar FROM ulasan WHERE user_id = $user_id AND dokumen_id = $id"));
$my_rating   = $q_my_ulasan ? (int) $q_my_ulasan['rating'] : 5;
$my_komentar = $q_my_ulasan ? $q_my_ulasan['komentar'] : '';

$q_ulasan = mysqli_query($conn, "SELECT ulasan.*, users.nama, users.foto, users.role 
                                 FROM ulasan 
                                 JOIN users ON ulasan.user_id = users.id 
                                 WHERE ulasan.dokumen_id = $id 
                                 ORDER BY ulasan.created_at DESC");

// Potong abstrak jika terlalu panjang (> 300 karakter)
$abstrak_penuh  = $dok['abstrak'];
$is_long_abs    = (strlen($abstrak_penuh) > 300);
$abstrak_pendek = $is_long_abs ? substr($abstrak_penuh, 0, 300) . '...' : $abstrak_penuh;
?>

<div class="container my-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3"><?= $lang['back_search']; ?></a>

    <!-- SATU SECTION MENYATU (Info + Abstrak + Preview PDF + Rating & Komentar) -->
    <div class="card shadow-sm mb-5">
        <div class="card-body p-4 p-md-5">

            <!-- 1. BAGIAN METADATA & ABSTRAK -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <div>
                    <span class="badge bg-primary"><?= $dok['kategori']; ?></span>
                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($dok['nama_prodi']); ?></span>
                    <span class="badge bg-secondary"><?= $lang['year']; ?> <?= $dok['tahun']; ?></span>
                </div>

                <!-- Badge Rata-rata Rating -->
                <div class="bg-light border rounded px-3 py-1 small">
                    <?php if ($total_ulasan > 0): ?>
                        <span class="text-warning fw-bold">★ <?= $rata_rating; ?></span>
                        <span class="text-muted">/ 5.0 (<?= $total_ulasan; ?> <?= $lang['reviews_unit']; ?>)</span>
                    <?php else: ?>
                        <span class="text-muted">☆ <?= $lang['no_rating']; ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <h3 class="card-title mb-2"><?= htmlspecialchars($dok['judul']); ?></h3>

            <p class="text-muted mb-1">
                <strong><?= $lang['author']; ?>:</strong> <?= htmlspecialchars($dok['penulis']); ?>
            </p>

            <?php if ($user_role === 'admin'): ?>
                <p class="text-muted small mb-0">
                    <?= $lang['uploaded_by']; ?>: <strong><?= htmlspecialchars($dok['pengunggah']); ?></strong> • <?= date('d M Y', strtotime($dok['created_at'])); ?>
                </p>
            <?php endif; ?>

            <div class="mt-3 pt-3 border-top">
                <h6 class="fw-bold"><?= $lang['abstract']; ?></h6>

                <?php if ($is_long_abs): ?>
                    <div id="abs-short">
                        <p class="mb-1 text-secondary" style="line-height: 1.7; text-align: justify;">
                            <?= nl2br(htmlspecialchars($abstrak_pendek)); ?>
                        </p>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" onclick="document.getElementById('abs-short').style.display='none'; document.getElementById('abs-full').style.display='block';">
                            <?= ($current_lang === 'en') ? 'Read more ▾' : 'Baca selengkapnya ▾'; ?>
                        </button>
                    </div>

                    <div id="abs-full" style="display: none;">
                        <p class="mb-1 text-secondary" style="line-height: 1.7; text-align: justify;">
                            <?= nl2br(htmlspecialchars($abstrak_penuh)); ?>
                        </p>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" onclick="document.getElementById('abs-full').style.display='none'; document.getElementById('abs-short').style.display='block';">
                            <?= ($current_lang === 'en') ? 'Show less ▴' : 'Sembunyikan ▴'; ?>
                        </button>
                    </div>
                <?php else: ?>
                    <p class="mb-0 text-secondary" style="line-height: 1.7; text-align: justify;">
                        <?= nl2br(htmlspecialchars($abstrak_penuh)); ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Tombol Download & Tombol Bookmark -->
            <div class="mt-4 d-flex flex-wrap gap-2">
                <a href="uploads/pdf/<?= $dok['file_pdf']; ?>" download class="btn btn-success">
                    <?= $lang['btn_download']; ?>
                </a>

                <form method="POST" class="d-inline">
                    <button type="submit" name="toggle_bookmark" class="btn <?= $is_bookmarked ? 'btn-warning' : 'btn-outline-warning text-dark'; ?>">
                        <?= $is_bookmarked ? $lang['btn_bm_saved'] : $lang['btn_bm_add']; ?>
                    </button>
                </form>
            </div>

            <hr class="my-4">

            <!-- 2. BAGIAN PREVIEW PDF (Menyatu di dalam kartu) -->
            <div class="mb-2 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><?= $lang['pdf_preview']; ?></h6>
                <a href="uploads/pdf/<?= $dok['file_pdf']; ?>" target="_blank" class="btn btn-outline-dark btn-sm py-0" style="font-size: 12px;">
                    ↗ Fullscreen
                </a>
            </div>
            <div class="border rounded overflow-hidden">
                <iframe src="uploads/pdf/<?= $dok['file_pdf']; ?>" width="100%" height="580px" style="border: none; display: block;"></iframe>
            </div>

            <hr class="my-4" id="ulasan-section">

            <!-- 3. BAGIAN RATING & KOMENTAR (Menyatu di bagian bawah kartu) -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><?= $lang['review_title']; ?> (<?= $total_ulasan; ?>)</h6>
                <?php if ($total_ulasan > 0): ?>
                    <span class="text-warning small fw-bold">★ <?= $rata_rating; ?> / 5.0</span>
                <?php endif; ?>
            </div>

            <!-- Form Kirim / Edit Rating & Komentar -->
            <form method="POST" class="mb-4 pb-4 border-bottom">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold"><?= $lang['your_rating']; ?></label>
                        <select name="rating" class="form-select">
                            <option value="5" <?= ($my_rating === 5) ? 'selected' : ''; ?>>★★★★★ (5 - <?= ($current_lang === 'en') ? 'Very Helpful' : 'Sangat Bermanfaat'; ?>)</option>
                            <option value="4" <?= ($my_rating === 4) ? 'selected' : ''; ?>>★★★★☆ (4 - <?= ($current_lang === 'en') ? 'Helpful' : 'Bermanfaat'; ?>)</option>
                            <option value="3" <?= ($my_rating === 3) ? 'selected' : ''; ?>>★★★☆☆ (3 - <?= ($current_lang === 'en') ? 'Average' : 'Cukup'; ?>)</option>
                            <option value="2" <?= ($my_rating === 2) ? 'selected' : ''; ?>>★★☆☆☆ (2 - <?= ($current_lang === 'en') ? 'Poor' : 'Kurang'; ?>)</option>
                            <option value="1" <?= ($my_rating === 1) ? 'selected' : ''; ?>>★☆☆☆☆ (1 - <?= ($current_lang === 'en') ? 'Not Relevant' : 'Tidak Relevan'; ?>)</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold"><?= $lang['your_comment']; ?></label>
                        <textarea name="komentar" rows="2" class="form-control" placeholder="<?= $lang['comment_ph']; ?>" required><?= htmlspecialchars($my_komentar); ?></textarea>
                    </div>
                </div>
                <div class="text-end mt-3">
                    <button type="submit" name="kirim_ulasan" class="btn btn-primary btn-sm">
                        <?= $lang['btn_send_review']; ?>
                    </button>
                </div>
            </form>

            <!-- Daftar Komentar Pembaca -->
            <?php if ($total_ulasan > 0): ?>
                <div class="d-flex flex-column gap-3">
                    <?php while ($ul = mysqli_fetch_assoc($q_ulasan)): 
                        $ul_inisial = strtoupper(substr(trim($ul['nama']), 0, 1));
                        $bintang_isi = str_repeat('★', (int)$ul['rating']) . str_repeat('☆', 5 - (int)$ul['rating']);
                    ?>
                    <div class="d-flex gap-3 p-3 bg-light rounded border">
                        <div class="flex-shrink-0">
                            <?php if (!empty($ul['foto']) && file_exists("uploads/profil/" . $ul['foto'])): ?>
                                <img src="uploads/profil/<?= htmlspecialchars($ul['foto']); ?>" alt="Foto" class="rounded-circle border" style="width: 42px; height: 42px; object-fit: cover;">
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary text-white fw-bold d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; font-size: 16px;">
                                    <?= $ul_inisial; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fw-bold small text-dark"><?= htmlspecialchars($ul['nama']); ?></span>
                                    <?php if ($ul['role'] === 'admin'): ?>
                                        <span class="badge bg-warning text-dark ms-1" style="font-size: 10px;">ADMIN</span>
                                    <?php endif; ?>
                                    <div class="text-warning small"><?= $bintang_isi; ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <small class="text-muted" style="font-size: 11px;"><?= date('d M Y, H:i', strtotime($ul['created_at'])); ?></small>
                                    <?php if ($ul['user_id'] == $user_id || $user_role === 'admin'): ?>
                                        <a href="?module=detail&id=<?= $id; ?>&hapus_ulasan=<?= $ul['id']; ?>" class="btn btn-outline-danger btn-sm py-0 px-1" style="font-size: 11px;" onclick="return confirm('Hapus komentar ini?')">✕</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="mb-0 mt-2 small text-dark"><?= nl2br(htmlspecialchars($ul['komentar'])); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-center text-muted small my-2"><?= $lang['no_reviews']; ?></p>
            <?php endif; ?>

        </div>
    </div>
</div>