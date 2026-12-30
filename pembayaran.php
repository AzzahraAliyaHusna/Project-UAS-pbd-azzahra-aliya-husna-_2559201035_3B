<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/koneksi.php';

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia. Periksa file koneksi.php.');
}

$koneksi->set_charset('utf8mb4');
$_SESSION['csrf_bayar'] ??= bin2hex(random_bytes(32));

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp($v) {
    return 'Rp ' . number_format((float)$v, 2, ',', '.');
}

function q(mysqli $db, string $sql, string $types = '', ...$args) {
    $s = $db->prepare($sql);
    if (!$s) {
        throw new RuntimeException('Query gagal disiapkan: ' . $db->error);
    }
    if ($types !== '') {
        $s->bind_param($types, ...$args);
    }
    $s->execute();
    $r = $s->get_result();
    $s->close();
    return $r;
}

$cekTbl = $koneksi->query("SHOW TABLES LIKE 'tbl_pembayaran_035'");
if (!$cekTbl || $cekTbl->num_rows === 0) {
    die('Tabel tbl_pembayaran_035 belum tersedia pada database.');
}

// Deteksi nilai ENUM metode_bayar agar sesuai dump SQL (mis. 'Tunai' atau "'Tunai'")
$metodeMap = [
    'Tunai'    => 'Tunai',
    'Transfer' => 'Transfer',
];
$colInfo = $koneksi->query("SHOW COLUMNS FROM tbl_pembayaran_035 LIKE 'metode_bayar'");
if ($colInfo && ($col = $colInfo->fetch_assoc())) {
    if (strpos($col['Type'], "\\'Tunai\\'") !== false) {
        $metodeMap = [
            'Tunai'    => "'Tunai'",
            'Transfer' => "'Transfer'",
        ];
    }
}

function normalizeMetodeLabel(string $raw): string {
    $clean = trim($raw, " \t\n\r\0\x0B'");
    return $clean !== '' ? $clean : $raw;
}

$basePembelian = "
    SELECT
        p.id_pembeliann,
        p.id_mitra,
        p.tanggal_pembelian,
        COALESCE(m.nama_mitra, '-') AS nama_mitra,
        COALESCE(dp_agg.total_volume, dp_by_id.total_volume, 0) AS total_volume,
        COALESCE(dp_agg.total_tagihan, dp_by_id.total_tagihan, 0) AS tagihan,
        COALESCE(pb_agg.total_dibayar, 0) AS total_dibayar
    FROM tbl_pembelian_035 p
    LEFT JOIN tbl_mitra_035 m
        ON m.id_mitra = p.id_mitra
    LEFT JOIN (
        SELECT
            id_pembeliann,
            SUM(volume_liter) AS total_volume,
            SUM(volume_liter * harga_per_liter) AS total_tagihan
        FROM tbl_detail_pembelian_035
        GROUP BY id_pembeliann
    ) dp_agg
        ON dp_agg.id_pembeliann = p.id_pembeliann
    LEFT JOIN (
        SELECT
            id_detail_pembelian,
            SUM(volume_liter) AS total_volume,
            SUM(volume_liter * harga_per_liter) AS total_tagihan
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
";

$d = [
    'id_pembayaran' => '',
    'id_pembeliann' => '',
    'tanggal_bayar' => date('Y-m-d'),
    'metode_bayar'  => 'Tunai',
    'jumlah_bayar'  => '',
];

$edit = false;
$msg  = '';
$tx   = false;

if (isset($_GET['pembelian']) && $_GET['pembelian'] !== '') {
    $d['id_pembeliann'] = strtoupper(trim((string)$_GET['pembelian']));
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf_bayar'], $_POST['csrf'] ?? '')) {
            http_response_code(403);
            throw new RuntimeException('Permintaan tidak valid.');
        }

        if (isset($_POST['delete'])) {
            $idDel = strtoupper(trim((string)($_POST['id_pembayaran'] ?? '')));
            if ($idDel === '') {
                throw new RuntimeException('ID pembayaran tidak valid.');
            }
            q($koneksi, 'DELETE FROM tbl_pembayaran_035 WHERE id_pembayaran = ?', 's', $idDel);
            header('Location: pembayaran.php?success=1');
            exit;
        }

        $edit = isset($_POST['update']);
        foreach ($d as $k => $_) {
            $d[$k] = trim((string)($_POST[$k] ?? ''));
        }
        $d['id_pembayaran'] = strtoupper($d['id_pembayaran']);
        $d['id_pembeliann'] = strtoupper($d['id_pembeliann']);

        $tanggal = DateTime::createFromFormat('!Y-m-d', $d['tanggal_bayar']);
        $validTanggal = $tanggal && $tanggal->format('Y-m-d') === $d['tanggal_bayar'];
        $validId = preg_match('/^[A-Za-z0-9]{1,5}$/D', $d['id_pembayaran']);
        $metodeLabel = normalizeMetodeLabel($d['metode_bayar']);
        $validMetode = isset($metodeMap[$metodeLabel]);
        $jumlahVal = is_numeric($d['jumlah_bayar']) ? (float)$d['jumlah_bayar'] : 0.0;

        if (!$validId || !$validTanggal || !$validMetode || $jumlahVal <= 0) {
            throw new RuntimeException('Periksa ID pembayaran (maks. 5 karakter), tanggal bayar, metode (Tunai/Transfer), dan jumlah bayar (> 0).');
        }

        $metodeDb = $metodeMap[$metodeLabel];

        $koneksi->begin_transaction();
        $tx = true;

        $old = q($koneksi, 'SELECT * FROM tbl_pembayaran_035 WHERE id_pembayaran = ?', 's', $d['id_pembayaran'])->fetch_assoc();
        if (($edit && !$old) || (!$edit && $old)) {
            throw new RuntimeException('ID pembayaran tidak valid atau sudah digunakan.');
        }
        if ($edit && strtoupper((string)$old['id_pembeliann']) !== $d['id_pembeliann']) {
            throw new RuntimeException('ID pembelian tidak boleh diubah saat edit.');
        }

        $lock = q($koneksi, 'SELECT id_pembeliann FROM tbl_pembelian_035 WHERE id_pembeliann = ? FOR UPDATE', 's', $d['id_pembeliann'])->fetch_assoc();
        if (!$lock) {
            throw new RuntimeException('Data pembelian tidak ditemukan.');
        }

        if ($edit) {
            q(
                $koneksi,
                'UPDATE tbl_pembayaran_035
                 SET tanggal_bayar = ?, metode_bayar = ?, jumlah_bayar = ?
                 WHERE id_pembayaran = ?',
                'ssds',
                $d['tanggal_bayar'],
                $metodeDb,
                $jumlahVal,
                $d['id_pembayaran']
            );
        } else {
            q(
                $koneksi,
                'INSERT INTO tbl_pembayaran_035
                 (id_pembayaran, id_pembeliann, tanggal_bayar, metode_bayar, jumlah_bayar)
                 VALUES (?, ?, ?, ?, ?)',
                'ssssd',
                $d['id_pembayaran'],
                $d['id_pembeliann'],
                $d['tanggal_bayar'],
                $metodeDb,
                $jumlahVal
            );
        }

        $koneksi->commit();
        $tx = false;
        header('Location: pembayaran.php?success=1');
        exit;
    }

    if (isset($_GET['edit']) && $_GET['edit'] !== '') {
        $r = q($koneksi, 'SELECT * FROM tbl_pembayaran_035 WHERE id_pembayaran = ?', 's', strtoupper(trim((string)$_GET['edit'])))->fetch_assoc();
        if ($r) {
            $r['metode_bayar'] = normalizeMetodeLabel((string)$r['metode_bayar']);
            $d = array_merge($d, $r);
            $edit = true;
        }
    }
} catch (mysqli_sql_exception $e) {
    if ($tx) {
        $koneksi->rollback();
    }
    error_log($e->getMessage());
    $msg = 'Gagal memproses pembayaran. Periksa database.';
} catch (RuntimeException $e) {
    if ($tx) {
        $koneksi->rollback();
    }
    $msg = $e->getMessage();
}

$pembelianRes = $koneksi->query($basePembelian . ' ORDER BY p.tanggal_pembelian DESC, p.id_pembeliann ASC');
$pembelian = $pembelianRes ? $pembelianRes->fetch_all(MYSQLI_ASSOC) : [];

$bayarRes = $koneksi->query("
    SELECT
        b.*,
        p.tanggal_pembelian,
        m.nama_mitra,
        COALESCE(dp_agg.total_volume, dp_by_id.total_volume, 0) AS total_volume
    FROM tbl_pembayaran_035 b
    LEFT JOIN tbl_pembelian_035 p
        ON p.id_pembeliann = b.id_pembeliann
    LEFT JOIN tbl_mitra_035 m
        ON m.id_mitra = p.id_mitra
    LEFT JOIN (
        SELECT id_pembeliann, SUM(volume_liter) AS total_volume
        FROM tbl_detail_pembelian_035
        GROUP BY id_pembeliann
    ) dp_agg
        ON dp_agg.id_pembeliann = b.id_pembeliann
    LEFT JOIN (
        SELECT id_detail_pembelian, SUM(volume_liter) AS total_volume
        FROM tbl_detail_pembelian_035
        GROUP BY id_detail_pembelian
    ) dp_by_id
        ON dp_by_id.id_detail_pembelian = b.id_pembeliann
    ORDER BY b.tanggal_bayar DESC, b.id_pembayaran ASC
");
$bayar = $bayarRes ? $bayarRes->fetch_all(MYSQLI_ASSOC) : [];

$totalVolumeRingkasan = 0.0;
$totalTagihan = 0.0;
$totalDibayarRingkasan = 0.0;
foreach ($pembelian as $p) {
    $totalVolumeRingkasan += (float)($p['total_volume'] ?? 0);
    $totalTagihan += (float)($p['tagihan'] ?? 0);
    $totalDibayarRingkasan += (float)($p['total_dibayar'] ?? 0);
}

$totalVolumeRiwayat = 0.0;
$totalRiwayatBayar = 0.0;
foreach ($bayar as $b) {
    $totalVolumeRiwayat += (float)($b['total_volume'] ?? 0);
    $totalRiwayatBayar += (float)($b['jumlah_bayar'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran - EcoOil</title>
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
    </style>
</head>
<body class="app-layout">

    <nav class="nav-menu">
        <a href="mitra.php">Mitra</a>
        <a href="kategori.php">Kategori</a>
        <a href="jenis_minyak.php">Jenis Minyak</a>
        <a href="pembelian.php">Pembelian</a>
        <a href="detail_pembelian.php">Detail Pembelian</a>
        <a href="pembayaran.php" class="active">Pembayaran</a>
    </nav>

    <main class="container">
        <h2>Pembayaran Setoran Minyak Jelantah</h2>

        <?php if ($msg !== '' || isset($_GET['success'])): ?>
            <div class="alert <?= $msg !== '' ? 'error' : 'success' ?>">
                <?= h($msg !== '' ? $msg : 'Operasi pembayaran berhasil disimpan!') ?>
            </div>
        <?php endif; ?>

        <section class="guestbook">
            <form method="post" action="pembayaran.php" class="form-transaksi">
                <h3><?= $edit ? 'Edit' : 'Tambah' ?> Pembayaran</h3>
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_bayar']) ?>">

                <div class="form-group">
                    <label>ID Pembayaran</label>
                    <input type="text" name="id_pembayaran" maxlength="5" required
                           placeholder="Contoh: ADU99"
                           value="<?= h($d['id_pembayaran']) ?>" <?= $edit ? 'readonly' : '' ?>>
                </div>

                <div class="form-group">
                    <label>Transaksi Pembelian</label>
                    <select name="id_pembeliann" id="pembelian" required <?= $edit ? 'disabled' : '' ?>>
                        <option value="">-- Pilih Pembelian --</option>
                        <?php foreach ($pembelian as $p):
                            $id = $p['id_pembeliann'];
                            if ($edit && $id !== $d['id_pembeliann']) continue;
                            $sisa = max(0.0, (float)$p['tagihan'] - (float)$p['total_dibayar']);
                        ?>
                            <option value="<?= h($id) ?>"
                                    data-tanggal="<?= h($p['tanggal_pembelian']) ?>"
                                    data-volume="<?= h($p['total_volume']) ?>"
                                    data-tagihan="<?= h($p['tagihan']) ?>"
                                    data-sisa="<?= h($sisa) ?>"
                                    <?= $id === $d['id_pembeliann'] ? 'selected' : '' ?>>
                                <?= h($id . ' - ' . $p['nama_mitra'] . ' (' . $p['tanggal_pembelian'] . ' | ' . number_format((float)$p['total_volume'], 2, ',', '.') . ' L)') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($edit): ?>
                        <input type="hidden" name="id_pembeliann" value="<?= h($d['id_pembeliann']) ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Tanggal Beli</label>
                    <input type="text" id="tgl_beli_info" readonly>
                </div>

                <div class="form-group">
                    <label>Volume (L)</label>
                    <input type="text" id="volume_info" readonly>
                </div>

                <div class="form-group">
                    <label>Estimasi Total Nilai Pembelian</label>
                    <input type="text" id="tagihan" readonly>
                </div>

                <div class="form-group">
                    <label>Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" required value="<?= h($d['tanggal_bayar']) ?>">
                </div>

                <div class="form-group">
                    <label>Metode Bayar</label>
                    <select name="metode_bayar" required>
                        <?php foreach (array_keys($metodeMap) as $m): ?>
                            <option value="<?= h($m) ?>" <?= $m === $d['metode_bayar'] ? 'selected' : '' ?>>
                                <?= h($m) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jumlah Bayar (Rp)</label>
                    <input type="number" step="0.01" min="0.01" name="jumlah_bayar" id="jumlah_bayar" required
                           placeholder="Contoh: 350.00"
                           value="<?= h($d['jumlah_bayar']) ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" name="<?= $edit ? 'update' : 'create' ?>">
                        <?= $edit ? 'Update' : 'Simpan Pembayaran' ?>
                    </button>
                    <?php if ($edit): ?>
                        <a class="btn-cancel" href="pembayaran.php">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <h3>Ringkasan Tagihan Pembelian Mitra</h3>
        <div class="table-responsive" style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>ID Pembelian</th>
                        <th>Mitra</th>
                        <th>Tanggal Beli</th>
                        <th>Volume (L)</th>
                        <th>Estimasi Nilai Beli</th>
                        <th>Total Dibayar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pembelian as $p):
                    $tag = (float)$p['tagihan'];
                    $byr = (float)$p['total_dibayar'];
                    $status = ($tag > 0 && $byr >= $tag) ? 'Lunas' : (($byr > 0) ? 'Sebagian' : 'Belum Dibayar');
                ?>
                    <tr>
                        <td><?= h($p['id_pembeliann']) ?></td>
                        <td><?= h($p['nama_mitra']) ?></td>
                        <td><?= h($p['tanggal_pembelian']) ?></td>
                        <td><?= number_format((float)$p['total_volume'], 2, ',', '.') ?></td>
                        <td><?= rp($tag) ?></td>
                        <td><?= rp($byr) ?></td>
                        <td><?= h($status) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($pembelian): ?>
                    <tr>
                        <td colspan="3"><strong>Total Keseluruhan</strong></td>
                        <td><strong><?= number_format($totalVolumeRingkasan, 2, ',', '.') ?></strong></td>
                        <td><strong><?= rp($totalTagihan) ?></strong></td>
                        <td><strong><?= rp($totalDibayarRingkasan) ?></strong></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Belum ada data pembelian.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h3>Riwayat Pembayaran</h3>
        <div class="table-responsive" style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>ID Bayar</th>
                        <th>ID Pembelian</th>
                        <th>Mitra</th>
                        <th>Tanggal Beli</th>
                        <th>Volume (L)</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th>Jumlah Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bayar as $b): ?>
                    <tr>
                        <td><?= h($b['id_pembayaran']) ?></td>
                        <td><?= h($b['id_pembeliann']) ?></td>
                        <td><?= h($b['nama_mitra'] ?? '-') ?></td>
                        <td><?= h($b['tanggal_pembelian'] ?? '-') ?></td>
                        <td><?= number_format((float)($b['total_volume'] ?? 0), 2, ',', '.') ?></td>
                        <td><?= h($b['tanggal_bayar']) ?></td>
                        <td><?= h(normalizeMetodeLabel((string)$b['metode_bayar'])) ?></td>
                        <td><?= rp($b['jumlah_bayar']) ?></td>
                        <td>
                            <a class="btn-edit" href="?edit=<?= urlencode($b['id_pembayaran']) ?>">Edit</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Hapus pembayaran ini?')">
                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_bayar']) ?>">
                                <input type="hidden" name="id_pembayaran" value="<?= h($b['id_pembayaran']) ?>">
                                <button class="btn-delete" name="delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($bayar): ?>
                    <tr>
                        <td colspan="4"><strong>Total Riwayat Pembayaran</strong></td>
                        <td><strong><?= number_format($totalVolumeRiwayat, 2, ',', '.') ?></strong></td>
                        <td colspan="2"></td>
                        <td><strong><?= rp($totalRiwayatBayar) ?></strong></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="9">Belum ada pembayaran.</td>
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

    <script>
        const sel = document.getElementById('pembelian');
        const tglBeliInput = document.getElementById('tgl_beli_info');
        const volumeInput = document.getElementById('volume_info');
        const tagihanInput = document.getElementById('tagihan');
        const jumlahInput = document.getElementById('jumlah_bayar');

        function hitung() {
            const opt = sel ? sel.selectedOptions[0] : null;
            const hasSel = Boolean(sel && sel.value && opt);
            const tgl = hasSel ? (opt.dataset.tanggal || '') : '';
            const vol = hasSel ? Number(opt.dataset.volume || 0) : 0;
            const tag = hasSel ? Number(opt.dataset.tagihan || 0) : 0;
            const sisa = hasSel ? Number(opt.dataset.sisa || 0) : 0;

            if (tglBeliInput) {
                tglBeliInput.value = tgl;
            }
            if (volumeInput) {
                volumeInput.value = hasSel ? vol.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' L' : '';
            }
            if (tagihanInput) {
                tagihanInput.value = hasSel ? 'Rp ' + tag.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '';
            }
            if (jumlahInput && jumlahInput.value === '' && hasSel && sisa > 0) {
                jumlahInput.value = sisa.toFixed(2);
            }
        }

        if (sel) {
            sel.addEventListener('change', hitung);
            hitung();
        }
    </script>
</body>
</html>