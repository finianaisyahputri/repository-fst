<?php
if (session_id() == '') {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_repository_fst";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>