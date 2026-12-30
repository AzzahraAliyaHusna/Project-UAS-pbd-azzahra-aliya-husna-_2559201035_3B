<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/koneksi.php';

$self = basename(__FILE__);
$message = '';
$edit = false;

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia. Periksa file koneksi.php.');
}

$koneksi->set_charset('utf8mb4');
$_SESSION['csrf_beli'] ??= bin2hex(random_bytes(32));

$data = [
    'id_pembeliann'     => '',
    'id_mitra'          => '',
    'tanggal_pembelian' => date('Y-m-d'),
];

function aman($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp($v) {
    return 'Rp ' . number_format((float)$v, 2, ',', '.');
}

function ambil(mysqli $db, string $sql, string $types = '', ...$args): ?array {
    $s = $db->prepare($sql);
    if (!$s) {
        throw new mysqli_sql_exception($db->error);
    }
    if ($types !== '') {
        $s->bind_param($types, ...$args);
    }
    $s->execute();
    $res = $s->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $s->close();
    return $row ?: null;
}

function jalankan(mysqli $db, string $sql, string $types = '', ...$args): void {
    $s = $db->prepare($sql);
    if (!$s) {
        throw new mysqli_sql_exception($db->error);
    }
    if ($types !== '') {
        $s->bind_param($types, ...$args);
    }
    $s->execute();
    $s->close();
}

$tx = false;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf_beli'], $_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Permintaan tidak valid.');
        }

        if (isset($_POST['delete'])) {
            $idDel = strtoupper(trim($_POST['id_pembeliann'] ?? ''));
            if ($idDel === '') {
                throw new RuntimeException('ID pembelian tidak valid.');
            }

            $koneksi->begin_transaction();
            $tx = true;
            jalankan($koneksi, 'DELETE FROM tbl_pembelian_035 WHERE id_pembeliann = ?', 's', $idDel);
            $koneksi->commit();
            $tx = false;

            header("Location: $self?success=1");
            exit;
        }

        $edit = isset($_POST['update']);
        foreach ($data as $key => $_) {
            $data[$key] = trim($_POST[$key] ?? '');
        }
        $data['id_pembeliann'] = strtoupper($data['id_pembeliann']);
        $data['id_mitra']      = strtoupper($data['id_mitra']);
        extract($data, EXTR_SKIP);

        $tanggal = DateTime::createFromFormat('!Y-m-d', $tanggal_pembelian);
        if (
            !preg_match('/^[A-Za-z0-9]{1,5}$/D', $id_pembeliann)
            || $id_mitra === ''
            || !$tanggal
            || $tanggal->format('Y-m-d') !== $tanggal_pembelian
        ) {
            throw new RuntimeException('Data wajib diisi dengan benar. ID pembelian maksimal 5 karakter dan tanggal valid.');
        }

        $mitra = ambil($koneksi, 'SELECT id_mitra FROM tbl_mitra_035 WHERE id_mitra = ?', 's', $id_mitra);
        if (!$mitra) {
            throw new RuntimeException('Mitra tidak ditemukan.');
        }

        $koneksi->begin_transaction();
        $tx = true;

        $lama = ambil($koneksi, 'SELECT id_pembeliann FROM tbl_pembelian_035 WHERE id_pembeliann = ? FOR UPDATE', 's', $id_pembeliann);
        if (!$edit && $lama) {
            throw new RuntimeException('ID pembelian sudah terdaftar.');
        }
        if ($edit && !$lama) {
            throw new RuntimeException('Transaksi pembelian tidak ditemukan.');
        }

        if ($edit) {
            jalankan(
                $koneksi,
                'UPDATE tbl_pembelian_035
                 SET id_mitra = ?, tanggal_pembelian = ?
                 WHERE id_pembeliann = ?',
                'sss',
                $id_mitra,
                $tanggal_pembelian,
                $id_pembeliann
            );
        } else {
            jalankan(
                $koneksi,
                'INSERT INTO tbl_pembelian_035 (id_pembeliann, id_mitra, tanggal_pembelian)
                 VALUES (?, ?, ?)',
                'sss',
                $id_pembeliann,
                $id_mitra,
                $tanggal_pembelian
            );
        }

        $koneksi->commit();
        $tx = false;
        header("Location: $self?success=1");
        exit;
    }

    if (isset($_GET['edit']) && $_GET['edit'] !== '') {
        $r = ambil(
            $koneksi,
            'SELECT * FROM tbl_pembelian_035 WHERE id_pembeliann = ?',
            's',
            strtoupper(trim((string)$_GET['edit']))
        );
        if (!$r) {
            throw new RuntimeException('Transaksi pembelian tidak ditemukan.');
        }
        $data = array_merge($data, $r);
        $edit = true;
    }
} catch (mysqli_sql_exception $e) {
    if ($tx) {
        $koneksi->rollback();
    }
    error_log($e->getMessage());
    if (strpos($e->getMessage(), 'foreign key constraint fails') !== false) {
        $message = 'Data pembelian tidak dapat dihapus atau diubah karena masih terikat relasi foreign key.';
    } else {
        $message = 'Gagal memproses transaksi pembelian. Periksa database.';
    }
} catch (RuntimeException $e) {
    if ($tx) {
        $koneksi->rollback();
    }
    $message = $e->getMessage();
}

$mitraList = $koneksi->query('SELECT id_mitra, nama_mitra, alamat FROM tbl_mitra_035 ORDER BY nama_mitra ASC');

$sqlList = "
    SELECT
        p.id_pembeliann,
        p.id_mitra,
        p.tanggal_pembelian,
        COALESCE(m.nama_mitra, '-') AS nama_mitra,
        COALESCE(m.alamat, '-') AS alamat,
        COALESCE(dp_agg.jumlah_item, dp_by_id.jumlah_item, 0) AS jumlah_item,
        COALESCE(dp_agg.total_volume, dp_by_id.total_volume, 0) AS total_volume,
        COALESCE(dp_agg.total_nilai, dp_by_id.total_nilai, 0) AS total_nilai,
        COALESCE(pb_agg.total_dibayar, 0) AS total_dibayar
    FROM tbl_pembelian_035 p
    LEFT JOIN tbl_mitra_035 m
        ON m.id_mitra = p.id_mitra
    LEFT JOIN (
        SELECT
            id_pembeliann,
            COUNT(id_detail_pembelian) AS jumlah_item,
            SUM(volume_liter) AS total_volume,
            SUM(volume_liter * harga_per_liter) AS total_nilai
        FROM tbl_detail_pembelian_035
        GROUP BY id_pembeliann
    ) dp_agg
        ON dp_agg.id_pembeliann = p.id_pembeliann
    LEFT JOIN (
        SELECT
            id_detail_pembelian,
            COUNT(id_detail_pembelian) AS jumlah_item,
            SUM(volume_liter) AS total_volume,
            SUM(volume_liter * harga_per_liter) AS total_nilai
        FROM tbl_detail_pembelian_035
        GROUP BY id_detail_pembelian
    ) dp_by_id
        ON dp_by_id.id_detail_pembelian = p.id_pembeliann
    LEFT JOIN (
        SELECT
            id_pembeliann,
            SUM(jumlah_bayar) AS total_dibayar
        FROM tbl_pembayaran_035
        GROUP BY id_pembeliann
    ) pb_agg
        ON pb_agg.id_pembeliann = p.id_pembeliann
    ORDER BY p.tanggal_pembelian DESC, p.id_pembeliann ASC
";
$resList = $koneksi->query($sqlList);

$rows = [];
$grand_item  = 0;
$grand_vol   = 0.0;
$grand_nilai = 0.0;
$grand_bayar = 0.0;
if ($resList) {
    while ($r = $resList->fetch_assoc()) {
        $grand_item  += (int)($r['jumlah_item'] ?? 0);
        $grand_vol   += (float)($r['total_volume'] ?? 0);
        $grand_nilai += (float)($r['total_nilai'] ?? 0);
        $grand_bayar += (float)($r['total_dibayar'] ?? 0);
        $rows[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembelian</title>
    <link rel="stylesheet" href="style.css?v=<?= is_file(__DIR__ . '/style.css') ? filemtime(__DIR__ . '/style.css') : 7 ?>">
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
    </style>
</head>
<body>

    <nav class="nav-menu">
        <a href="mitra.php">Mitra</a>
        <a href="kategori.php">Kategori</a>
        <a href="jenis_minyak.php">Jenis Minyak</a>
        <a href="<?= aman($self) ?>" class="active">Pembelian</a>
        <a href="detail_pembelian.php">Detail Pembelian</a>
        <a href="pembayaran.php">Pembayaran</a>
    </nav>

    <main class="container">
        <h2>Transaksi Pembelian Minyak Jelantah</h2>

        <?php if ($message !== '' || isset($_GET['success'])): ?>
            <div class="alert <?= $message !== '' ? 'error' : 'success' ?>">
                <?= aman($message !== '' ? $message : 'Operasi berhasil!') ?>
            </div>
        <?php endif; ?>

        <form class="form-transaksi" method="POST" action="<?= aman($self) ?>">
            <h3><?= $edit ? 'Edit' : 'Tambah' ?> Pembelian</h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_beli']) ?>">

            <label>ID Pembelian:</label>
            <input type="text" name="id_pembeliann" maxlength="5"
                   placeholder="Contoh: ZAY67"
                   value="<?= aman($data['id_pembeliann']) ?>" <?= $edit ? 'readonly' : '' ?> required>

            <label>Mitra Penyetor:</label>
            <select name="id_mitra" required>
                <option value="">-- Pilih Mitra --</option>
                <?php if ($mitraList): ?>
                    <?php while ($m = $mitraList->fetch_assoc()): ?>
                        <option value="<?= aman($m['id_mitra']) ?>" <?= $data['id_mitra'] === $m['id_mitra'] ? 'selected' : '' ?>>
                            <?= aman($m['id_mitra'] . ' - ' . $m['nama_mitra'] . ' (' . $m['alamat'] . ')') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label>Tanggal Pembelian:</label>
            <input type="date" name="tanggal_pembelian" value="<?= aman($data['tanggal_pembelian']) ?>" required>

            <button type="submit" name="<?= $edit ? 'update' : 'create' ?>"><?= $edit ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit): ?>
                <a href="<?= aman($self) ?>" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID Pembelian</th>
                        <th>Mitra</th>
                        <th>Alamat</th>
                        <th>Tanggal Beli</th>
                        <th>Item Detail</th>
                        <th>Volume (L)</th>
                        <th>Total Nilai</th>
                        <th>Total Dibayar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $nilai = (float)($r['total_nilai'] ?? 0);
                        $bayar = (float)($r['total_dibayar'] ?? 0);
                        $status = ($nilai > 0 && $bayar >= $nilai) ? 'Lunas' : (($bayar > 0) ? 'Sebagian' : 'Belum Dibayar');
                    ?>
                        <tr>
                            <td><?= aman($r['id_pembeliann']) ?></td>
                            <td><?= aman($r['nama_mitra']) ?></td>
                            <td><?= aman($r['alamat']) ?></td>
                            <td><?= aman($r['tanggal_pembelian']) ?></td>
                            <td><?= (int)($r['jumlah_item'] ?? 0) ?></td>
                            <td><?= number_format((float)($r['total_volume'] ?? 0), 2, ',', '.') ?></td>
                            <td><?= rp($nilai) ?></td>
                            <td><?= rp($bayar) ?></td>
                            <td><?= aman($status) ?></td>
                            <td>
                                <a class="btn-edit" href="?edit=<?= urlencode($r['id_pembeliann']) ?>">Edit</a>
                                <a class="btn-edit" href="detail_pembelian.php?pembelian=<?= urlencode($r['id_pembeliann']) ?>">Detail</a>
                                <a class="btn-edit" href="pembayaran.php?pembelian=<?= urlencode($r['id_pembeliann']) ?>">Bayar</a>
                                <form method="POST" action="<?= aman($self) ?>" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus transaksi pembelian ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_beli']) ?>">
                                    <input type="hidden" name="id_pembeliann" value="<?= aman($r['id_pembeliann']) ?>">
                                    <button type="submit" name="delete" class="btn-delete">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($rows): ?>
                        <tr>
                            <td colspan="4"><strong>Total Keseluruhan</strong></td>
                            <td><strong><?= $grand_item ?></strong></td>
                            <td><strong><?= number_format($grand_vol, 2, ',', '.') ?></strong></td>
                            <td><strong><?= rp($grand_nilai) ?></strong></td>
                            <td><strong><?= rp($grand_bayar) ?></strong></td>
                            <td colspan="2"></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="10">Tidak ada data pembelian.</td></tr>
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
        <p>&copy; 2026 All rights reserved.</p>
    </footer>

</body>
</html>
<?php $koneksi->close(); ?>