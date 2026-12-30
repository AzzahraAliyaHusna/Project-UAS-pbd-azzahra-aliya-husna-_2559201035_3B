<?php
include 'koneksi.php';

$message = "";
$edit_jenis = null;

// CREATE
if (isset($_POST['create'])) {
    $id_jenis_minyak = strtoupper(trim($_POST['id_jenis_minyak']));
    $id_kategori     = trim($_POST['id_kategori']);
    $nama_minyak     = trim($_POST['nama_minyak']);
    $harga_per_liter = trim($_POST['harga_per_liter']);

    if ($id_jenis_minyak === '' || $id_kategori === '' || $nama_minyak === '' || $harga_per_liter === '') {
        $message = "Data Jenis Minyak wajib diisi!";
    } elseif (!is_numeric($harga_per_liter) || (float)$harga_per_liter <= 0) {
        $message = "Harga per liter harus lebih dari 0!";
    } else {
        $cek_kat = $koneksi->prepare("SELECT id_kategori FROM tbl_kategori_035 WHERE id_kategori = ?");
        $cek_kat->bind_param("s", $id_kategori);
        $cek_kat->execute();
        $res_kat = $cek_kat->get_result();

        if (!$res_kat || $res_kat->num_rows === 0) {
            $message = "Kategori yang dipilih tidak ditemukan!";
        } else {
            $cek = $koneksi->prepare("SELECT id_jenis_minyak FROM `tbl_jenis_minyak _035` WHERE id_jenis_minyak = ?");
            $cek->bind_param("s", $id_jenis_minyak);
            $cek->execute();
            $res_cek = $cek->get_result();

            if ($res_cek && $res_cek->num_rows > 0) {
                $message = "ID Jenis Minyak sudah terdaftar!";
            } else {
                $harga_val = (float)$harga_per_liter;
                $stmt = $koneksi->prepare(
                    "INSERT INTO `tbl_jenis_minyak _035` (id_jenis_minyak, id_kategori, nama_minyak, harga_per_liter)
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("sssd", $id_jenis_minyak, $id_kategori, $nama_minyak, $harga_val);

                if ($stmt->execute()) {
                    header('Location: jenis_minyak.php?success=1');
                    exit();
                } else {
                    $message = "Gagal menambahkan data: " . $stmt->error;
                }
                $stmt->close();
            }
            $cek->close();
        }
        $cek_kat->close();
    }
}

// UPDATE
if (isset($_POST['update'])) {
    $id_jenis_minyak = strtoupper(trim($_POST['id_jenis_minyak']));
    $id_kategori     = trim($_POST['id_kategori']);
    $nama_minyak     = trim($_POST['nama_minyak']);
    $harga_per_liter = trim($_POST['harga_per_liter']);

    if ($id_jenis_minyak === '' || $id_kategori === '' || $nama_minyak === '' || $harga_per_liter === '') {
        $message = "Semua field wajib diisi!";
    } elseif (!is_numeric($harga_per_liter) || (float)$harga_per_liter <= 0) {
        $message = "Harga per liter harus lebih dari 0!";
    } else {
        $harga_val = (float)$harga_per_liter;
        $stmt = $koneksi->prepare(
            "UPDATE `tbl_jenis_minyak _035`
             SET id_kategori = ?, nama_minyak = ?, harga_per_liter = ?
             WHERE id_jenis_minyak = ?"
        );
        $stmt->bind_param("ssds", $id_kategori, $nama_minyak, $harga_val, $id_jenis_minyak);

        if ($stmt->execute()) {
            header('Location: jenis_minyak.php?success=1');
            exit();
        } else {
            $message = "Gagal memperbarui data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id_jenis_minyak = trim($_GET['delete']);

    $stmt = $koneksi->prepare("DELETE FROM `tbl_jenis_minyak _035` WHERE id_jenis_minyak = ?");
    $stmt->bind_param("s", $id_jenis_minyak);

    if ($stmt->execute()) {
        header('Location: jenis_minyak.php?success=1');
        exit();
    } else {
        if (strpos($stmt->error, 'foreign key constraint fails') !== false) {
            $message = "Data jenis minyak tidak dapat dihapus karena sudah dipakai pada transaksi detail pembelian.";
        } else {
            $message = "Gagal menghapus data: " . $stmt->error;
        }
    }
    $stmt->close();
}

// EDIT (ambil data ke form)
if (isset($_GET['edit'])) {
    $id_jenis_minyak = trim($_GET['edit']);

    $stmt = $koneksi->prepare("SELECT * FROM `tbl_jenis_minyak _035` WHERE id_jenis_minyak = ?");
    $stmt->bind_param("s", $id_jenis_minyak);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $edit_jenis = $res->fetch_assoc();
    } else {
        $message = "Data jenis minyak tidak ditemukan!";
    }
    $stmt->close();
}

// LIST KATEGORI UNTUK DROPDOWN
$kategori_list = [];
$res_kat = $koneksi->query("SELECT id_kategori, nama_kategori FROM tbl_kategori_035 ORDER BY id_kategori ASC");
if ($res_kat) {
    while ($k = $res_kat->fetch_assoc()) {
        $kategori_list[] = $k;
    }
}

// LIST DATA JENIS MINYAK
$result = $koneksi->query("
    SELECT
        jm.id_jenis_minyak,
        jm.id_kategori,
        k.nama_kategori,
        jm.nama_minyak,
        jm.harga_per_liter
    FROM `tbl_jenis_minyak _035` jm
    LEFT JOIN tbl_kategori_035 k
        ON k.id_kategori = jm.id_kategori
    ORDER BY jm.id_jenis_minyak ASC
");
if (!$result) {
    $message = "Error query data Jenis Minyak: " . $koneksi->error;
}

// REKAP PEMBELIAN & VOLUME MINYAK JELANTAH PER JENIS
$rekap_sql = "
    SELECT
        jm.id_jenis_minyak,
        jm.nama_minyak,
        COALESCE(k.nama_kategori, '-') AS nama_kategori,
        COUNT(dp.id_detail_pembelian) AS jumlah_transaksi,
        COALESCE(SUM(dp.volume_liter), 0) AS total_volume,
        COALESCE(SUM(dp.volume_liter * dp.harga_per_liter), 0) AS total_nilai_beli
    FROM `tbl_jenis_minyak _035` jm
    LEFT JOIN tbl_kategori_035 k
        ON k.id_kategori = jm.id_kategori
    LEFT JOIN tbl_detail_pembelian_035 dp
        ON dp.id_jenis_minyak = jm.id_jenis_minyak
    GROUP BY jm.id_jenis_minyak, jm.nama_minyak, k.nama_kategori
    ORDER BY jm.id_jenis_minyak ASC
";
$rekap_result = $koneksi->query($rekap_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jenis Minyak - EcoOil</title>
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
        <a href="kategori.php">Kategori</a>
        <a href="jenis_minyak.php" class="active">Jenis Minyak</a>
        <a href="pembelian.php">Pembelian</a>
        <a href="detail_pembelian.php">Detail Pembelian</a>
        <a href="pembayaran.php">Pembayaran</a>
    </nav>

    <main class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Operasi data jenis minyak berhasil disimpan.</div>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Tabel 1: Data Jenis Minyak -->
        <h3>Data Jenis Minyak Jelantah</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Jenis Minyak</th>
                        <th>Kategori</th>
                        <th>Nama Minyak</th>
                        <th>Harga / Liter</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['id_jenis_minyak']) ?></td>
                                <td><?= htmlspecialchars($row['id_kategori'] . ' - ' . ($row['nama_kategori'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars($row['nama_minyak']) ?></td>
                                <td>Rp <?= number_format((float)$row['harga_per_liter'], 2, ',', '.') ?></td>
                                <td class="aksi">
                                    <a href="jenis_minyak.php?edit=<?= urlencode($row['id_jenis_minyak']) ?>">Edit</a> |
                                    <a href="jenis_minyak.php?delete=<?= urlencode($row['id_jenis_minyak']) ?>"
                                       class="hapus"
                                       onclick="return confirm('Yakin ingin menghapus jenis minyak ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty">Belum ada data jenis minyak.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Form Tambah / Edit Jenis Minyak -->
        <section id="DataJenisMinyak">
            <h2><?= $edit_jenis ? 'Edit Data Jenis Minyak' : 'Tambahkan Data Jenis Minyak' ?></h2>

            <div class="guestbook">
                <form action="jenis_minyak.php" method="post">
                    <div class="form-group">
                        <label>ID Jenis Minyak</label>
                        <input type="text" name="id_jenis_minyak" maxlength="4"
                               placeholder="Contoh: MX80"
                               value="<?= htmlspecialchars($edit_jenis['id_jenis_minyak'] ?? '') ?>"
                               <?= $edit_jenis ? 'readonly' : 'required' ?>>
                    </div>

                    <div class="form-group">
                        <label>Kategori Minyak</label>
                        <select name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <?php $selected = (($edit_jenis['id_kategori'] ?? '') === $kat['id_kategori']) ? 'selected' : ''; ?>
                                <option value="<?= htmlspecialchars($kat['id_kategori']) ?>" <?= $selected ?>>
                                    <?= htmlspecialchars($kat['id_kategori'] . ' - ' . $kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Nama Jenis Minyak</label>
                        <input type="text" name="nama_minyak" maxlength="100"
                               placeholder="Contoh: Minyak sawit tersaring"
                               value="<?= htmlspecialchars($edit_jenis['nama_minyak'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Harga per Liter (Rp)</label>
                        <input type="number" step="0.01" min="0.01" name="harga_per_liter"
                               placeholder="Contoh: 6.00"
                               value="<?= htmlspecialchars($edit_jenis['harga_per_liter'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-actions">
                        <?php if ($edit_jenis): ?>
                            <button type="submit" name="update">Update</button>
                            <a href="jenis_minyak.php" class="btn-cancel">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="create">Save</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- Tabel 2: Rekap Pembelian & Volume per Jenis Minyak -->
        <h3>Rekap Pembelian &amp; Volume per Jenis Minyak</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Jenis Minyak</th>
                        <th>Nama Minyak</th>
                        <th>Kategori</th>
                        <th>Jumlah Detail Transaksi</th>
                        <th>Total Volume (L)</th>
                        <th>Total Nilai Pembelian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rekap_result && $rekap_result->num_rows > 0): ?>
                        <?php $no = 1; while ($r = $rekap_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($r['id_jenis_minyak']) ?></td>
                                <td><?= htmlspecialchars($r['nama_minyak']) ?></td>
                                <td><?= htmlspecialchars($r['nama_kategori']) ?></td>
                                <td><?= (int)$r['jumlah_transaksi'] ?></td>
                                <td><?= number_format((float)$r['total_volume'], 2, ',', '.') ?></td>
                                <td>Rp <?= number_format((float)$r['total_nilai_beli'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty">Belum ada data rekap.</td>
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