<?php
session_start();
require 'koneksi.php';

function tampilAdminDitolak($pesan, $linkTujuan = 'index.php', $teksLink = 'Kembali ke Beranda') {
    echo "<!DOCTYPE html PUBLIC \"-//W3C//DTD XHTML 1.0 Strict//EN\"\n";
    echo "    \"http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd\">\n";
    echo "<html xmlns=\"http://www.w3.org/1999/xhtml\" xml:lang=\"id\" lang=\"id\">\n";
    echo "<head>\n";
    echo "<meta http-equiv=\"Content-Type\" content=\"application/xhtml+xml; charset=UTF-8\" />\n";
    echo "<title>AtmaFess — Akses Ditolak</title>\n";
    echo "<link rel=\"stylesheet\" type=\"text/css\" href=\"css/style.css\" />\n";
    echo "</head>\n";
    echo "<body class=\"halaman-login\">\n";
    echo "<div class=\"login-container\"><div class=\"login-card\" style=\"text-align:center;\">\n";
    echo "<h3>" . htmlspecialchars($pesan) . "</h3>\n";
    echo "<p style=\"margin-top:16px;\"><a href=\"" . htmlspecialchars($linkTujuan) . "\" class=\"btn-login\" style=\"display:inline-block;text-decoration:none;\">" . htmlspecialchars($teksLink) . "</a></p>\n";
    echo "<p class=\"register-link\"><a href=\"index.php\">Beranda</a> | <a href=\"profil.php\">Profil Saya</a></p>\n";
    echo "</div></div>\n";
    echo "</body>\n";
    echo "</html>\n";
    exit;
}

if (!isset($_SESSION['id_user'])) {
    tampilAdminDitolak("Anda belum login! Silakan login terlebih dahulu.", "login.xhtml", "Ke Halaman Login");
}

if (($_SESSION['role'] ?? 'user') !== 'admin') {
    tampilAdminDitolak(
        "Anda bukan admin! Halaman ini khusus untuk administrator AtmaFess.",
        "index.php",
        "Kembali ke Beranda"
    );
}

$activeTab = $_GET['tab'] ?? 'menfess';
$validTabs = array('menfess', 'announcement', 'reports');
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'menfess';
}

$editId   = (int)($_GET['edit_id'] ?? 0);
$editData = null;

if ($editId > 0) {
    $stmtEdit = mysqli_prepare(
        $conn,
        "SELECT id_menfess, kategori, identitas, isi_pesan, status FROM menfess WHERE id_menfess = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtEdit, "i", $editId);
    mysqli_stmt_execute($stmtEdit);
    $resEdit  = mysqli_stmt_get_result($stmtEdit);
    $editData = mysqli_fetch_assoc($resEdit);
    mysqli_stmt_close($stmtEdit);
}

$sqlMenfess = "SELECT m.id_menfess, m.kategori, m.identitas, m.isi_pesan, m.status, m.created_at, u.username
               FROM menfess m
               LEFT JOIN users u ON m.id_user = u.id_user
               ORDER BY m.created_at DESC, m.id_menfess DESC";
$resMenfess = mysqli_query($conn, $sqlMenfess);

$sqlReports = "SELECT r.id_report, r.id_menfess, r.alasan, r.status_report, r.created_at,
                      u.username AS pelapor, m.isi_pesan
               FROM reports r
               LEFT JOIN users u ON r.id_pelapor = u.id_user
               LEFT JOIN menfess m ON r.id_menfess = m.id_menfess
               ORDER BY r.created_at DESC, r.id_report DESC";
$resReports = mysqli_query($conn, $sqlReports);

$resAnn = mysqli_query(
    $conn,
    "SELECT id_announcement, judul, isi_announcement, created_at
     FROM announcements
     ORDER BY created_at DESC, id_announcement DESC"
);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
    <meta http-equiv="Content-Type" content="application/xhtml+xml; charset=UTF-8" />
    <title>AtmaFess — Panel Admin</title>
    <link rel="stylesheet" type="text/css" href="css/style.css" />
    <script type="text/javascript" src="js/script.js"></script>
</head>
<body>

    <div id="navbar">
        <div class="container nav-content">
            <div class="logo">
                <a href="index.php">AtmaFess <img src="images/maskot.png" alt="Logo AtmaFess"
                    style="width: 40px; height: 40px; max-width: 40px; object-fit: contain;" /></a>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="new_menfess.xhtml">+ New Menfess</a></li>
                <li><a href="profil.php">Profil Saya</a></li>
                <li><a href="admin.php" class="active">Admin</a></li>
                <li><a href="menfess.php?aksi=logout" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </div>

    <div class="container" style="margin-top: 28px; margin-bottom: 40px; flex: 1;">

        <div class="card" style="padding: 16px 20px;">
            <ul class="nav-links" style="gap: 10px;">
                <li><a href="admin.php?tab=menfess" class="<?php echo ($activeTab === 'menfess') ? 'active' : ''; ?>" style="color: #263826; background-color: <?php echo ($activeTab === 'menfess') ? '#f2c94c' : '#e8f5e9'; ?>;">Kelola Menfess</a></li>
                <li><a href="admin.php?tab=announcement" class="<?php echo ($activeTab === 'announcement') ? 'active' : ''; ?>" style="color: #263826; background-color: <?php echo ($activeTab === 'announcement') ? '#f2c94c' : '#e8f5e9'; ?>;">Announcement (!INFO)</a></li>
                <li><a href="admin.php?tab=reports" class="<?php echo ($activeTab === 'reports') ? 'active' : ''; ?>" style="color: #263826; background-color: <?php echo ($activeTab === 'reports') ? '#f2c94c' : '#e8f5e9'; ?>;">Laporan (Reports)</a></li>
            </ul>
        </div>

        <?php if ($editData): ?>
            <div class="card" style="border-top: 5px solid #e0ac2b;">
                <h2>Edit Menfess #<?php echo (int)$editData['id_menfess']; ?></h2>
                <p class="subtitle">Perbarui isi pesan menfess (akan otomatis menandai laporan terkait sebagai selesai).</p>
                <form action="menfess.php" method="post">
                    <input type="hidden" name="aksi" value="admin_edit_menfess" />
                    <input type="hidden" name="id_menfess" value="<?php echo (int)$editData['id_menfess']; ?>" />

                    <div class="form-group">
                        <label for="isi_pesan">Isi Menfess:</label>
                        <textarea id="isi_pesan" name="isi_pesan" rows="4" required="required"><?php echo htmlspecialchars($editData['isi_pesan']); ?></textarea>
                    </div>

                    <div class="admin-inline-controls">
                        <input type="submit" value="Simpan Perubahan" class="btn-inline-action" />
                        <a href="admin.php?tab=menfess" class="btn-edit">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($activeTab === 'menfess'): ?>
            <div class="card">
                <h2>Kelola Menfess 🛡️</h2>
                <p class="subtitle">Moderasi status, edit isi, atau hapus menfess mahasiswa.</p>
                <?php if ($resMenfess && mysqli_num_rows($resMenfess) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pengirim</th>
                                <th>Kategori</th>
                                <th>Isi Menfess</th>
                                <th>Status</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = mysqli_fetch_assoc($resMenfess)): ?>
                                <tr>
                                    <td><?php echo (int)$m['id_menfess']; ?></td>
                                    <td><?php echo htmlspecialchars(($m['identitas'] === 'Publik' && !empty($m['username'])) ? $m['username'] . ' (Publik)' : 'Anonim'); ?></td>
                                    <td><?php echo htmlspecialchars($m['kategori']); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($m['isi_pesan'])); ?></td>
                                    <td><?php echo htmlspecialchars($m['status']); ?></td>
                                    <td><?php echo htmlspecialchars($m['created_at']); ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="admin.php?tab=menfess&amp;edit_id=<?php echo (int)$m['id_menfess']; ?>" class="btn-edit">Edit</a>
                                            <form action="menfess.php" method="post" onsubmit="return confirm('Hapus menfess ini?');">
                                                <input type="hidden" name="aksi" value="admin_hapus_menfess" />
                                                <input type="hidden" name="id_menfess" value="<?php echo (int)$m['id_menfess']; ?>" />
                                                <input type="submit" value="Hapus" class="btn-delete" />
                                            </form>
                                        </div>
                                        <form action="menfess.php" method="post" class="admin-inline-controls">
                                            <input type="hidden" name="aksi" value="admin_ubah_status" />
                                            <input type="hidden" name="id_menfess" value="<?php echo (int)$m['id_menfess']; ?>" />
                                            <select name="status">
                                                <option value="tampil" <?php echo ($m['status'] === 'tampil') ? 'selected="selected"' : ''; ?>>tampil</option>
                                                <option value="approved" <?php echo ($m['status'] === 'approved') ? 'selected="selected"' : ''; ?>>approved</option>
                                                <option value="pending" <?php echo ($m['status'] === 'pending') ? 'selected="selected"' : ''; ?>>pending</option>
                                                <option value="rejected" <?php echo ($m['status'] === 'rejected') ? 'selected="selected"' : ''; ?>>rejected</option>
                                            </select>
                                            <input type="submit" value="Ubah Status" class="btn-inline-action" />
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Belum ada data menfess.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($activeTab === 'announcement'): ?>
            <div class="card">
                <h2>Buat Announcement (!INFO) 📢</h2>
                <p class="subtitle">Pengumuman akan tampil di timeline beranda dengan format !INFO.</p>
                <form action="menfess.php" method="post">
                    <input type="hidden" name="aksi" value="buat_announcement" />

                    <div class="form-group">
                        <label for="judul">Judul Pengumuman:</label>
                        <input type="text" id="judul" name="judul" required="required" />
                    </div>

                    <div class="form-group">
                        <label for="isi_announcement">Isi Pengumuman:</label>
                        <textarea id="isi_announcement" name="isi_announcement" rows="3" required="required"></textarea>
                    </div>

                    <input type="submit" value="Publikasikan Announcement" class="btn-primary" />
                </form>
            </div>

            <div class="card">
                <h3>Daftar Announcement (!INFO) 📢</h3>
                <?php if ($resAnn && mysqli_num_rows($resAnn) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Judul</th>
                                <th>Isi (!INFO)</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($ann = mysqli_fetch_assoc($resAnn)): ?>
                                <tr>
                                    <td><?php echo (int)$ann['id_announcement']; ?></td>
                                    <td><?php echo htmlspecialchars($ann['judul']); ?></td>
                                    <td>!INFO <?php echo htmlspecialchars($ann['isi_announcement']); ?></td>
                                    <td><?php echo htmlspecialchars($ann['created_at']); ?></td>
                                    <td>
                                        <div class="actions">
                                            <form action="menfess.php" method="post" onsubmit="return confirm('Hapus announcement ini?');">
                                                <input type="hidden" name="aksi" value="admin_hapus_announcement" />
                                                <input type="hidden" name="id_announcement" value="<?php echo (int)$ann['id_announcement']; ?>" />
                                                <input type="submit" value="Hapus" class="btn-delete" />
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Belum ada announcement.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($activeTab === 'reports'): ?>
            <div class="card">
                <h2>Daftar Laporan (Reports) 🚨</h2>
                <?php if ($resReports && mysqli_num_rows($resReports) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>ID Menfess</th>
                                <th>Pelapor</th>
                                <th>Alasan</th>
                                <th>Status</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysqli_fetch_assoc($resReports)): ?>
                                <tr>
                                    <td><?php echo (int)$r['id_report']; ?></td>
                                    <td>#<?php echo (int)$r['id_menfess']; ?></td>
                                    <td><?php echo htmlspecialchars($r['pelapor'] ?? 'User'); ?></td>
                                    <td><?php echo htmlspecialchars($r['alasan']); ?></td>
                                    <td><?php echo htmlspecialchars($r['status_report']); ?></td>
                                    <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Belum ada laporan masuk.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <div id="footer">
        <p>&copy; 2026 AtmaFess — All Right Reserved</p>
    </div>

</body>
</html>