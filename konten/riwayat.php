<?php
if (!isset($_SESSION['login'])) {
    header("Location: index.php?module=login");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if (isset($_GET['hapus_rw'])) {
    $hapus_id = (int) $_GET['hapus_rw'];
    mysqli_query($conn, "DELETE FROM riwayat WHERE user_id = $user_id AND dokumen_id = $hapus_id");
    header("Location: index.php?module=riwayat");
    exit;
}

if (isset($_GET['bersihkan']) && $_GET['bersihkan'] === 'semua') {
    mysqli_query($conn, "DELETE FROM riwayat WHERE user_id = $user_id");
    header("Location: index.php?module=riwayat");
    exit;
}

$query_rw = "SELECT dokumen.*, prodi.nama_prodi, riwayat.waktu_akses 
             FROM riwayat 
             JOIN dokumen ON riwayat.dokumen_id = dokumen.id 
             JOIN prodi ON dokumen.prodi_id = prodi.id 
             WHERE riwayat.user_id = $user_id 
             ORDER BY riwayat.waktu_akses DESC";
$result_rw = mysqli_query($conn, $query_rw);
$total_rw  = mysqli_num_rows($result_rw);
?>

<div class="container my-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <h4 class="mb-1"><?= $lang['hist_title']; ?></h4>
            <p class="text-muted mb-0"><?= $lang['hist_sub']; ?> (<?= $total_rw; ?> <?= $lang['docs_unit']; ?>)</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($total_rw > 0): ?>
                <a href="?module=riwayat&bersihkan=semua" class="btn btn-outline-danger btn-sm"><?= $lang['hist_clear']; ?></a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-outline-secondary btn-sm"><?= $lang['back_home']; ?></a>
        </div>
    </div>

    <?php if ($total_rw > 0): ?>
        <div class="card shadow-sm">
            <div class="list-group list-group-flush">
                <?php while ($row = mysqli_fetch_assoc($result_rw)): ?>
                <div class="list-group-item p-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <div>
                            <div class="mb-1">
                                <span class="badge bg-primary"><?= $row['kategori']; ?></span>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($row['nama_prodi']); ?></span>
                                <small class="text-muted ms-2"><?= $lang['read_at']; ?>: <strong><?= date('d M Y, H:i', strtotime($row['waktu_akses'])); ?></strong></small>
                            </div>
                            <h6 class="mb-1">
                                <a href="?module=detail&id=<?= $row['id']; ?>" class="text-decoration-none text-dark fw-bold">
                                    <?= htmlspecialchars($row['judul']); ?>
                                </a>
                            </h6>
                            <small class="text-muted"><?= $lang['author']; ?>: <?= htmlspecialchars($row['penulis']); ?> (<?= $row['tahun']; ?>)</small>
                        </div>

                        <div class="d-flex gap-1 flex-shrink-0">
                            <a href="?module=detail&id=<?= $row['id']; ?>" class="btn btn-sm btn-primary"><?= $lang['read_again']; ?></a>
                            <a href="?module=riwayat&hapus_rw=<?= $row['id']; ?>" class="btn btn-sm btn-outline-secondary">✕</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <h6 class="text-muted mb-3"><?= $lang['hist_empty']; ?></h6>
                <a href="index.php" class="btn btn-primary btn-sm"><?= $lang['btn_search']; ?></a>
            </div>
        </div>
    <?php endif; ?>
</div>