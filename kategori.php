<?php
include 'koneksi.php';

$message = "";
$edit_kategori = null;

// CREATE
if (isset($_POST['create'])) {
    $id_kategori   = trim($_POST['id_kategori']);
    $nama_kategori = trim($_POST['nama_kategori']);

    if ($id_kategori === '' || $nama_kategori === '') {
        $message = "Data Kategori wajib diisi!";
    } else {
        $cek = $koneksi->prepare("SELECT id_kategori FROM tbl_kategori_035 WHERE id_kategori = ?");
        $cek->bind_param("s", $id_kategori);
        $cek->execute();
        $res_cek = $cek->get_result();

        if ($res_cek && $res_cek->num_rows > 0) {
            $message = "ID Kategori sudah terdaftar!";
        } else {
            $stmt = $koneksi->prepare(
                "INSERT INTO tbl_kategori_035 (id_kategori, nama_kategori) VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $id_kategori, $nama_kategori);

            if ($stmt->execute()) {
                header('Location: kategori.php?success=1');
                exit();
            } else {
                $message = "Gagal menambahkan data: " . $stmt->error;
            }
            $stmt->close();
        }
        $cek->close();
    }
}

// UPDATE
if (isset($_POST['update'])) {
    $id_kategori   = trim($_POST['id_kategori']);
    $nama_kategori = trim($_POST['nama_kategori']);

    if ($id_kategori === '' || $nama_kategori === '') {
        $message = "Semua field wajib diisi!";
    } else {
        $stmt = $koneksi->prepare(
            "UPDATE tbl_kategori_035
             SET nama_kategori = ?
             WHERE id_kategori = ?"
        );
        $stmt->bind_param("ss", $nama_kategori, $id_kategori);

        if ($stmt->execute()) {
            header('Location: kategori.php?success=1');
            exit();
        } else {
            $message = "Gagal memperbarui data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id_kategori = trim($_GET['delete']);

    $stmt = $koneksi->prepare("DELETE FROM tbl_kategori_035 WHERE id_kategori = ?");
    $stmt->bind_param("s", $id_kategori);

    if ($stmt->execute()) {
        header('Location: kategori.php?success=1');
        exit();
    } else {
        if (strpos($stmt->error, 'foreign key constraint fails') !== false) {
            $message = "Data kategori tidak dapat dihapus karena sudah digunakan pada jenis minyak.";
        } else {
            $message = "Gagal menghapus data: " . $stmt->error;
        }
    }
    $stmt->close();
}

// EDIT (ambil data ke form)
if (isset($_GET['edit'])) {
    $id_kategori = trim($_GET['edit']);

    $stmt = $koneksi->prepare("SELECT * FROM tbl_kategori_035 WHERE id_kategori = ?");
    $stmt->bind_param("s", $id_kategori);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $edit_kategori = $res->fetch_assoc();
    } else {
        $message = "Data kategori tidak ditemukan!";
    }
    $stmt->close();
}

// LIST DATA KATEGORI
$result = $koneksi->query("SELECT * FROM tbl_kategori_035 ORDER BY id_kategori ASC");
if (!$result) {
    $message = "Error query data Kategori: " . $koneksi->error;
}

// REKAP JENIS MINYAK & VOLUME/NILAI PEMBELIAN PER KATEGORI
// Catatan: di dump SQL nama tabelnya `tbl_jenis_minyak _035` (ada spasi sebelum _035)
$rekap_sql = "
    SELECT
        k.id_kategori,
        k.nama_kategori,
        COUNT(DISTINCT jm.id_jenis_minyak) AS jumlah_jenis,
        COALESCE(SUM(dp.volume_liter), 0) AS total_volume,
        COALESCE(SUM(dp.volume_liter * dp.harga_per_liter), 0) AS total_nilai_beli
    FROM tbl_kategori_035 k
    LEFT JOIN `tbl_jenis_minyak _035` jm
        ON jm.id_kategori = k.id_kategori
    LEFT JOIN tbl_detail_pembelian_035 dp
        ON dp.id_jenis_minyak = jm.id_jenis_minyak
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.id_kategori ASC
";
$rekap_result = $koneksi->query($rekap_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - EcoOil</title>
    <link rel="stylesheet" href="style.css?v=7">
    <link href="https://fonts.googleapis.com/css2?family=Playwrite+ID:wght@100..400&family=Satisfy&display=swap" rel="stylesheet">
    <style>
        nav.nav-menu {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 10px !important;
            padding: 14px 28px !important;
            margin: 0 0 22px !important;
            background: rgba(255, 232, 243, 0.96) !important;
            border-bottom: 2px solid #c084fc !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 1000 !important;
            backdrop-filter: blur(10px) !important;
        }

        nav.nav-menu a,
        nav.nav-menu a:link,
        nav.nav-menu a:visited {
            display: inline-flex !important;
            align-items: center !important;
            padding: 7px 16px !important;
            border-radius: 999px !important;
            background: #ffffff !important;
            border: 1px solid #c4b5fd !important;
            color: #7b1042 !important;
            text-decoration: none !important;
            font-family: "Playfair Display", serif !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            transition: all 0.2s ease !important;
        }

        nav.nav-menu a:hover {
            background: #ffd6e7 !important;
            border-color: #ec407a !important;
            color: #4f092b !important;
            transform: translateY(-1px) !important;
        }

        nav.nav-menu a.active,
        nav.nav-menu a.active:link,
        nav.nav-menu a.active:visited {
            background: #ec407a !important;
            border-color: #ec407a !important;
            color: #ffffff !important;
        }

        .table-responsive td.aksi a,
        .table-responsive td.aksi a:link,
        .table-responsive td.aksi a:visited {
            color: #7b1042 !important;
            font-weight: 600 !important;
            text-decoration: none !important;
        }

        .table-responsive td.aksi a:hover {
            color: #ec407a !important;
            text-decoration: underline !important;
        }

        .table-responsive td.aksi a.hapus,
        .table-responsive td.aksi a.hapus:link,
        .table-responsive td.aksi a.hapus:visited {
            color: #be185d !important;
        }
    </style>
</head>
<body>

    <nav class="nav-menu">
        <a href="mitra.php">Mitra</a>
        <a href="kategori.php" class="active">Kategori</a>
        <a href="jenis_minyak.php">Jenis Minyak</a>
        <a href="pembelian.php">Pembelian</a>
        <a href="detail_pembelian.php">Detail Pembelian</a>
        <a href="pembayaran.php">Pembayaran</a>
    </nav>

    <main class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Operasi berhasil disimpan.</div>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Tabel 1: Data Kategori -->
        <h3>Data Kategori</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Kategori</th>
                        <th>Nama Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['id_kategori']) ?></td>
                                <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                                <td class="aksi">
                                    <a href="kategori.php?edit=<?= urlencode($row['id_kategori']) ?>">Edit</a> |
                                    <a href="kategori.php?delete=<?= urlencode($row['id_kategori']) ?>"
                                       class="hapus"
                                       onclick="return confirm('Yakin ingin menghapus kategori ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty">Belum ada data kategori.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Form Tambah / Edit Kategori -->
        <section id="DataKategori">
            <h2><?= $edit_kategori ? 'Edit Data Kategori' : 'Tambahkan Data Kategori' ?></h2>

            <div class="guestbook">
                <form action="kategori.php" method="post">
                    <div class="form-group">
                        <label>ID Kategori</label>
                        <input type="text" name="id_kategori" maxlength="5"
                               placeholder="Contoh: AG006"
                               value="<?= htmlspecialchars($edit_kategori['id_kategori'] ?? '') ?>"
                               <?= $edit_kategori ? 'readonly' : 'required' ?>>
                    </div>

                    <div class="form-group">
                        <label>Nama Kategori</label>
                        <input type="text" name="nama_kategori" maxlength="50"
                               placeholder="Masukkan Nama Kategori"
                               value="<?= htmlspecialchars($edit_kategori['nama_kategori'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-actions">
                        <?php if ($edit_kategori): ?>
                            <button type="submit" name="update">Update</button>
                            <a href="kategori.php" class="btn-cancel">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="create">Save</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- Tabel 2: Rekap Jenis Minyak & Pembelian per Kategori -->
        <h3>Rekap Jenis Minyak &amp; Pembelian</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Kategori</th>
                        <th>Nama Kategori</th>
                        <th>Jumlah Jenis Minyak</th>
                        <th>Total Volume (L)</th>
                        <th>Total Nilai Pembelian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rekap_result && $rekap_result->num_rows > 0): ?>
                        <?php $no = 1; while ($r = $rekap_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($r['id_kategori']) ?></td>
                                <td><?= htmlspecialchars($r['nama_kategori']) ?></td>
                                <td><?= (int)$r['jumlah_jenis'] ?></td>
                                <td><?= number_format((float)$r['total_volume'], 2, ',', '.') ?></td>
                                <td>Rp <?= number_format((float)$r['total_nilai_beli'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty">Belum ada data rekap.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        <p>
            <a href="https://www.instagram.com/honeyydreamm_?igsh=MWtuNnc3Z29nbng5cw==" target="_blank" rel="noopener">Instagram</a>
            <a href="https://www.tiktok.com/@itssmeaera?_r=1&_t=ZS-973q6nyEPrd" target="_blank" rel="noopener">Tiktok</a>
            <a href="https://youtube.com/@shnchannel1889?si=9qcQK8cJ6wbGd0jP" target="_blank" rel="noopener">Youtube</a>
        </p>
        <p>Contact: <a href="mailto:ktbzahra031@gmail.com">ktbzahra031@gmail.com</a></p>
        <p>&copy; 2026 EcoOil. All rights reserved.</p>
    </footer>

</body>
</html>