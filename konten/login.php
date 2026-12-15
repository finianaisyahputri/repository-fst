<?php
if (isset($_POST['login'])) {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']);

    $result = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        if ($password === $row['password']) {
            $_SESSION['login']   = true;
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['nama']    = $row['nama'];
            $_SESSION['role']    = $row['role'];

            if (!empty($_GET['return']) && strpos($_GET['return'], 'index.php') === 0) {
                header("Location: " . $_GET['return']);
                exit;
            }
            if ($row['role'] === 'admin') {
                header("Location: index.php?module=dashboard");
            } else {
                header("Location: index.php");
            }
            exit;
        }
    }
    $error = "Email atau password salah!";
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-4">Login Repository FST</h4>
                    <?php if (!empty($_GET['return']) || !empty($_GET['action'])): ?>
                        <div class="alert alert-info small">
                            <?= $current_lang === 'en'
                                ? 'Please login or register to continue using this feature.'
                                : 'Silakan login atau daftar untuk melanjutkan menggunakan fitur ini.'; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
                    </form>
                    <p class="text-center mt-3 mb-0">Belum punya akun? <a href="?module=register<?= !empty($_GET['return']) ? '&return=' . urlencode($_GET['return']) : ''; ?>">Daftar</a></p>
                </div>
            </div>
        </div>
    </div>
</div>