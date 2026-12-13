<?php
if (!isset($_SESSION['login'])) {
    header("Location: index.php?module=login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$pesan = '';$tipe_pesan = 'success';

if (isset($_POST['simpan_profil'])) {$nama_baru = mysqli_real_escape_string($conn, trim($_POST['nama']));

    if (!empty($nama_baru)) {
        mysqli_query($conn, "UPDATE users SET nama = '$nama_baru' WHERE id =$user_id");
        $_SESSION['nama'] =$nama_baru;
        $pesan = ($current_lang === 'en') ? "Profile updated successfully." : "Profil berhasil diperbarui.";
    }

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {$ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));$allowed_ext = array('jpg', 'jpeg', 'png', 'webp');

        if (in_array($ext,$allowed_ext)) {
            $q_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT foto FROM users WHERE id = $user_id"));
            if (!empty($q_lama['foto']) && file_exists("uploads/profil/" . $q_lama['foto'])) {
                unlink("uploads/profil/" . $q_lama['foto']);
            }

            $nama_file_foto = "user_" . $user_id . "_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], "uploads/profil/" . $nama_file_foto)) {
                mysqli_query($conn, "UPDATE users SET foto = '$nama_file_foto' WHERE id =$user_id");
                $pesan = ($current_lang === 'en') ? "Name and profile photo updated!" : "Nama dan foto profil berhasil diperbarui!";
            }
        } else {
            $pesan = ($current_lang === 'en') ? "Photo format must be JPG, JPEG, PNG, or WEBP." : "Format foto harus JPG, JPEG, PNG, atau WEBP.";
            $tipe_pesan = 'danger';
        }
    }
}

$user_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));
$inisial = strtoupper(substr(trim($user_data['nama']), 0, 1));
?>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span><?= $lang['profil_title']; ?></span>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm"><?= $lang['back_home']; ?></a>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($pesan)): ?>
                        <div class="alert alert-<?= $tipe_pesan; ?> py-2 small"><?= $pesan; ?></div>
                    <?php endif; ?>

                    <div class="text-center mb-4">
                        <?php if (!empty($user_data['foto']) && file_exists("uploads/profil/" . $user_data['foto'])): ?>
                            <img src="uploads/profil/<?= htmlspecialchars($user_data['foto']); ?>" alt="Profil" class="rounded-circle border border-3 border-primary shadow-sm" style="width: 110px; height: 110px; object-fit: cover;">
                        <?php else: ?>
                            <div class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 110px; height: 110px; font-size: 40px;">
                                <?= $inisial; ?>
                            </div>
                        <?php endif; ?>
                        <h5 class="mt-3 mb-0"><?= htmlspecialchars($user_data['nama']); ?></h5>
                        <span class="badge <?= ($user_data['role'] === 'admin') ? 'bg-warning text-dark' : 'bg-secondary'; ?> mt-1">
                            <?= strtoupper($user_data['role']); ?>
                        </span>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label small fw-bold"><?= $lang['full_name']; ?></label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user_data['nama']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Email</label>
                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user_data['email']); ?>" readonly>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold"><?= $lang['upload_photo']; ?></label>
                            <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="?module=logout" class="btn btn-outline-danger btn-sm"><?= $lang['btn_logout']; ?></a>
                            <button type="submit" name="simpan_profil" class="btn btn-primary"><?= $lang['btn_save']; ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>