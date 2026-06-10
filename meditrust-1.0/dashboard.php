<?php
include 'config/database.php';
/** @var mysqli $conn */
include 'includes/security.php';
mt_require_login();
include 'includes/header.php';
?>

<h2>Dashboard Dokter</h2>
<p>Selamat bekerja, <?php echo mt_escape($_SESSION['user'] ?? 'Dokter'); ?>!</p>

<h3>Daftar Pasien Terbaru:</h3>
<ul>
<?php
$query = "SELECT id, name FROM patients";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    echo "<li>" . mt_escape($row['name']) . " - <a href='detail_pasien.php?id=" . (int) $row['id'] . "'>Lihat Detail</a></li>";
}
?>
</ul>

<?php include 'includes/footer.php'; ?>