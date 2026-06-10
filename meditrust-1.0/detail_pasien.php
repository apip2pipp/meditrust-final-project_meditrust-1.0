<?php
include 'config/database.php';
/** @var mysqli $conn */
include 'includes/security.php';

mt_require_login();

$id = $_GET['id'] ?? '';

if (!mt_is_valid_id($id)) {
	die('ID pasien tidak valid.');
}

$stmt = mysqli_prepare($conn, 'SELECT name, nik, diagnosis FROM patients WHERE id = ? LIMIT 1');
$patientId = (int) $id;
mysqli_stmt_bind_param($stmt, 'i', $patientId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;

if (!$row) {
	die('Data pasien tidak ditemukan.');
}
?>

<h1>Detail Rekam Medis</h1>
<p>Nama: <?php echo mt_escape($row['name']); ?></p>
<p>NIK: <?php echo mt_escape(mt_decrypt_nik($row['nik'])); ?></p>
<p>Diagnosis: <?php echo nl2br(mt_escape($row['diagnosis'])); ?></p> 

<a href="dashboard.php">Kembali</a>