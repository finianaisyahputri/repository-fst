<?php
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?module=login");
    exit;
}

$row_total_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM dokumen"));
$total_dok_all = $row_total_all['total'];

$row_users  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"));
$stat_users = $row_users['total'];

$row_prodi  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM prodi"));
$stat_prodi = $row_prodi['total'];

$q_prodi = mysqli_query($conn, "SELECT prodi.nama_prodi, COUNT(dokumen.id) AS jumlah 
                                FROM prodi 
                                LEFT JOIN dokumen ON prodi.id = dokumen.prodi_id 
                                GROUP BY prodi.id 
                                ORDER BY jumlah DESC, prodi.nama_prodi ASC");

$semua_kategori  = array('Jurnal', 'Skripsi', 'Penelitian', 'Artikel', 'Laporan');
$stat_kategori   = array();
$kategori_terisi = 0;

foreach ($semua_kategori as $kat_nama) {
    $rk    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM dokumen WHERE kategori = '$kat_nama'"));
    $jml_k = (int) $rk['total'];
    $stat_kategori[] = array(
        'nama'   => $kat_nama,
        'jumlah' => $jml_k
    );
    if ($jml_k > 0) {
        $kategori_terisi++;
    }
}

$prodi_dropdown = mysqli_query($conn, "SELECT * FROM prodi ORDER BY nama_prodi ASC");
$tahun_dropdown = mysqli_query($conn, "SELECT DISTINCT tahun FROM dokumen ORDER BY tahun DESC");

$where    = array();
$keyword  = isset($_GET['keyword']) ? $_GET['keyword'] : '';
$tahun    = isset($_GET['tahun']) ? $_GET['tahun'] : '';
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$prodi    = isset($_GET['prodi']) ? $_GET['prodi'] : '';

if (!empty($keyword)) {
    $kw = mysqli_real_escape_string($conn, $keyword);
    $where[] = "(dokumen.judul LIKE '%$kw%' OR dokumen.penulis LIKE '%$kw%')";
}
if (!empty($tahun)) {
    $th = (int) $tahun;
    $where[] = "dokumen.tahun = $th";
}
if (!empty($kategori)) {
    $kat = mysqli_real_escape_string($conn, $kategori);
    $where[] = "dokumen.kategori = '$kat'";
}
if (!empty($prodi)) {
    $pr = (int) $prodi;
    $where[] = "dokumen.prodi_id = $pr";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$limit  = 10;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$row_filtered   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM dokumen $where_sql"));
$total_filtered = $row_filtered['total'];
$total_pages    = ceil($total_filtered / $limit);

$query = "SELECT dokumen.*, prodi.nama_prodi, users.nama AS pengunggah 
          FROM dokumen 
          JOIN prodi ON dokumen.prodi_id = prodi.id 
          JOIN users ON dokumen.uploaded_by = users.id 
          $where_sql 
          ORDER BY dokumen.created_at DESC 
          LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);
?>

<div class="container my-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <h4 class="mb-1"><?= $lang['dash_title']; ?></h4>
            <p class="text-muted mb-0">Halo, <strong><?= htmlspecialchars($_SESSION['nama']); ?></strong> — <?= $lang['dash_sub']; ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-secondary"><?= $lang['see_home']; ?></a>
            <a href="?module=tambah" class="btn btn-success"><?= $lang['btn_upload']; ?></a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted d-block mb-1"><?= $lang['stat_total']; ?></small>
                    <h2 class="fw-bold text-primary mb-0"><?= $total_dok_all; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted d-block mb-1"><?= $lang['stat_prodi']; ?></small>
                    <h2 class="fw-bold text-dark mb-0"><?= $stat_prodi; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted d-block mb-1"><?= $lang['stat_kat']; ?></small>
                    <h2 class="fw-bold text-success mb-0"><?= $kategori_terisi; ?> <small class="fs-6 text-muted fw-normal">/ 5</small></h2>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted d-block mb-1"><?= $lang['stat_users']; ?></small>
                    <h2 class="fw-bold text-secondary mb-0"><?= $stat_users; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold"><?= $lang['chart_prodi']; ?></div>
                <div class="card-body">
                    <?php while ($sp = mysqli_fetch_assoc($q_prodi)): 
                        $persen = ($total_dok_all > 0) ? round(($sp['jumlah'] / $total_dok_all) * 100) : 0;
                    ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?= htmlspecialchars($sp['nama_prodi']); ?></span>
                                <span class="fw-bold"><?= $sp['jumlah']; ?> <?= $lang['docs_unit']; ?> (<?= $persen; ?>%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?= $persen; ?>%;"></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold"><?= $lang['chart_kat']; ?></div>
                <div class="card-body">
                    <?php foreach ($stat_kategori as $sk): 
                        $persen_kat = ($total_dok_all > 0) ? round(($sk['jumlah'] / $total_dok_all) * 100) : 0;
                    ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?= htmlspecialchars($sk['nama']); ?></span>
                                <span class="fw-bold"><?= $sk['jumlah']; ?> <?= $lang['docs_unit']; ?> (<?= $persen_kat; ?>%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?= $persen_kat; ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold"><?= $lang['doc_list']; ?></span>
            <span class="badge bg-light text-dark border"><?= $lang['found']; ?>: <?= $total_filtered; ?> <?= $lang['docs_unit']; ?></span>
        </div>
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 mb-3">
                <input type="hidden" name="module" value="dashboard">
                <div class="col-md-4">
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="<?= $lang['search_ph']; ?>" value="<?= htmlspecialchars($keyword); ?>">
                </div>
                <div class="col-md-2">
                    <select name="tahun" class="form-select form-select-sm">
                        <option value=""><?= $lang['all_years']; ?></option>
                        <?php while ($t = mysqli_fetch_assoc($tahun_dropdown)): ?>
                            <option value="<?= $t['tahun']; ?>" <?= ($tahun == $t['tahun']) ? 'selected' : ''; ?>><?= $t['tahun']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="kategori" class="form-select form-select-sm">
                        <option value=""><?= $lang['all_kat']; ?></option>
                        <?php foreach ($semua_kategori as $kat): ?>
                            <option value="<?= $kat; ?>" <?= ($kategori === $kat) ? 'selected' : ''; ?>><?= $kat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="prodi" class="form-select form-select-sm">
                        <option value=""><?= $lang['all_prodi']; ?></option>
                        <?php while ($p = mysqli_fetch_assoc($prodi_dropdown)): ?>
                            <option value="<?= $p['id']; ?>" <?= ($prodi == $p['id']) ? 'selected' : ''; ?>><?= $p['nama_prodi']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><?= $lang['btn_search']; ?></button>
                    <a href="?module=dashboard" class="btn btn-outline-secondary btn-sm" title="Reset">↺</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th><?= $lang['th_title']; ?></th>
                            <th><?= $lang['th_author']; ?></th>
                            <th><?= $lang['th_year']; ?></th>
                            <th><?= $lang['th_kat']; ?></th>
                            <th><?= $lang['th_prodi']; ?></th>
                            <th><?= $lang['th_action']; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = $offset + 1; while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['judul']); ?></td>
                            <td><?= htmlspecialchars($row['penulis']); ?></td>
                            <td><?= $row['tahun']; ?></td>
                            <td><span class="badge bg-secondary"><?= $row['kategori']; ?></span></td>
                            <td><?= htmlspecialchars($row['nama_prodi']); ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="?module=detail&id=<?= $row['id']; ?>" class="btn btn-info btn-sm text-white">PDF</a>
                                    <a href="?module=edit&id=<?= $row['id']; ?>" class="btn btn-warning btn-sm"><?= $lang['btn_edit']; ?></a>
                                    <a href="?module=hapus&id=<?= $row['id']; ?>" class="btn btn-danger btn-sm"><?= $lang['btn_delete']; ?></a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($total_filtered === 0): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4"><?= $lang['no_data']; ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_filtered > 0): 
                $start_data = $offset + 1;
                $end_data   = min($offset + $limit, $total_filtered);
                $filter_url = "&keyword=" . urlencode($keyword) . "&tahun=" . urlencode($tahun) . "&kategori=" . urlencode($kategori) . "&prodi=" . urlencode($prodi);
            ?>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-3 pt-3 border-top">
                <small class="text-muted mb-2 mb-md-0">
                    <strong><?= $start_data; ?>–<?= $end_data; ?></strong> / <strong><?= $total_filtered; ?></strong> <?= $lang['docs_unit']; ?>
                </small>

                <?php if ($total_pages > 1): ?>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?module=dashboard&page=<?= $page - 1 . $filter_url; ?>">«</a>
                        </li>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= ($i === $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?module=dashboard&page=<?= $i . $filter_url; ?>"><?= $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?module=dashboard&page=<?= $page + 1 . $filter_url; ?>">»</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>