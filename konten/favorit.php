<?php
if (!isset($_SESSION['login'])) {
    header("Location: index.php?module=login");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if (isset($_GET['hapus_bm'])) {
    $hapus_id = (int) $_GET['hapus_bm'];
    mysqli_query($conn, "DELETE FROM bookmarks WHERE user_id = $user_id AND dokumen_id = $hapus_id");
    header("Location: index.php?module=favorit");
    exit;
}

$query_bm = "SELECT dokumen.*, prodi.nama_prodi, bookmarks.created_at AS tgl_simpan 
             FROM bookmarks 
             JOIN dokumen ON bookmarks.dokumen_id = dokumen.id 
             JOIN prodi ON dokumen.prodi_id = prodi.id 
             WHERE bookmarks.user_id = $user_id 
             ORDER BY bookmarks.created_at DESC";
$result_bm = mysqli_query($conn, $query_bm);
$total_bm  = mysqli_num_rows($result_bm);
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1"><?= $lang['fav_title']; ?></h4>
            <p class="text-muted mb-0"><?= $lang['fav_sub']; ?> (<?= $total_bm; ?> <?= $lang['docs_unit']; ?>)</p>
        </div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm"><?= $lang['back_home']; ?></a>
    </div>

    <div class="row g-3">
        <?php while ($row = mysqli_fetch_assoc($result_bm)): ?>
        <div class="col-md-6">
            <div class="card h-100 shadow-sm card-dokumen">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-primary"><?= $row['kategori']; ?></span>
                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($row['nama_prodi']); ?></span>
                        </div>
                        <small class="text-muted"><?= $row['tahun']; ?></small>
                    </div>

                    <h5 class="card-title mb-1"><?= htmlspecialchars($row['judul']); ?></h5>
                    <p class="text-muted small mb-2"><strong><?= htmlspecialchars($row['penulis']); ?></strong></p>
                    <p class="card-text small text-secondary flex-grow-1">
                        <?= substr(htmlspecialchars($row['abstrak']), 0, 140); ?>...
                    </p>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <small class="text-muted"><?= $lang['saved_at']; ?>: <?= date('d M Y', strtotime($row['tgl_simpan'])); ?></small>
                        <div class="d-flex gap-1">
                            <a href="?module=detail&id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-primary"><?= $lang['btn_read']; ?></a>
                            <a href="?module=favorit&hapus_bm=<?= $row['id']; ?>" class="btn btn-sm btn-outline-danger"><?= $lang['btn_delete']; ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>

        <?php if ($total_bm === 0): ?>
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h6 class="text-muted mb-3"><?= $lang['fav_empty']; ?></h6>
                    <a href="index.php" class="btn btn-primary btn-sm"><?= $lang['btn_search']; ?></a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>