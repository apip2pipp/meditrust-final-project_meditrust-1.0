<?php
include 'config/database.php';
/** @var mysqli $conn */
include 'includes/security.php';

mt_require_login();

$name = trim($_GET['q'] ?? '');

if ($name === '') {
    echo '<h1>Hasil Pencarian Pasien:</h1><p>Masukkan kata kunci pencarian.</p>';
    exit();
}

$like = '%' . $name . '%';
$stmt = mysqli_prepare($conn, 'SELECT name, nik FROM patients WHERE name LIKE ? ORDER BY created_at DESC');
mysqli_stmt_bind_param($stmt, 's', $like);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<h1>Hasil Pencarian Pasien:</h1>";
while($row = mysqli_fetch_assoc($result)) {
    echo "Nama: " . mt_escape($row['name']) . " | NIK: " . mt_escape(mt_decrypt_nik($row['nik'])) . "<br>";
}
?>