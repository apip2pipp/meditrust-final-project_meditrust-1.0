<?php
include 'config/database.php';
/** @var mysqli $conn */
include 'includes/security.php';

mt_require_login();

include 'includes/header.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_username = trim($_POST['username'] ?? '');

    if ($new_username !== '') {
        $update = mysqli_prepare($conn, 'UPDATE users SET username = ? WHERE id = ?');
        mysqli_stmt_bind_param($update, 'si', $new_username, $user_id);
        mysqli_stmt_execute($update);

        $_SESSION['user'] = $new_username;
        echo "Profil berhasil diperbarui!";
    }
}

$query = mysqli_prepare($conn, 'SELECT username FROM users WHERE id = ?');
mysqli_stmt_bind_param($query, 'i', $user_id);
mysqli_stmt_execute($query);
$result = mysqli_stmt_get_result($query);
$data = $result ? mysqli_fetch_assoc($result) : null;
?>

<h2>Edit Profil Pengguna</h2>
<form method="POST">
    Username: <input type="text" name="username" value="<?php echo mt_escape($data['username'] ?? ''); ?>">
    <button type="submit">Simpan</button>
</form>

<?php include 'includes/footer.php'; ?>