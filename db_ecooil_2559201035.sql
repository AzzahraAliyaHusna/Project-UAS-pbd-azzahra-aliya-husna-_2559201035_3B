-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 29 Des 2026 pada 14.27
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_ecooil_2559201035`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_detail_pembelian_035`
--

CREATE TABLE `tbl_detail_pembelian_035` (
  `id_detail_pembelian` varchar(5) NOT NULL,
  `id_pembeliann` varchar(5) NOT NULL,
  `id_jenis_minyak` varchar(4) NOT NULL,
  `volume_liter` decimal(10,2) NOT NULL,
  `harga_per_liter` decimal(11,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_detail_pembelian_035`
--

INSERT INTO `tbl_detail_pembelian_035` (`id_detail_pembelian`, `id_pembeliann`, `id_jenis_minyak`, `volume_liter`, `harga_per_liter`) VALUES
('ZAD39', 'XSD29', 'MU90', 75.50, 4.50),
('ZAF44', 'XZS30', 'MW70', 65.00, 5.00),
('ZAR54', 'XTR27', 'MQ10', 80.00, 6.00),
('ZAS21', 'XPL28', 'MS50', 100.00, 5.50),
('ZAY67', 'XTN26', 'ME20', 120.50, 7.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_jenis_minyak _035`
--

CREATE TABLE `tbl_jenis_minyak _035` (
  `id_jenis_minyak` varchar(4) NOT NULL,
  `id_kategori` varchar(5) NOT NULL,
  `nama_minyak` varchar(100) NOT NULL,
  `harga_per_liter` decimal(11,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_jenis_minyak _035`
--

INSERT INTO `tbl_jenis_minyak _035` (`id_jenis_minyak`, `id_kategori`, `nama_minyak`, `harga_per_liter`) VALUES
('ME20', 'AG001', 'Minyak kelapa tersaring', 7.00),
('MQ10', 'AG002', 'Minyak sawit tersaring ', 6.00),
('MS50', 'AG003', 'Minyak campuran tersaring ', 5.50),
('MU90', 'AG004', 'Minyak sawit belum tersaring ', 4.50),
('MW70', 'AG005', 'Minyak kelapa belum tersaring ', 5.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_kategori_035`
--

CREATE TABLE `tbl_kategori_035` (
  `id_kategori` varchar(5) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_kategori_035`
--

INSERT INTO `tbl_kategori_035` (`id_kategori`, `nama_kategori`) VALUES
('AG001', 'Minyak kelapa'),
('AG002', 'Minyak sawit'),
('AG003', 'Minyak campuran'),
('AG004', 'Minyak sawit'),
('AG005', 'Minyak kelapa');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_mitra_035`
--

CREATE TABLE `tbl_mitra_035` (
  `id_mitra` varchar(5) NOT NULL,
  `nama_mitra` varchar(100) NOT NULL,
  `alamat` varchar(200) NOT NULL,
  `no_hp` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_mitra_035`
--

INSERT INTO `tbl_mitra_035` (`id_mitra`, `nama_mitra`, `alamat`, `no_hp`) VALUES
('ARA05', 'Karina aespa', 'Surabaya', '087889734705'),
('ARA06', 'Stela h2h', 'Jaksel', '087885495773'),
('ARA07', 'Sion nct ', 'Bandung', '087889733051'),
('ARA08', 'Juhoon cortis', 'Bali', '087889903495'),
('ARA09', 'Jaemin nct', 'Depok', '087889909882');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_pembayaran_035`
--

CREATE TABLE `tbl_pembayaran_035` (
  `id_pembayaran` varchar(5) NOT NULL,
  `id_pembeliann` varchar(5) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `metode_bayar` enum('''Tunai''','''Transfer''','','','') NOT NULL,
  `jumlah_bayar` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_pembayaran_035`
--

INSERT INTO `tbl_pembayaran_035` (`id_pembayaran`, `id_pembeliann`, `tanggal_bayar`, `metode_bayar`, `jumlah_bayar`) VALUES
('ADU20', 'ZAY67', '2027-05-07', '\'Tunai\'', 430.00),
('AES66', 'ZAD39', '2027-05-03', '\'Tunai\'', 339.75),
('ALU22', 'ZAS21', '2027-05-06', '\'Transfer\'', 356.70),
('ART99', 'ZAF44', '2027-05-04', '\'Transfer\'', 450.00),
('AWU33', 'ZAR54', '2027-05-05', '\'Tunai\'', 349.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_pembelian_035`
--

CREATE TABLE `tbl_pembelian_035` (
  `id_pembeliann` varchar(5) NOT NULL,
  `id_mitra` varchar(5) NOT NULL,
  `tanggal_pembelian` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_pembelian_035`
--

INSERT INTO `tbl_pembelian_035` (`id_pembeliann`, `id_mitra`, `tanggal_pembelian`) VALUES
('ZAD39', 'ARA05', '2027-02-11'),
('ZAF44', 'ARA06', '2027-02-12'),
('ZAR54', 'ARA07', '2027-02-13'),
('ZAS21', 'ARA08', '2027-02-14'),
('ZAY67', 'ARA09', '2027-02-15');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `tbl_detail_pembelian_035`
--
ALTER TABLE `tbl_detail_pembelian_035`
  ADD PRIMARY KEY (`id_detail_pembelian`),
  ADD KEY `id_pembeliann` (`id_pembeliann`),
  ADD KEY `id_jenis_minyak` (`id_jenis_minyak`);

--
-- Indeks untuk tabel `tbl_jenis_minyak _035`
--
ALTER TABLE `tbl_jenis_minyak _035`
  ADD PRIMARY KEY (`id_jenis_minyak`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `tbl_kategori_035`
--
ALTER TABLE `tbl_kategori_035`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `tbl_mitra_035`
--
ALTER TABLE `tbl_mitra_035`
  ADD PRIMARY KEY (`id_mitra`);

--
-- Indeks untuk tabel `tbl_pembayaran_035`
--
ALTER TABLE `tbl_pembayaran_035`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_pembeliann` (`id_pembeliann`);

--
-- Indeks untuk tabel `tbl_pembelian_035`
--
ALTER TABLE `tbl_pembelian_035`
  ADD PRIMARY KEY (`id_pembeliann`),
  ADD KEY `id_mitra` (`id_mitra`);

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tbl_detail_pembelian_035`
--
ALTER TABLE `tbl_detail_pembelian_035`
  ADD CONSTRAINT `tbl_detail_pembelian_035_ibfk_1` FOREIGN KEY (`id_jenis_minyak`) REFERENCES `tbl_jenis_minyak _035` (`id_jenis_minyak`);

--
-- Ketidakleluasaan untuk tabel `tbl_jenis_minyak _035`
--
ALTER TABLE `tbl_jenis_minyak _035`
  ADD CONSTRAINT `tbl_jenis_minyak _035_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `tbl_kategori_035` (`id_kategori`);

--
-- Ketidakleluasaan untuk tabel `tbl_pembayaran_035`
--
ALTER TABLE `tbl_pembayaran_035`
  ADD CONSTRAINT `tbl_pembayaran_035_ibfk_1` FOREIGN KEY (`id_pembeliann`) REFERENCES `tbl_pembelian_035` (`id_pembeliann`);

--
-- Ketidakleluasaan untuk tabel `tbl_pembelian_035`
--
ALTER TABLE `tbl_pembelian_035`
  ADD CONSTRAINT `tbl_pembelian_035_ibfk_1` FOREIGN KEY (`id_mitra`) REFERENCES `tbl_mitra_035` (`id_mitra`),
  ADD CONSTRAINT `tbl_pembelian_035_ibfk_2` FOREIGN KEY (`id_pembeliann`) REFERENCES `tbl_detail_pembelian_035` (`id_detail_pembelian`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
