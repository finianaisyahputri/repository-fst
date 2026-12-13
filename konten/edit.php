<?php
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?module=login");
    exit;
}

$id   = (int) $_GET['id'];
$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM dokumen WHERE id = $id"));

if (!$data) {
    header("Location: index.php?module=dashboard");
    exit;
}

if (isset($_POST['update'])) {
    $judul    = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis  = mysqli_real_escape_string($conn, $_POST['penulis']);
    $tahun    = (int) $_POST['tahun'];
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $prodi_id = (int) $_POST['prodi_id'];
    $abstrak  = mysqli_real_escape_string($conn, $_POST['abstrak']);
    $file_pdf = $data['file_pdf'];

    if (!empty($_FILES['file_pdf']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file_pdf']['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            if (file_exists("uploads/pdf/" . $file_pdf)) {
                unlink("uploads/pdf/" . $file_pdf);
            }
            $file_pdf = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['file_pdf']['name']);
            move_uploaded_file($_FILES['file_pdf']['tmp_name'], "uploads/pdf/" . $file_pdf);
        }
    }

    $sql = "UPDATE dokumen SET judul='$judul', penulis='$penulis', tahun='$tahun', kategori='$kategori', 
            prodi_id='$prodi_id', abstrak='$abstrak', file_pdf='$file_pdf' WHERE id=$id";
    mysqli_query($conn, $sql);
    header("Location: index.php?module=dashboard");
    exit;
}

$prodi_list = mysqli_query($conn, "SELECT * FROM prodi ORDER BY nama_prodi ASC");
?>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-warning fw-bold"><?= $lang['edit_doc_title']; ?></div>
                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label"><?= $lang['doc_title_lbl']; ?></label>
                            <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($data['judul']); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label"><?= $lang['author_lbl']; ?></label>
                                <input type="text" name="penulis" class="form-control" value="<?= htmlspecialchars($data['penulis']); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><?= $lang['year_lbl']; ?></label>
                                <input type="number" name="tahun" class="form-control" value="<?= $data['tahun']; ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><?= $lang['cat_lbl']; ?></label>
                                <select name="kategori" class="form-select">
                                    <?php foreach (array('Jurnal', 'Skripsi', 'Penelitian', 'Artikel', 'Laporan') as $kat): ?>
                                        <option value="<?= $kat; ?>" <?= ($data['kategori'] === $kat) ? 'selected' : ''; ?>><?= $kat; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><?= $lang['prodi_lbl']; ?></label>
                                <select name="prodi_id" class="form-select">
                                    <?php while ($p = mysqli_fetch_assoc($prodi_list)): ?>
                                        <option value="<?= $p['id']; ?>" <?= ($data['prodi_id'] == $p['id']) ? 'selected' : ''; ?>><?= $p['nama_prodi']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?= $lang['abstract_lbl']; ?></label>
                            <textarea name="abstrak" rows="4" class="form-control" required><?= htmlspecialchars($data['abstrak']); ?></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label"><?= $lang['pdf_edit_hint']; ?></label>
                            <input type="file" name="file_pdf" class="form-control" accept=".pdf">
                            <small class="text-muted">File: <?= $data['file_pdf']; ?></small>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="?module=dashboard" class="btn btn-secondary"><?= $lang['btn_back']; ?></a>
                            <button type="submit" name="update" class="btn btn-warning"><?= $lang['btn_update_doc']; ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>