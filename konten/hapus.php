<?php
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?module=login");
    exit;
}

$id   = (int) $_GET['id'];
$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT file_pdf FROM dokumen WHERE id = $id"));

if ($data) {
    $file_path = "uploads/pdf/" . $data['file_pdf'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    mysqli_query($conn, "DELETE FROM dokumen WHERE id = $id");
}

header("Location: index.php?module=dashboard");
exit;
?>