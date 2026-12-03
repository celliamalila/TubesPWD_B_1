<?php
// =============================================
// BACKEND UTAMA ATMAFESS
// =============================================

session_start();
require 'koneksi.php';
require 'isi_menfess.php';

function tampilPesan($pesan, $linkTujuan = 'login.xhtml', $teksLink = 'Kembali ke Login') {
    echo "<!DOCTYPE html PUBLIC \"-//W3C//DTD XHTML 1.0 Strict//EN\"\n";
    echo "    \"http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd\">\n";
    echo "<html xmlns=\"http://www.w3.org/1999/xhtml\" xml:lang=\"id\" lang=\"id\">\n";
    echo "<head>\n";
    echo "<meta http-equiv=\"Content-Type\" content=\"application/xhtml+xml; charset=UTF-8\" />\n";
    echo "<title>AtmaFess</title>\n";
    echo "<link rel=\"stylesheet\" type=\"text/css\" href=\"css/style.css\" />\n";
    echo "</head>\n";
    echo "<body class=\"halaman-login\">\n";
    echo "<div class=\"login-container\"><div class=\"login-card\" style=\"text-align:center;\">\n";
    echo "<h3>" . htmlspecialchars($pesan) . "</h3>\n";
    echo "<p style=\"margin-top:16px;\"><a href=\"" . htmlspecialchars($linkTujuan) . "\" class=\"btn-login\" style=\"display:inline-block;text-decoration:none;\">" . htmlspecialchars($teksLink) . "</a></p>\n";
    echo "<p class=\"register-link\"><a href=\"regist.xhtml\">Daftar akun</a> | <a href=\"login.xhtml\">Login</a></p>\n";
    echo "</div></div>\n";
    echo "</body>\n";
    echo "</html>\n";
    exit;
}

// Logout via GET: menfess.php?aksi=logout
if (isset($_GET['aksi']) && $_GET['aksi'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: landing.xhtml");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tampilPesan("Akses tidak valid!", "landing.xhtml", "Ke Halaman Awal");
}

$aksi = $_POST['aksi'] ?? '';

// =============================================
// 1. SIGN UP / PENDAFTARAN
// =============================================
if ($aksi === 'register') {
    $rolePilihan = $_POST['role'] ?? 'user';
    $role        = ($rolePilihan === 'admin') ? 'admin' : 'user';
    $nama        = trim($_POST['nama'] ?? '');
    $username    = trim($_POST['username'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $konfirmasi  = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $email === '' || $password === '' || $konfirmasi === '') {
        tampilPesan("Semua kolom wajib diisi!", "regist.xhtml", "Kembali ke Pendaftaran");
    }

    if ($role === 'admin') {
        $cekAdmin = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE role = 'admin' LIMIT 1"
        );
        mysqli_stmt_execute($cekAdmin);
        mysqli_stmt_store_result($cekAdmin);

        if (mysqli_stmt_num_rows($cekAdmin) > 0) {
            mysqli_stmt_close($cekAdmin);
            tampilPesan(
                "Admin sudah ada akun! Silakan login menggunakan akun Admin yang tersedia.",
                "login.xhtml",
                "Login Admin"
            );
        }
        mysqli_stmt_close($cekAdmin);
    }

    if ($password !== $konfirmasi) {
        tampilPesan("Konfirmasi password tidak sesuai!", "regist.xhtml", "Kembali ke Pendaftaran");
    }

    if (strlen($password) < 8) {
        tampilPesan("Password minimal 8 karakter!", "regist.xhtml", "Kembali ke Pendaftaran");
    }
    if (!preg_match('/[A-Z]/', $password)) {
        tampilPesan("Password harus memiliki minimal 1 huruf besar!", "regist.xhtml", "Kembali ke Pendaftaran");
    }
    if (!preg_match('/[a-z]/', $password)) {
        tampilPesan("Password harus memiliki minimal 1 huruf kecil!", "regist.xhtml", "Kembali ke Pendaftaran");
    }
    if (!preg_match('/[0-9]/', $password)) {
        tampilPesan("Password harus memiliki minimal 1 angka!", "regist.xhtml", "Kembali ke Pendaftaran");
    }
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        tampilPesan("Password harus memiliki minimal 1 karakter khusus!", "regist.xhtml", "Kembali ke Pendaftaran");
    }

    $cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE username = ? OR email = ?");
    mysqli_stmt_bind_param($cek, "ss", $username, $email);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    if (mysqli_stmt_num_rows($cek) > 0) {
        mysqli_stmt_close($cek);
        tampilPesan("Username atau email sudah terdaftar!", "regist.xhtml", "Kembali ke Pendaftaran");
    }
    mysqli_stmt_close($cek);

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $query = mysqli_prepare(
        $conn,
        "INSERT INTO users (nama, username, email, password, role) VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($query, "sssss", $nama, $username, $email, $passwordHash, $role);

    if (mysqli_stmt_execute($query)) {
        mysqli_stmt_close($query);
        header("Location: login.xhtml");
        exit;
    } else {
        mysqli_stmt_close($query);
        tampilPesan("Pendaftaran gagal! Silakan coba kembali.", "regist.xhtml", "Coba Lagi");
    }
}

// =============================================
// 2. LOGIN (MAHASISWA & ADMIN)
// =============================================
elseif ($aksi === 'login') {
    $rolePilihan = $_POST['role'] ?? 'user';
    $username    = trim($_POST['username'] ?? '');
    $password    = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        tampilPesan("Username/email dan password wajib diisi!", "login.xhtml", "Kembali ke Login");
    }

    $query = mysqli_prepare(
        $conn,
        "SELECT id_user, nama, username, email, password, role, foto_profil FROM users WHERE username = ? OR email = ?"
    );
    mysqli_stmt_bind_param($query, "ss", $username, $username);
    mysqli_stmt_execute($query);
    $hasil = mysqli_stmt_get_result($query);

    if ($user = mysqli_fetch_assoc($hasil)) {
        if (password_verify($password, $user['password'])) {

            if ($user['role'] !== $rolePilihan) {
                mysqli_stmt_close($query);

                if ($rolePilihan === 'admin') {
                    tampilPesan("Akun ini bukan terdaftar sebagai Admin!", "login.xhtml", "Kembali ke Login");
                } else {
                    tampilPesan("Silakan pilih Login sebagai Admin untuk akun ini!", "login.xhtml", "Kembali ke Login");
                }
            }

            session_regenerate_id(true);

            $_SESSION['id_user']     = $user['id_user'];
            $_SESSION['nama']        = $user['nama'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['email']       = $user['email'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['foto_profil'] = $user['foto_profil'] ?? '';

            mysqli_stmt_close($query);

            if ($user['role'] === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: index.php");
            }
            exit;

        } else {
            mysqli_stmt_close($query);
            tampilPesan("Password yang kamu masukkan salah!", "login.xhtml", "Coba Lagi");
        }
    } else {
        mysqli_stmt_close($query);
        tampilPesan("Akun belum terdaftar! Silakan daftar terlebih dahulu.", "regist.xhtml", "Daftar Akun");
    }
}

// =============================================
// 3. KIRIM MENFESS (DENGAN FILTER KATA KASAR & IDENTITAS)
// =============================================
elseif ($aksi === 'kirim_menfess') {
    if (!isset($_SESSION['id_user'])) {
        tampilPesan("Silakan login terlebih dahulu sebelum mengirim menfess.", "login.xhtml", "Login");
    }

    $id_user   = (int)$_SESSION['id_user'];
    $identitas = ($_POST['identitas'] ?? 'Anonim') === 'Publik' ? 'Publik' : 'Anonim';
    $fakultas  = trim($_POST['fakultas'] ?? '');
    $prodi     = trim($_POST['prodi'] ?? '');
    $tujuan    = trim($_POST['tujuan'] ?? '');
    $pesan     = trim($_POST['pesan'] ?? '');

    if ($fakultas === '' || $prodi === '' || $tujuan === '' || $pesan === '') {
        tampilPesan("Fakultas, Prodi, Tujuan, dan Isi Menfess wajib diisi!", "new_menfess.xhtml", "Kembali");
    }

    $kataTerdeteksi = cekKataKasar($pesan);
    if (!empty($kataTerdeteksi)) {
        tampilPesan(
            "Menfess ditolak karena mengandung kata tidak sopan / bullying: " . implode(', ', $kataTerdeteksi),
            "new_menfess.xhtml",
            "Perbaiki Menfess"
        );
    }

    if (stripos($pesan, '!AFS') !== 0) {
        $pesan = '!AFS ' . $pesan;
    }

    $kategori = $fakultas . ' - ' . $prodi;
    $query = mysqli_prepare(
        $conn,
        "INSERT INTO menfess (id_user, kategori, identitas, tujuan, isi_pesan) VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($query, "issss", $id_user, $kategori, $identitas, $tujuan, $pesan);

    if (mysqli_stmt_execute($query)) {
        mysqli_stmt_close($query);
        header("Location: index.php");
        exit;
    } else {
        mysqli_stmt_close($query);
        tampilPesan("Gagal menyimpan menfess ke database.", "new_menfess.xhtml", "Coba Lagi");
    }
}

// =============================================
// 4. USER REPORT MENFESS
// =============================================
elseif ($aksi === 'report_menfess') {
    if (!isset($_SESSION['id_user'])) {
        tampilPesan("Silakan login untuk melaporkan menfess.", "login.xhtml", "Login");
    }

    $id_menfess = (int)($_POST['id_menfess'] ?? 0);
    $id_pelapor = (int)$_SESSION['id_user'];
    $alasan     = trim($_POST['alasan'] ?? 'Konten tidak sopan / bullying');

    if ($id_menfess <= 0 || $alasan === '') {
        tampilPesan("Alasan laporan wajib diisi!", "index.php", "Kembali ke Beranda");
    }

    $query = mysqli_prepare(
        $conn,
        "INSERT INTO reports (id_menfess, id_pelapor, alasan) VALUES (?, ?, ?)"
    );
    mysqli_stmt_bind_param($query, "iis", $id_menfess, $id_pelapor, $alasan);

    if (mysqli_stmt_execute($query)) {
        mysqli_stmt_close($query);
        tampilPesan("Laporan berhasil dikirim ke Admin.", "index.php", "Kembali ke Beranda");
    } else {
        mysqli_stmt_close($query);
        tampilPesan("Gagal mengirim laporan.", "index.php", "Kembali ke Beranda");
    }
}

// =============================================
// 5. ADMIN: BUAT ANNOUNCEMENT
// =============================================
elseif ($aksi === 'buat_announcement') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        tampilPesan("Akses khusus Admin!", "login.xhtml", "Login Admin");
    }

    $judul = trim($_POST['judul'] ?? '');
    $isi   = trim($_POST['isi_announcement'] ?? '');

    if ($judul === '' || $isi === '') {
        tampilPesan("Judul dan isi announcement wajib diisi!", "admin.php", "Kembali ke Admin");
    }

    $query = mysqli_prepare(
        $conn,
        "INSERT INTO announcements (judul, isi_announcement) VALUES (?, ?)"
    );
    mysqli_stmt_bind_param($query, "ss", $judul, $isi);

    if (mysqli_stmt_execute($query)) {
        mysqli_stmt_close($query);
        tampilPesan("Announcement berhasil dipublikasikan!", "admin.php", "Kembali ke Admin");
    } else {
        mysqli_stmt_close($query);
        tampilPesan("Gagal mempublikasikan announcement.", "admin.php", "Kembali ke Admin");
    }
}

// =============================================
// 6. ADMIN: EDIT, UBAH STATUS & HAPUS MENFESS + HAPUS ANNOUNCEMENT
// =============================================
elseif ($aksi === 'admin_edit_menfess') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        tampilPesan("Akses khusus Admin!", "login.xhtml", "Login Admin");
    }

    $id_menfess = (int)($_POST['id_menfess'] ?? 0);
    $isi_baru   = trim($_POST['isi_pesan'] ?? '');

    if ($id_menfess <= 0 || $isi_baru === '') {
        tampilPesan("Data edit menfess tidak valid!", "admin.php", "Kembali ke Admin");
    }

    $query = mysqli_prepare($conn, "UPDATE menfess SET isi_pesan = ? WHERE id_menfess = ?");
    mysqli_stmt_bind_param($query, "si", $isi_baru, $id_menfess);
    mysqli_stmt_execute($query);
    mysqli_stmt_close($query);

    $upd = mysqli_prepare($conn, "UPDATE reports SET status_report = 'selesai' WHERE id_menfess = ?");
    mysqli_stmt_bind_param($upd, "i", $id_menfess);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    tampilPesan("Isi menfess berhasil diperbarui!", "admin.php", "Kembali ke Admin");
}

elseif ($aksi === 'admin_ubah_status') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        tampilPesan("Akses khusus Admin!", "login.xhtml", "Login Admin");
    }

    $id_menfess    = (int)($_POST['id_menfess'] ?? 0);
    $statusPilihan = $_POST['status'] ?? 'tampil';
    $statusValid   = array('tampil', 'approved', 'pending', 'rejected');

    if ($id_menfess <= 0 || !in_array($statusPilihan, $statusValid, true)) {
        tampilPesan("Status atau ID menfess tidak valid!", "admin.php", "Kembali ke Admin");
    }

    $query = mysqli_prepare($conn, "UPDATE menfess SET status = ? WHERE id_menfess = ?");
    mysqli_stmt_bind_param($query, "si", $statusPilihan, $id_menfess);
    mysqli_stmt_execute($query);
    mysqli_stmt_close($query);

    tampilPesan("Status menfess berhasil diubah menjadi '" . $statusPilihan . "'!", "admin.php", "Kembali ke Admin");
}

elseif ($aksi === 'admin_hapus_menfess') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        tampilPesan("Akses khusus Admin!", "login.xhtml", "Login Admin");
    }

    $id_menfess = (int)($_POST['id_menfess'] ?? 0);
    if ($id_menfess <= 0) {
        tampilPesan("ID menfess tidak valid!", "admin.php", "Kembali ke Admin");
    }

    $upd = mysqli_prepare($conn, "UPDATE reports SET status_report = 'selesai' WHERE id_menfess = ?");
    mysqli_stmt_bind_param($upd, "i", $id_menfess);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    $query = mysqli_prepare($conn, "DELETE FROM menfess WHERE id_menfess = ?");
    mysqli_stmt_bind_param($query, "i", $id_menfess);
    mysqli_stmt_execute($query);
    mysqli_stmt_close($query);

    tampilPesan("Menfess berhasil dihapus!", "admin.php", "Kembali ke Admin");
}

elseif ($aksi === 'admin_hapus_announcement') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        tampilPesan("Akses khusus Admin!", "login.xhtml", "Login Admin");
    }

    $id_announcement = (int)($_POST['id_announcement'] ?? 0);
    if ($id_announcement <= 0) {
        tampilPesan("ID announcement tidak valid!", "admin.php", "Kembali ke Admin");
    }

    $query = mysqli_prepare($conn, "DELETE FROM announcements WHERE id_announcement = ?");
    mysqli_stmt_bind_param($query, "i", $id_announcement);

    if (mysqli_stmt_execute($query)) {
        mysqli_stmt_close($query);
        tampilPesan("Announcement berhasil dihapus!", "admin.php", "Kembali ke Admin");
    } else {
        mysqli_stmt_close($query);
        tampilPesan("Gagal menghapus announcement.", "admin.php", "Kembali ke Admin");
    }
}

// =============================================
// 7. USER: UPDATE PROFIL & HAPUS FOTO PROFIL
// =============================================
elseif ($aksi === 'update_profil') {
    if (!isset($_SESSION['id_user'])) {
        tampilPesan("Silakan login terlebih dahulu!", "login.xhtml", "Login");
    }

    $id_user  = (int)$_SESSION['id_user'];
    $nama     = trim($_POST['nama_lengkap'] ?? $_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');

    if ($nama === '' || $username === '' || $email === '') {
        tampilPesan("Nama lengkap, username, dan email wajib diisi!", "profil.php", "Kembali ke Profil");
    }

    $cekDuplikat = mysqli_prepare(
        $conn,
        "SELECT id_user FROM users WHERE (username = ? OR email = ?) AND id_user <> ? LIMIT 1"
    );
    mysqli_stmt_bind_param($cekDuplikat, "ssi", $username, $email, $id_user);
    mysqli_stmt_execute($cekDuplikat);
    mysqli_stmt_store_result($cekDuplikat);

    if (mysqli_stmt_num_rows($cekDuplikat) > 0) {
        mysqli_stmt_close($cekDuplikat);
        tampilPesan("Username atau email sudah digunakan oleh akun lain!", "profil.php", "Kembali ke Profil");
    }
    mysqli_stmt_close($cekDuplikat);

    $namaFileBaru = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            tampilPesan("Gagal mengunggah foto profil.", "profil.php", "Kembali ke Profil");
        }

        $ekstensiDiizinkan = array('jpg', 'jpeg', 'png', 'gif', 'webp');
        $ekstensi = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

        if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
            tampilPesan("Format foto harus JPG, JPEG, PNG, GIF, atau WEBP!", "profil.php", "Kembali ke Profil");
        }

        if (!is_dir(__DIR__ . '/images')) {
            mkdir(__DIR__ . '/images', 0775, true);
        }

        $namaFileBaru = 'profil_' . $id_user . '_' . time() . '.' . $ekstensi;
        $tujuanUpload = __DIR__ . '/images/' . $namaFileBaru;

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuanUpload)) {
            tampilPesan("Gagal menyimpan file foto ke folder images.", "profil.php", "Kembali ke Profil");
        }
    }

    if ($namaFileBaru !== null) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET nama = ?, username = ?, email = ?, foto_profil = ? WHERE id_user = ?"
        );
        mysqli_stmt_bind_param($stmt, "ssssi", $nama, $username, $email, $namaFileBaru, $id_user);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET nama = ?, username = ?, email = ? WHERE id_user = ?"
        );
        mysqli_stmt_bind_param($stmt, "sssi", $nama, $username, $email, $id_user);
    }

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $_SESSION['nama']     = $nama;
        $_SESSION['username'] = $username;
        $_SESSION['email']    = $email;
        if ($namaFileBaru !== null) {
            $_SESSION['foto_profil'] = $namaFileBaru;
        }
        tampilPesan("Profil berhasil diperbarui!", "profil.php", "Kembali ke Profil");
    } else {
        mysqli_stmt_close($stmt);
        tampilPesan("Gagal memperbarui profil ke database.", "profil.php", "Kembali ke Profil");
    }
}

elseif ($aksi === 'hapus_foto_profil') {
    if (!isset($_SESSION['id_user'])) {
        tampilPesan("Silakan login terlebih dahulu!", "login.xhtml", "Login");
    }

    $id_user = (int)$_SESSION['id_user'];

    $cekFoto = mysqli_prepare(
        $conn,
        "SELECT foto_profil FROM users WHERE id_user = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($cekFoto, "i", $id_user);
    mysqli_stmt_execute($cekFoto);
    $resFoto  = mysqli_stmt_get_result($cekFoto);
    $dataFoto = mysqli_fetch_assoc($resFoto);
    mysqli_stmt_close($cekFoto);

    if ($dataFoto && !empty($dataFoto['foto_profil'])) {
        $namaFileLama   = basename($dataFoto['foto_profil']);
        $fileImagesLama = __DIR__ . '/images/' . $namaFileLama;
        $fileUploadLama = __DIR__ . '/uploads/profil/' . $namaFileLama;
        $fileBawaan     = array('shifu.jpeg', 'profile template.png', 'profile.jpeg', 'maskot.png');

        if (!in_array(strtolower($namaFileLama), $fileBawaan, true)) {
            if (file_exists($fileImagesLama)) {
                @unlink($fileImagesLama);
            }
            if (file_exists($fileUploadLama)) {
                @unlink($fileUploadLama);
            }
        }
    }

    $kosong = '';
    $stmtHapus = mysqli_prepare(
        $conn,
        "UPDATE users SET foto_profil = ? WHERE id_user = ?"
    );
    mysqli_stmt_bind_param($stmtHapus, "si", $kosong, $id_user);

    if (mysqli_stmt_execute($stmtHapus)) {
        mysqli_stmt_close($stmtHapus);
        $_SESSION['foto_profil'] = '';
        tampilPesan("Foto profil berhasil dihapus!", "profil.php", "Kembali ke Profil");
    } else {
        mysqli_stmt_close($stmtHapus);
        tampilPesan("Gagal menghapus foto profil.", "profil.php", "Kembali ke Profil");
    }
}

else {
    tampilPesan("Proses tidak dikenali!", "landing.xhtml", "Ke Halaman Awal");
}
?>