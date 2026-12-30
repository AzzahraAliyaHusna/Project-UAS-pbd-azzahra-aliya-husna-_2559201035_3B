<?php
include 'koneksi.php';

$message = "";
$edit_mitra = null;

// CREATE
if (isset($_POST['create'])) {
    $id_mitra   = trim($_POST['id_mitra']);
    $nama_mitra = trim($_POST['nama_mitra']);
    $alamat     = trim($_POST['alamat']);
    $no_hp      = trim($_POST['no_hp']);

    if ($id_mitra === '' || $nama_mitra === '' || $alamat === '' || $no_hp === '') {
        $message = "Data Mitra wajib diisi!";
    } else {
        $cek = $koneksi->prepare("SELECT id_mitra FROM tbl_mitra_035 WHERE id_mitra = ?");
        $cek->bind_param("s", $id_mitra);
        $cek->execute();
        $res_cek = $cek->get_result();

        if ($res_cek && $res_cek->num_rows > 0) {
            $message = "ID Mitra sudah terdaftar!";
        } else {
            $stmt = $koneksi->prepare(
                "INSERT INTO tbl_mitra_035 (id_mitra, nama_mitra, alamat, no_hp) VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("ssss", $id_mitra, $nama_mitra, $alamat, $no_hp);

            if ($stmt->execute()) {
                header('Location: mitra.php?success=1');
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
    $id_mitra   = trim($_POST['id_mitra']);
    $nama_mitra = trim($_POST['nama_mitra']);
    $alamat     = trim($_POST['alamat']);
    $no_hp      = trim($_POST['no_hp']);

    if ($id_mitra === '' || $nama_mitra === '' || $alamat === '' || $no_hp === '') {
        $message = "Semua field wajib diisi!";
    } else {
        $stmt = $koneksi->prepare(
            "UPDATE tbl_mitra_035
             SET nama_mitra = ?, alamat = ?, no_hp = ?
             WHERE id_mitra = ?"
        );
        $stmt->bind_param("ssss", $nama_mitra, $alamat, $no_hp, $id_mitra);

        if ($stmt->execute()) {
            header('Location: mitra.php?success=1');
            exit();
        } else {
            $message = "Gagal memperbarui data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id_mitra = trim($_GET['delete']);

    $stmt = $koneksi->prepare("DELETE FROM tbl_mitra_035 WHERE id_mitra = ?");
    $stmt->bind_param("s", $id_mitra);

    if ($stmt->execute()) {
        header('Location: mitra.php?success=1');
        exit();
    } else {
        if (strpos($stmt->error, 'foreign key constraint fails') !== false) {
            $message = "Data mitra tidak dapat dihapus karena sudah digunakan pada transaksi.";
        } else {
            $message = "Gagal menghapus data: " . $stmt->error;
        }
    }
    $stmt->close();
}

// EDIT (ambil data ke form)
if (isset($_GET['edit'])) {
    $id_mitra = trim($_GET['edit']);

    $stmt = $koneksi->prepare("SELECT * FROM tbl_mitra_035 WHERE id_mitra = ?");
    $stmt->bind_param("s", $id_mitra);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $edit_mitra = $res->fetch_assoc();
    } else {
        $message = "Data mitra tidak ditemukan!";
    }
    $stmt->close();
}

// LIST DATA MITRA
$result = $koneksi->query("SELECT * FROM tbl_mitra_035 ORDER BY id_mitra ASC");
if (!$result) {
    $message = "Error query data Mitra: " . $koneksi->error;
}

// REKAP TRANSAKSI & SISA UTANG PER MITRA
$rekap_sql = "
    SELECT
        m.id_mitra,
        m.nama_mitra,
        COALESCE(SUM(beli.total_beli), 0) AS total_pembelian,
        COALESCE(SUM(byr.total_bayar), 0) AS total_pembayaran
    FROM tbl_mitra_035 m
    LEFT JOIN tbl_pembelian_035 p
        ON p.id_mitra = m.id_mitra
    LEFT JOIN (
        SELECT
            id_detail_pembelian,
            SUM(volume_liter * harga_per_liter) AS total_beli
        FROM tbl_detail_pembelian_035
        GROUP BY id_detail_pembelian
    ) beli
        ON beli.id_detail_pembelian = p.id_pembeliann
    LEFT JOIN (
        SELECT
            id_pembeliann,
            SUM(jumlah_bayar) AS total_bayar
        FROM tbl_pembayaran_035
        GROUP BY id_pembeliann
    ) byr
        ON byr.id_pembeliann = p.id_pembeliann
    GROUP BY m.id_mitra, m.nama_mitra
    ORDER BY m.id_mitra ASC
";
$rekap_result = $koneksi->query($rekap_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mitra - EcoOil</title>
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
        <a href="mitra.php" class="active">Mitra</a>
        <a href="kategori.php">Kategori</a>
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

        <!-- Tabel 1: Data Mitra -->
        <h3>Data Mitra</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Mitra</th>
                        <th>Nama Mitra</th>
                        <th>Alamat</th>
                        <th>No HP</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['id_mitra']) ?></td>
                                <td><?= htmlspecialchars($row['nama_mitra']) ?></td>
                                <td><?= htmlspecialchars($row['alamat']) ?></td>
                                <td><?= htmlspecialchars($row['no_hp']) ?></td>
                                <td class="aksi">
                                    <a href="mitra.php?edit=<?= urlencode($row['id_mitra']) ?>">Edit</a> |
                                    <a href="mitra.php?delete=<?= urlencode($row['id_mitra']) ?>"
                                       class="hapus"
                                       onclick="return confirm('Yakin ingin menghapus mitra ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty">Belum ada data mitra.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Form Tambah / Edit Mitra -->
        <section id="DataMitra">
            <h2><?= $edit_mitra ? 'Edit Data Mitra' : 'Tambahkan Data Mitra' ?></h2>

            <div class="guestbook">
                <form action="mitra.php" method="post">
                    <div class="form-group">
                        <label>ID Mitra</label>
                        <input type="text" name="id_mitra" maxlength="5"
                               placeholder="Contoh: ARA10"
                               value="<?= htmlspecialchars($edit_mitra['id_mitra'] ?? '') ?>"
                               <?= $edit_mitra ? 'readonly' : 'required' ?>>
                    </div>

                    <div class="form-group">
                        <label>Nama Mitra</label>
                        <input type="text" name="nama_mitra" maxlength="100"
                               placeholder="Masukkan Nama Mitra"
                               value="<?= htmlspecialchars($edit_mitra['nama_mitra'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Alamat</label>
                        <input type="text" name="alamat" maxlength="200"
                               placeholder="Masukkan Alamat"
                               value="<?= htmlspecialchars($edit_mitra['alamat'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>No HP</label>
                        <input type="text" name="no_hp" maxlength="30"
                               placeholder="Masukkan No HP"
                               value="<?= htmlspecialchars($edit_mitra['no_hp'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-actions">
                        <?php if ($edit_mitra): ?>
                            <button type="submit" name="update">Update</button>
                            <a href="mitra.php" class="btn-cancel">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="create">Save</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- Tabel 2: Rekap Transaksi & Sisa Utang -->
        <h3>Rekap Transaksi &amp; Sisa Utang</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Mitra</th>
                        <th>Nama Mitra</th>
                        <th>Total Pembelian</th>
                        <th>Total Pembayaran</th>
                        <th>Sisa Utang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rekap_result && $rekap_result->num_rows > 0): ?>
                        <?php $no = 1; while ($r = $rekap_result->fetch_assoc()): ?>
                            <?php
                                $total_beli  = (float)$r['total_pembelian'];
                                $total_bayar = (float)$r['total_pembayaran'];
                                $sisa_utang  = $total_beli - $total_bayar;
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($r['id_mitra']) ?></td>
                                <td><?= htmlspecialchars($r['nama_mitra']) ?></td>
                                <td>Rp <?= number_format($total_beli, 2, ',', '.') ?></td>
                                <td>Rp <?= number_format($total_bayar, 2, ',', '.') ?></td>
                                <td>Rp <?= number_format($sisa_utang, 2, ',', '.') ?></td>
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