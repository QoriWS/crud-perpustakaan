-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 04, 2026 at 04:39 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_perpustakaan_crud`
--

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` char(4) NOT NULL,
  `nama` varchar(50) NOT NULL,
  `alamat` varchar(100) DEFAULT NULL,
  `tgl_daftar` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `nama`, `alamat`, `tgl_daftar`) VALUES
('A001', 'Andi Pratama', 'Jl. Kenanga 12', '2025-08-15'),
('A002', 'Siti Rahmawati', 'Jl. Melati 5', '2025-08-20'),
('A003', 'Rizky Maulana', 'Jl. Mawar 21', '2025-09-01'),
('A004', 'Dewi Lestari', 'Jl. Anggrek 7', '2025-09-10'),
('A005', 'Fajar Nugroho', 'Jl. Dahlia 3', '2026-01-05'),
('A006', 'Nadia Putri', 'Jl. Flamboyan 9', '2026-02-14');

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` char(4) NOT NULL,
  `judul` varchar(100) NOT NULL,
  `pengarang` varchar(50) NOT NULL,
  `penerbit` varchar(50) DEFAULT NULL,
  `tahun_terbit` int DEFAULT NULL,
  `stok` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id_buku`, `judul`, `pengarang`, `penerbit`, `tahun_terbit`, `stok`) VALUES
('B001', 'Sistem Basis Data', 'Abraham Silberschatz', 'McGraw-Hill', 2019, 4),
('B002', 'Pemrograman Python Dasar', 'Budi Raharjo', 'Informatika', 2021, 6),
('B003', 'Algoritma dan Struktur Data', 'Rinaldi Munir', 'Informatika', 2020, 5),
('B004', 'Rekayasa Perangkat Lunak', 'Roger Pressman', 'McGraw-Hill', 2022, 3),
('B005', 'Jaringan Komputer', 'Andrew Tanenbaum', 'Pearson', 2023, 4),
('B006', 'Kecerdasan Buatan', 'Suyanto', 'Informatika', 2024, 2),
('B007', 'Matematika Diskrit', 'Rinaldi Munir', 'Informatika', 2018, 7);

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_pinjam` int NOT NULL,
  `id_anggota` char(4) NOT NULL,
  `id_buku` char(4) NOT NULL,
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali` date DEFAULT NULL,
  `status` enum('dipinjam','kembali') NOT NULL DEFAULT 'dipinjam'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_pinjam`, `id_anggota`, `id_buku`, `tgl_pinjam`, `tgl_kembali`, `status`) VALUES
(1, 'A001', 'B001', '2026-01-10', '2026-01-17', 'kembali'),
(2, 'A002', 'B001', '2026-02-03', '2026-02-09', 'kembali'),
(3, 'A003', 'B001', '2026-03-12', '2026-03-18', 'kembali'),
(4, 'A004', 'B001', '2026-05-20', '2026-05-27', 'kembali'),
(5, 'A005', 'B001', '2026-10-02', '2026-10-08', 'kembali'),
(6, 'A001', 'B002', '2026-03-01', '2026-03-08', 'kembali'),
(7, 'A001', 'B003', '2026-06-15', '2026-06-22', 'kembali'),
(8, 'A001', 'B004', '2026-10-25', NULL, 'dipinjam'),
(9, 'A001', 'B005', '2026-11-08', NULL, 'dipinjam'),
(10, 'A002', 'B003', '2026-07-11', '2026-07-16', 'kembali'),
(11, 'A003', 'B006', '2026-10-30', NULL, 'dipinjam'),
(12, 'A004', 'B002', '2026-11-10', NULL, 'dipinjam');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`);

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_pinjam`),
  ADD KEY `id_anggota` (`id_anggota`),
  ADD KEY `id_buku` (`id_buku`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_pinjam` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`),
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
