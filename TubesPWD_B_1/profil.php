<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.xhtml");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

$query = mysqli_prepare(
    $conn,
    "SELECT nama, username, email, foto_profil, role FROM users WHERE id_user = ? LIMIT 1"
);
mysqli_stmt_bind_param($query, "i", $id_user);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$user  = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($query);

if (!$user) {
    die("Data pengguna tidak ditemukan!");
}

$templateProfil = 'images/profile template.png';
$fotoProfil = $templateProfil;
$punyaFotoCustom = false;

if (!empty($user['foto_profil'])) {
    $namaFileAman = basename($user['foto_profil']);
    if (file_exists(__DIR__ . '/uploads/profil/' . $namaFileAman)) {
        $fotoProfil = 'uploads/profil/' . $namaFileAman;
        $punyaFotoCustom = true;
    } elseif (file_exists(__DIR__ . '/images/' . $namaFileAman)) {
        $fotoProfil = 'images/' . $namaFileAman;
        $punyaFotoCustom = (strtolower($namaFileAman) !== 'profile template.png');
    }
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
    <meta http-equiv="Content-Type" content="application/xhtml+xml; charset=UTF-8" />
    <title>AtmaFess — Profil Saya</title>
    <link rel="stylesheet" type="text/css" href="css/style.css" />
    <script type="text/javascript" src="js/script.js"></script>
</head>
<body>

    <!-- Navbar -->
    <div id="navbar">
        <div class="container nav-content">
            <div class="logo">
                <a href="index.php">AtmaFess <img src="images/maskot.png" alt="Logo AtmaFess"
                    style="width: 40px; height: 40px; max-width: 40px; object-fit: contain;" /></a>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="new_menfess.xhtml">+ New Menfess</a></li>
                <li><a href="profil.php" class="active">Profil Saya</a></li>
                <li><a href="admin.php">Admin</a></li>
                <li><a href="menfess.php?aksi=logout" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- Main Content: Profil Pengguna -->
    <div class="profil-container">
        <div class="profil-card">

            <!-- Header Profil -->
            <div class="profil-header">
                <div class="foto-wrapper">
                    <img src="<?php echo htmlspecialchars($fotoProfil); ?>"
                         alt="Foto Profil Pengguna"
                         class="foto-profil" />
                </div>

                <div class="profil-info">
                    <h2><?php echo htmlspecialchars($user['nama']); ?></h2>

                    <p class="profil-username">
                        @<?php echo htmlspecialchars($user['username']); ?>
                    </p>

                    <p class="profil-email">
                        <?php echo htmlspecialchars($user['email']); ?>
                    </p>

                    <span class="badge-role">
                        <?php
                        echo ($user['role'] === 'admin')
                            ? 'Administrator'
                            : 'Mahasiswa';
                        ?>
                    </span>

                    <?php if ($punyaFotoCustom): ?>
                        <form action="menfess.php" method="post" style="margin-top: 10px;"
                              onsubmit="return confirm('Hapus foto profil?');">
                            <input type="hidden" name="aksi" value="hapus_foto_profil" />
                            <input type="submit" value="Hapus Foto Profil" class="btn-delete" />
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="divider" />

            <!-- Form Edit Profil -->
            <h3>Edit Profil</h3>

            <form action="menfess.php" method="post" enctype="multipart/form-data">

                <input type="hidden" name="aksi" value="update_profil" />

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap:</label>
                    <input type="text"
                           id="nama_lengkap"
                           name="nama_lengkap"
                           value="<?php echo htmlspecialchars($user['nama']); ?>"
                           readonly="readonly" />
                </div>

                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text"
                           id="username"
                           name="username"
                           value="<?php echo htmlspecialchars($user['username']); ?>"
                           required="required" />
                </div>

                <div class="form-group">
                    <label for="email">Email Mahasiswa:</label>
                    <input type="text"
                           id="email"
                           name="email"
                           value="<?php echo htmlspecialchars($user['email']); ?>"
                           readonly="readonly" />
                </div>

                <div class="form-group">
                    <label for="foto">Ganti Foto Profil:</label>
                    <input type="file"
                           id="foto"
                           name="foto"
                           accept="image/*" />

                    <span class="form-hint">
                        Format yang didukung: JPG, JPEG, PNG, GIF, atau WEBP.
                    </span>
                </div>

                <div class="form-actions">
                    <input type="submit"
                           value="Simpan Perubahan"
                           class="btn-submit" />
                </div>

            </form>
        </div>
    </div>

    <!-- Footer -->
    <div id="footer">
        <p>&copy; 2026 AtmaFess — All Right Reserved</p>
    </div>

</body>
</html>