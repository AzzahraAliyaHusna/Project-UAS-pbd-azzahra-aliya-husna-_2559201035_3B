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
$_SESSION['csrf_detail'] ??= bin2hex(random_bytes(32));

$data = [
    'id_detail_pembelian' => '',
    'id_pembeliann'       => '',
    'id_mitra'            => '',
    'id_jenis_minyak'     => '',
    'volume_liter'        => '',
    'harga_per_liter'     => '',
];

if (isset($_GET['pembelian']) && $_GET['pembelian'] !== '') {
    $data['id_pembeliann'] = strtoupper(trim((string)$_GET['pembelian']));
}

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

// Deteksi otomatis nama tabel jenis minyak (mendukung spasi maupun tanpa spasi)
$tbl_jenis = '`tbl_jenis_minyak _035`';
$cek_jm = $koneksi->query("SHOW TABLES LIKE 'tbl_jenis_minyak _035'");
if (!$cek_jm || $cek_jm->num_rows === 0) {
    $cek_jm_alt = $koneksi->query("SHOW TABLES LIKE 'tbl_jenis_minyak_035'");
    if ($cek_jm_alt && $cek_jm_alt->num_rows > 0) {
        $tbl_jenis = '`tbl_jenis_minyak_035`';
    }
}

$tx = false;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf_detail'], $_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Permintaan tidak valid.');
        }

        if (isset($_POST['delete'])) {
            $idDel = strtoupper(trim($_POST['id_detail_pembelian'] ?? ''));
            if ($idDel === '') {
                throw new RuntimeException('ID detail pembelian tidak valid.');
            }

            $koneksi->begin_transaction();
            $tx = true;
            jalankan($koneksi, 'DELETE FROM tbl_detail_pembelian_035 WHERE id_detail_pembelian = ?', 's', $idDel);
            $koneksi->commit();
            $tx = false;

            header("Location: $self?success=1");
            exit;
        }

        $edit = isset($_POST['update']);
        foreach ($data as $key => $_) {
            $data[$key] = trim($_POST[$key] ?? '');
        }
        $data['id_detail_pembelian'] = strtoupper($data['id_detail_pembelian']);
        $data['id_pembeliann']       = strtoupper($data['id_pembeliann']);
        $data['id_mitra']            = strtoupper($data['id_mitra']);
        $data['id_jenis_minyak']     = strtoupper($data['id_jenis_minyak']);
        extract($data, EXTR_SKIP);

        $volumeVal = is_numeric($volume_liter) ? (float)$volume_liter : 0.0;
        $hargaInput = is_numeric($harga_per_liter) ? (float)$harga_per_liter : -1.0;

        if (
            !preg_match('/^[A-Za-z0-9]{1,5}$/D', $id_detail_pembelian)
            || !preg_match('/^[A-Za-z0-9]{1,5}$/D', $id_pembeliann)
            || !preg_match('/^[A-Za-z0-9]{1,4}$/D', $id_jenis_minyak)
            || $volumeVal <= 0
        ) {
            throw new RuntimeException('Data wajib diisi dengan benar. ID detail/pembelian maks. 5 karakter, jenis minyak maks. 4 karakter, dan volume > 0.');
        }

        $jm = ambil($koneksi, "SELECT id_jenis_minyak, harga_per_liter FROM $tbl_jenis WHERE id_jenis_minyak = ?", 's', $id_jenis_minyak);
        if (!$jm) {
            throw new RuntimeException('Jenis minyak tidak ditemukan.');
        }
        $hargaVal = $hargaInput > 0 ? $hargaInput : (float)$jm['harga_per_liter'];

        $koneksi->begin_transaction();
        $tx = true;

        $lama = ambil(
            $koneksi,
            'SELECT id_detail_pembelian FROM tbl_detail_pembelian_035 WHERE id_detail_pembelian = ? FOR UPDATE',
            's',
            $id_detail_pembelian
        );
        if (!$edit && $lama) {
            throw new RuntimeException('ID detail pembelian sudah terdaftar.');
        }
        if ($edit && !$lama) {
            throw new RuntimeException('Data detail pembelian tidak ditemukan.');
        }

        if ($edit) {
            jalankan(
                $koneksi,
                'UPDATE tbl_detail_pembelian_035
                 SET id_pembeliann = ?, id_jenis_minyak = ?, volume_liter = ?, harga_per_liter = ?
                 WHERE id_detail_pembelian = ?',
                'ssdds',
                $id_pembeliann,
                $id_jenis_minyak,
                $volumeVal,
                $hargaVal,
                $id_detail_pembelian
            );
        } else {
            jalankan(
                $koneksi,
                'INSERT INTO tbl_detail_pembelian_035
                 (id_detail_pembelian, id_pembeliann, id_jenis_minyak, volume_liter, harga_per_liter)
                 VALUES (?, ?, ?, ?, ?)',
                'sssdd',
                $id_detail_pembelian,
                $id_pembeliann,
                $id_jenis_minyak,
                $volumeVal,
                $hargaVal
            );
        }

        if ($id_mitra !== '') {
            $cekMitra = ambil($koneksi, 'SELECT id_mitra FROM tbl_mitra_035 WHERE id_mitra = ?', 's', $id_mitra);
            if ($cekMitra) {
                $beliAda = ambil($koneksi, 'SELECT id_pembeliann FROM tbl_pembelian_035 WHERE id_pembeliann = ?', 's', $id_pembeliann);
                if ($beliAda) {
                    jalankan($koneksi, 'UPDATE tbl_pembelian_035 SET id_mitra = ? WHERE id_pembeliann = ?', 'ss', $id_mitra, $id_pembeliann);
                }
            }
        }

        $koneksi->commit();
        $tx = false;
        header("Location: $self?success=1");
        exit;
    }

    if (isset($_GET['edit']) && $_GET['edit'] !== '') {
        $r = ambil(
            $koneksi,
            'SELECT d.*, p.id_mitra
             FROM tbl_detail_pembelian_035 d
             LEFT JOIN tbl_pembelian_035 p
               ON p.id_pembeliann = d.id_pembeliann OR p.id_pembeliann = d.id_detail_pembelian
             WHERE d.id_detail_pembelian = ?
             LIMIT 1',
            's',
            strtoupper(trim((string)$_GET['edit']))
        );
        if (!$r) {
            throw new RuntimeException('Data detail pembelian tidak ditemukan.');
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
        $message = 'Data detail pembelian tidak dapat diproses karena terikat relasi foreign key.';
    } else {
        $message = 'Gagal memproses detail pembelian. Periksa database.';
    }
} catch (RuntimeException $e) {
    if ($tx) {
        $koneksi->rollback();
    }
    $message = $e->getMessage();
}

$mitraList = $koneksi->query('
    SELECT id_mitra, nama_mitra, alamat
    FROM tbl_mitra_035
    ORDER BY nama_mitra ASC
');

$pembelianList = $koneksi->query('
    SELECT p.id_pembeliann, p.id_mitra, p.tanggal_pembelian, COALESCE(m.nama_mitra, "-") AS nama_mitra
    FROM tbl_pembelian_035 p
    LEFT JOIN tbl_mitra_035 m ON m.id_mitra = p.id_mitra
    ORDER BY p.tanggal_pembelian DESC, p.id_pembeliann ASC
');

$jenisList = $koneksi->query("
    SELECT j.id_jenis_minyak, j.nama_minyak, j.harga_per_liter, COALESCE(k.nama_kategori, '-') AS nama_kategori
    FROM $tbl_jenis j
    LEFT JOIN tbl_kategori_035 k ON k.id_kategori = j.id_kategori
    ORDER BY j.nama_minyak ASC
");

$filterBeli = isset($_GET['pembelian']) ? strtoupper(trim((string)$_GET['pembelian'])) : '';

$sqlList = "
    SELECT
        d.id_detail_pembelian,
        d.id_pembeliann,
        d.id_jenis_minyak,
        d.volume_liter,
        d.harga_per_liter,
        (d.volume_liter * d.harga_per_liter) AS subtotal,
        COALESCE(j.nama_minyak, '-') AS nama_minyak,
        COALESCE(k.nama_kategori, '-') AS nama_kategori,
        COALESCE(p_direct.tanggal_pembelian, p_fallback.tanggal_pembelian) AS tanggal_pembelian,
        COALESCE(m_direct.id_mitra, m_fallback.id_mitra, '-') AS id_mitra,
        COALESCE(m_direct.nama_mitra, m_fallback.nama_mitra, '-') AS nama_mitra
    FROM tbl_detail_pembelian_035 d
    LEFT JOIN $tbl_jenis j
        ON j.id_jenis_minyak = d.id_jenis_minyak
    LEFT JOIN tbl_kategori_035 k
        ON k.id_kategori = j.id_kategori
    LEFT JOIN tbl_pembelian_035 p_direct
        ON p_direct.id_pembeliann = d.id_pembeliann
    LEFT JOIN tbl_mitra_035 m_direct
        ON m_direct.id_mitra = p_direct.id_mitra
    LEFT JOIN tbl_pembelian_035 p_fallback
        ON p_fallback.id_pembeliann = d.id_detail_pembelian
    LEFT JOIN tbl_mitra_035 m_fallback
        ON m_fallback.id_mitra = p_fallback.id_mitra
";

$rows = [];
if ($filterBeli !== '') {
    $stmt = $koneksi->prepare($sqlList . ' WHERE d.id_pembeliann = ? OR d.id_detail_pembelian = ? ORDER BY d.id_detail_pembelian ASC');
    if ($stmt) {
        $stmt->bind_param('ss', $filterBeli, $filterBeli);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
    }
} else {
    $res = $koneksi->query($sqlList . ' ORDER BY d.id_detail_pembelian ASC');
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

$grand_vol = 0.0;
$grand_sub = 0.0;
foreach ($rows as $r) {
    $grand_vol += (float)($r['volume_liter'] ?? 0);
    $grand_sub += (float)($r['subtotal'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pembelian</title>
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
        <a href="pembelian.php">Pembelian</a>
        <a href="<?= aman($self) ?>" class="active">Detail Pembelian</a>
        <a href="pembayaran.php">Pembayaran</a>
    </nav>

    <main class="container">
        <h2>Detail Pembelian Minyak Jelantah</h2>

        <?php if ($message !== '' || isset($_GET['success'])): ?>
            <div class="alert <?= $message !== '' ? 'error' : 'success' ?>">
                <?= aman($message !== '' ? $message : 'Operasi berhasil!') ?>
            </div>
        <?php endif; ?>

        <form class="form-transaksi" method="POST" action="<?= aman($self) ?>">
            <h3><?= $edit ? 'Edit' : 'Tambah' ?> Detail Pembelian</h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_detail']) ?>">

            <label>ID Detail Pembelian:</label>
            <input type="text" name="id_detail_pembelian" maxlength="5"
                   placeholder="Contoh: ZAD39"
                   value="<?= aman($data['id_detail_pembelian']) ?>" <?= $edit ? 'readonly' : '' ?> required>

            <label>ID Pembelian:</label>
            <select name="id_pembeliann" id="id_pembeliann" required>
                <option value="">-- Pilih Pembelian --</option>
                <?php if ($pembelianList): ?>
                    <?php while ($p = $pembelianList->fetch_assoc()): ?>
                        <option value="<?= aman($p['id_pembeliann']) ?>"
                                data-mitra="<?= aman($p['id_mitra']) ?>"
                                <?= $data['id_pembeliann'] === $p['id_pembeliann'] ? 'selected' : '' ?>>
                            <?= aman($p['id_pembeliann'] . ' - ' . $p['nama_mitra'] . ' (' . $p['tanggal_pembelian'] . ')') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label>Mitra:</label>
            <select name="id_mitra" id="id_mitra">
                <option value="">-- Pilih Mitra (Opsional) --</option>
                <?php if ($mitraList): ?>
                    <?php while ($m = $mitraList->fetch_assoc()): ?>
                        <option value="<?= aman($m['id_mitra']) ?>"
                                <?= $data['id_mitra'] === $m['id_mitra'] ? 'selected' : '' ?>>
                            <?= aman($m['id_mitra'] . ' - ' . $m['nama_mitra'] . ' (' . $m['alamat'] . ')') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label>Jenis Minyak:</label>
            <select name="id_jenis_minyak" id="jenis_minyak" required>
                <option value="" data-harga="">-- Pilih Jenis Minyak --</option>
                <?php if ($jenisList): ?>
                    <?php while ($j = $jenisList->fetch_assoc()): ?>
                        <option value="<?= aman($j['id_jenis_minyak']) ?>"
                                data-harga="<?= aman($j['harga_per_liter']) ?>"
                                <?= $data['id_jenis_minyak'] === $j['id_jenis_minyak'] ? 'selected' : '' ?>>
                            <?= aman($j['id_jenis_minyak'] . ' - ' . $j['nama_minyak'] . ' (' . $j['nama_kategori'] . ')') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label>Volume (Liter):</label>
            <input type="number" step="0.01" min="0.01" name="volume_liter" id="volume_liter"
                   placeholder="Contoh: 75.50"
                   value="<?= aman($data['volume_liter']) ?>" required>

            <label>Harga per Liter (Rp):</label>
            <input type="number" step="0.01" min="0.01" name="harga_per_liter" id="harga_per_liter"
                   placeholder="Otomatis dari jenis minyak"
                   value="<?= aman($data['harga_per_liter']) ?>" required>

            <label>Subtotal:</label>
            <input type="text" id="subtotal_info" readonly>

            <button type="submit" name="<?= $edit ? 'update' : 'create' ?>"><?= $edit ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit): ?>
                <a href="<?= aman($self) ?>" class="btn-cancel">Batal</a>
            <?php endif; ?>
            <?php if ($filterBeli !== ''): ?>
                <a href="<?= aman($self) ?>" class="btn-cancel">Reset Filter (<?= aman($filterBeli) ?>)</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID Detail</th>
                        <th>ID Pembelian</th>
                        <th>Mitra</th>
                        <th>Jenis Minyak</th>
                        <th>Kategori</th>
                        <th>Volume (L)</th>
                        <th>Harga / L</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= aman($r['id_detail_pembelian']) ?></td>
                            <td><?= aman($r['id_pembeliann']) ?></td>
                            <td><?= aman($r['nama_mitra']) ?></td>
                            <td><?= aman($r['nama_minyak']) ?></td>
                            <td><?= aman($r['nama_kategori']) ?></td>
                            <td><?= number_format((float)($r['volume_liter'] ?? 0), 2, ',', '.') ?></td>
                            <td><?= rp($r['harga_per_liter'] ?? 0) ?></td>
                            <td><?= rp($r['subtotal'] ?? 0) ?></td>
                            <td>
                                <a class="btn-edit" href="?edit=<?= urlencode($r['id_detail_pembelian']) ?>">Edit</a>
                                <form method="POST" action="<?= aman($self) ?>" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus detail pembelian ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_detail']) ?>">
                                    <input type="hidden" name="id_detail_pembelian" value="<?= aman($r['id_detail_pembelian']) ?>">
                                    <button type="submit" name="delete" class="btn-delete">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($rows): ?>
                        <tr>
                            <td colspan="5"><strong>Total Keseluruhan</strong></td>
                            <td><strong><?= number_format($grand_vol, 2, ',', '.') ?></strong></td>
                            <td></td>
                            <td><strong><?= rp($grand_sub) ?></strong></td>
                            <td></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="9">Tidak ada data detail pembelian.</td></tr>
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

    <script>
        const beliSel = document.getElementById('id_pembeliann');
        const mitraSel = document.getElementById('id_mitra');
        const jmSel = document.getElementById('jenis_minyak');
        const volInput = document.getElementById('volume_liter');
        const hargaInput = document.getElementById('harga_per_liter');
        const subInfo = document.getElementById('subtotal_info');

        if (beliSel && mitraSel) {
            beliSel.addEventListener('change', () => {
                const mitraId = beliSel.selectedOptions[0]?.dataset.mitra || '';
                if (mitraId) mitraSel.value = mitraId;
            });
        }

        function syncHarga() {
            const opt = jmSel ? jmSel.selectedOptions[0] : null;
            const hargaDefault = opt ? opt.dataset.harga : '';
            if (hargaInput && hargaInput.value === '' && hargaDefault) {
                hargaInput.value = Number(hargaDefault).toFixed(2);
            }
            hitungSubtotal();
        }

        function hitungSubtotal() {
            const vol = volInput ? Number(volInput.value || 0) : 0;
            const harga = hargaInput ? Number(hargaInput.value || 0) : 0;
            const sub = vol * harga;
            if (subInfo) {
                subInfo.value = (vol > 0 && harga > 0)
                    ? 'Rp ' + sub.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                    : '';
            }
        }

        if (jmSel) {
            jmSel.addEventListener('change', () => {
                if (hargaInput) hargaInput.value = '';
                syncHarga();
            });
        }
        [volInput, hargaInput].forEach(el => {
            if (el) el.addEventListener('input', hitungSubtotal);
        });
        syncHarga();
    </script>
</body>
</html>
<?php $koneksi->close(); ?>