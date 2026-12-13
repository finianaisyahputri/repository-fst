<?php
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?module=login");
    exit;
}

$error = '';
if (isset($_POST['simpan'])) {
    $judul       = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis     = mysqli_real_escape_string($conn, $_POST['penulis']);
    $tahun       = (int) $_POST['tahun'];
    $kategori    = mysqli_real_escape_string($conn, $_POST['kategori']);
    $prodi_id    = (int) $_POST['prodi_id'];
    $abstrak     = mysqli_real_escape_string($conn, $_POST['abstrak']);
    $uploaded_by = (int) $_SESSION['user_id'];

    $file_name = $_FILES['file_pdf']['name'];
    $file_tmp  = $_FILES['file_pdf']['tmp_name'];
    $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if ($ext !== 'pdf') {
        $error = ($current_lang === 'en') ? "Uploaded file must be in PDF format!" : "File yang diunggah wajib berformat PDF!";
    } else {
        $new_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $file_name);
        $target   = "uploads/pdf/" . $new_name;

        if (move_uploaded_file($file_tmp, $target)) {
            $sql = "INSERT INTO dokumen (judul, penulis, tahun, kategori, prodi_id, abstrak, file_pdf, uploaded_by) 
                    VALUES ('$judul', '$penulis', '$tahun', '$kategori', '$prodi_id', '$abstrak', '$new_name', '$uploaded_by')";
            mysqli_query($conn, $sql);
            header("Location: index.php?module=dashboard");
            exit;
        } else {
            $error = ($current_lang === 'en') ? "Failed to upload file to server." : "Gagal mengunggah file ke server.";
        }
    }
}

$prodi_list = mysqli_query($conn, "SELECT * FROM prodi ORDER BY nama_prodi ASC");
?>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold"><?= $lang['add_doc_title']; ?></div>
                <div class="card-body p-4">
                    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= $error; ?></div><?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label"><?= $lang['doc_title_lbl']; ?></label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label"><?= $lang['author_lbl']; ?></label>
                                <input type="text" name="penulis" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><?= $lang['year_lbl']; ?></label>
                                <input type="number" name="tahun" class="form-control" min="1990" max="2030" value="<?= date('Y'); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><?= $lang['cat_lbl']; ?></label>
                                <select name="kategori" class="form-select" required>
                                    <option value="Jurnal">Jurnal</option>
                                    <option value="Skripsi">Skripsi</option>
                                    <option value="Penelitian">Penelitian</option>
                                    <option value="Artikel">Artikel</option>
                                    <option value="Laporan">Laporan</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><?= $lang['prodi_lbl']; ?></label>
                                <select name="prodi_id" class="form-select" required>
                                    <?php while ($p = mysqli_fetch_assoc($prodi_list)): ?>
                                        <option value="<?= $p['id']; ?>"><?= $p['nama_prodi']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?= $lang['abstract_lbl']; ?></label>
                            <textarea name="abstrak" rows="4" class="form-control" required></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label"><?= $lang['pdf_file_lbl']; ?></label>
                            <input type="file" name="file_pdf" class="form-control" accept=".pdf" required>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="?module=dashboard" class="btn btn-secondary"><?= $lang['btn_back']; ?></a>
                            <button type="submit" name="simpan" class="btn btn-success"><?= $lang['btn_save_upload']; ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>