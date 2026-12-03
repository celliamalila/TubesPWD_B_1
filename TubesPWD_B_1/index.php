<?php
session_start();
require 'koneksi.php';

// Ambil filter opsional dari GET
$filterIdentitas = $_GET['filter_identitas'] ?? 'Semua';
$filterFakultas  = $_GET['filter_fakultas'] ?? 'Semua';
$filterProdi     = $_GET['filter_prodi'] ?? 'Semua';

$sqlMenfess = "SELECT m.id_menfess, m.id_user, m.kategori, m.identitas, m.tujuan, m.isi_pesan, m.status, m.created_at, u.username, u.nama, u.role
               FROM menfess m
               LEFT JOIN users u ON m.id_user = u.id_user
               WHERE m.status IN ('tampil', 'approved')";

if ($filterIdentitas === 'Anonim' || $filterIdentitas === 'Publik') {
    $identitasEsc = mysqli_real_escape_string($conn, $filterIdentitas);
    $sqlMenfess .= " AND m.identitas = '" . $identitasEsc . "'";
}

if ($filterFakultas !== 'Semua' && $filterFakultas !== '') {
    $fakultasEsc = mysqli_real_escape_string($conn, $filterFakultas);
    $sqlMenfess .= " AND m.kategori LIKE '" . $fakultasEsc . " - %'";
}

if ($filterProdi !== 'Semua' && $filterProdi !== '') {
    $prodiEsc = mysqli_real_escape_string($conn, $filterProdi);
    $sqlMenfess .= " AND m.kategori LIKE '% - " . $prodiEsc . "'";
}

$sqlMenfess .= " ORDER BY m.created_at DESC, m.id_menfess DESC";
$resMenfess = mysqli_query($conn, $sqlMenfess);

$feedItems = array();

if ($resMenfess) {
    while ($row = mysqli_fetch_assoc($resMenfess)) {
        if ($row['identitas'] === 'Publik' && !empty($row['username'])) {
            $pengirimTampil = $row['username'] . ' (Publik)';
        } else {
            $pengirimTampil = 'Anonim';
        }

        // Menfess selalu !AFS (baik dari user maupun admin)
        $isiBersih = preg_replace('/^!AFS\s*/i', '', (string)$row['isi_pesan']);
        $isiAfs    = '!AFS ' . $isiBersih;

        $feedItems[] = array(
            'tipe'       => 'menfess',
            'id'         => (int)$row['id_menfess'],
            'pengirim'   => $pengirimTampil,
            'tujuan'     => trim((string)($row['tujuan'] ?? '')),
            'kategori'   => (string)$row['kategori'],
            'judul'      => '',
            'isi'        => $isiAfs,
            'is_info'    => false,
            'created_at' => (string)$row['created_at']
        );
    }
}

$tampilkanInfo = ($filterIdentitas === 'Semua');
if ($tampilkanInfo) {
    $sqlInfo = "SELECT id_announcement, judul, isi_announcement, created_at
                FROM announcements
                ORDER BY created_at DESC, id_announcement DESC";
    $resInfo = mysqli_query($conn, $sqlInfo);

    if ($resInfo) {
        while ($info = mysqli_fetch_assoc($resInfo)) {
            $isiInfo = trim((string)$info['isi_announcement']);
            if (stripos($isiInfo, '!INFO') !== 0) {
                $isiInfo = '!INFO ' . $isiInfo;
            }

            $feedItems[] = array(
                'tipe'       => 'announcement',
                'id'         => (int)$info['id_announcement'],
                'pengirim'   => '!INFO',
                'tujuan'     => '',
                'kategori'   => 'Pengumuman Admin',
                'judul'      => (string)$info['judul'],
                'isi'        => $isiInfo,
                'is_info'    => true,
                'created_at' => (string)$info['created_at']
            );
        }
    }
}

usort($feedItems, function ($a, $b) {
    $timeA = strtotime($a['created_at']) ?: 0;
    $timeB = strtotime($b['created_at']) ?: 0;
    if ($timeA === $timeB) {
        return $b['id'] <=> $a['id'];
    }
    return $timeB <=> $timeA;
});

$daftarFakultas = ['FTI', 'Teknik', 'FBE', 'Hukum', 'FISIP', 'Kedokteran', 'Teknobiologi'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
    <meta http-equiv="Content-Type" content="application/xhtml+xml; charset=UTF-8" />
    <title>AtmaFess — Beranda Timeline</title>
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
                <li><a href="index.php" class="active">Beranda</a></li>
                <li><a href="new_menfess.xhtml">+ New Menfess</a></li>
                <li><a href="profil.php">Profil Saya</a></li>
                <li><a href="admin.php">Admin</a></li>
                <li><a href="menfess.php?aksi=logout" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </div>

    <div class="container main-layout-timeline">

        <div class="sidebar-filter">
            <div class="card card-filter">
                <h3>Filter Kategori 🔍</h3>
                <form action="index.php" method="get">
                    <p>
                        <strong>Identitas:</strong><br />
                        <span class="radio-group">
                            <input type="radio" id="filter_semua" name="filter_identitas" value="Semua" <?php echo ($filterIdentitas === 'Semua') ? 'checked="checked"' : ''; ?> />
                            <label for="filter_semua">Semua</label>
                            <input type="radio" id="filter_anonim" name="filter_identitas" value="Anonim" <?php echo ($filterIdentitas === 'Anonim') ? 'checked="checked"' : ''; ?> />
                            <label for="filter_anonim">Anonim</label>
                            <input type="radio" id="filter_publik" name="filter_identitas" value="Publik" <?php echo ($filterIdentitas === 'Publik') ? 'checked="checked"' : ''; ?> />
                            <label for="filter_publik">Publik</label>
                        </span>
                    </p>

                    <p>
                        <label for="filter_fakultas"><strong>Fakultas:</strong></label><br />
                        <select id="filter_fakultas" name="filter_fakultas">
                            <option value="Semua" <?php echo ($filterFakultas === 'Semua') ? 'selected="selected"' : ''; ?>>Semua Fakultas</option>
                            <?php foreach ($daftarFakultas as $fak): ?>
                                <option value="<?php echo htmlspecialchars($fak); ?>" <?php echo ($filterFakultas === $fak) ? 'selected="selected"' : ''; ?>>
                                    <?php echo htmlspecialchars($fak); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>

                    <p>
                        <label for="filter_prodi"><strong>Program Studi:</strong></label><br />
                        <select id="filter_prodi" name="filter_prodi" data-selected="<?php echo htmlspecialchars($filterProdi); ?>">
                            <option value="Semua">Semua Prodi</option>
                        </select>
                    </p>

                    <p class="submit-container">
                        <input type="submit" value="Terapkan Filter" class="btn-secondary" />
                    </p>
                </form>
            </div>
        </div>

        <div class="timeline-feed">
            <div class="feed-header">
                <h2>Timeline Menfess Terbaru 📜</h2>
                <p>Kumpulan curhatan, informasi, dan pesan dari seluruh mahasiswa Atma Jaya</p>
            </div>

            <?php if (!empty($feedItems)): ?>
                <?php foreach ($feedItems as $item): ?>
                    <?php
                        $isiAman = str_replace(
                            array("\r\n", "\r", "\n"),
                            "<br />",
                            htmlspecialchars($item['isi'])
                        );
                        $cardClass  = $item['is_info'] ? 'card menfess-item menfess-info' : 'card menfess-item';
                        $badgeClass = $item['is_info'] ? 'badge-info' : 'badge-fakultas';
                    ?>
                    <div class="<?php echo $cardClass; ?>">
                        <div class="menfess-meta">
                            <span class="badge-sender">
                                Dari: <strong><?php echo htmlspecialchars($item['pengirim']); ?></strong>
                                <?php if ($item['tipe'] === 'menfess' && $item['tujuan'] !== ''): ?>
                                    | Untuk: <strong><?php echo htmlspecialchars($item['tujuan']); ?></strong>
                                <?php endif; ?>
                                | <span class="<?php echo $badgeClass; ?>"><?php echo htmlspecialchars($item['kategori']); ?></span>
                            </span>
                        </div>
                        <div class="menfess-body">
                            <?php if ($item['tipe'] === 'announcement' && $item['judul'] !== ''): ?>
                                <span class="info-judul"><?php echo htmlspecialchars($item['judul']); ?></span>
                            <?php endif; ?>
                            <p><?php echo $isiAman; ?></p>
                        </div>
                        <div class="menfess-footer" style="flex-wrap: wrap; gap: 10px;">
                            <span class="timestamp"><?php echo htmlspecialchars($item['created_at']); ?></span>

                            <?php if ($item['tipe'] === 'menfess'): ?>
                                <form action="menfess.php" method="post" style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <input type="hidden" name="aksi" value="report_menfess" />
                                    <input type="hidden" name="id_menfess" value="<?php echo (int)$item['id']; ?>" />
                                    <input type="text" name="alasan" placeholder="Alasan report..." required="required"
                                        style="width: auto; padding: 4px 8px; font-size: 12px; border-radius: 6px;" />
                                    <input type="submit" value="Report" class="btn-delete" />
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card">
                    <p>Belum ada menfess yang ditampilkan.</p>
                </div>
            <?php endif; ?>

        </div>

    </div>

    <div id="footer">
        <p>&copy; 2026 AtmaFess — All Right Reserved</p>
    </div>

</body>
</html>