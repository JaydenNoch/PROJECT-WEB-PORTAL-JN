-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Jan 2026 pada 18.45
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
-- Database: `portal_akademik`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `dosen`
--

CREATE TABLE `dosen` (
  `id_dosen` int(11) NOT NULL,
  `nidn` varchar(20) NOT NULL,
  `nama_dosen` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT 'default.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `dosen`
--

INSERT INTO `dosen` (`id_dosen`, `nidn`, `nama_dosen`, `email`, `tgl_lahir`, `password`, `foto`) VALUES
(2, '2300018220', 'Fiftin Novianto', 'fiftin@gmail.com', '1990-01-01', '$2y$10$ddyLAl8xndGHIRO5m1HfRuKgTae5RjNFT78zXHEVuWhI0mH4Sf77W', 'dosen_1768743489_jaydenoch.png');

-- --------------------------------------------------------

--
-- Struktur dari tabel `krs`
--

CREATE TABLE `krs` (
  `id_krs` int(11) NOT NULL,
  `id_mhs` int(11) DEFAULT NULL,
  `id_mk` int(11) DEFAULT NULL,
  `id_dosen` int(11) DEFAULT NULL,
  `semester_ambil` int(11) DEFAULT NULL,
  `nilai_angka` float DEFAULT NULL,
  `nilai_huruf` varchar(2) DEFAULT NULL,
  `bobot` float DEFAULT NULL,
  `status_krs` enum('Pending','Disetujui') DEFAULT 'Disetujui'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `krs`
--

INSERT INTO `krs` (`id_krs`, `id_mhs`, `id_mk`, `id_dosen`, `semester_ambil`, `nilai_angka`, `nilai_huruf`, `bobot`, `status_krs`) VALUES
(5, 6, 1, 2, 0, 100, 'A', 4, 'Disetujui'),
(6, 4, 1, 2, 0, NULL, NULL, NULL, 'Disetujui');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id_mhs` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `asal` varchar(100) DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `semester_sekarang` int(11) DEFAULT 1,
  `foto` varchar(255) DEFAULT 'default.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mahasiswa`
--

INSERT INTO `mahasiswa` (`id_mhs`, `nim`, `nama_lengkap`, `email`, `asal`, `tgl_lahir`, `password`, `semester_sekarang`, `foto`) VALUES
(4, '2300018222', 'Zaidan Ahmad Ath Thoriq', 'jay@gmail.com', 'Informatika', '2005-11-19', '$2y$10$rNUIjN./hhfCToSxfBBr1e8nHS1jVnsiOTQGWNr6x4ucNWWkXZxdW', 1, 'default.jpg'),
(5, '2300018221', 'Anfaldi Fernanda', 'falsi@gmail.com', 'Informatika', '2001-03-18', '$2y$10$HFSHee7SEc56fa2g7ywDFOEtSAZen4BkBzffPK8LrgmRrs5dSqnaC', 1, 'default.jpg'),
(6, '2300018228', 'Alfi Dias Saputra', 'd@gmail.com', 'Informatika', '2000-02-18', '$2y$10$mlLoeS9kXFABaowU0pHej.nKOOKWlExERvL6FEDPuL5N50RA2H47i', 1, 'default.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `matakuliah`
--

CREATE TABLE `matakuliah` (
  `id_mk` int(11) NOT NULL,
  `kode_mk` varchar(10) NOT NULL,
  `nama_mk` varchar(100) NOT NULL,
  `sks` int(11) NOT NULL,
  `semester_mk` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `matakuliah`
--

INSERT INTO `matakuliah` (`id_mk`, `kode_mk`, `nama_mk`, `sks`, `semester_mk`) VALUES
(1, 'MK001', 'Pemrograman Web Dinamis', 3, 3),
(2, 'MK002', 'Basis Data Terstruktur', 3, 3);

-- --------------------------------------------------------

--
-- Struktur dari tabel `materi`
--

CREATE TABLE `materi` (
  `id_materi` int(11) NOT NULL,
  `id_mk` int(11) DEFAULT NULL,
  `id_dosen` int(11) DEFAULT NULL,
  `judul_materi` varchar(255) NOT NULL,
  `nama_file` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `tgl_upload` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_presensi_open` tinyint(1) DEFAULT 1,
  `pertemuan_ke` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `materi`
--

INSERT INTO `materi` (`id_materi`, `id_mk`, `id_dosen`, `judul_materi`, `nama_file`, `file_path`, `tgl_upload`, `is_presensi_open`, `pertemuan_ke`) VALUES
(4, 1, 2, 'CRUD', '1768743521_ANALISIS DAN PERAMALAN HARGA EMAS ANTAM MENGGUNKAN METODE ARIMA DAN MOVING AVERAGE_DM . H.pdf', '', '2026-01-18 13:38:41', 0, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `mk_dosen`
--

CREATE TABLE `mk_dosen` (
  `id_mk_dosen` int(11) NOT NULL,
  `id_mk` int(11) DEFAULT NULL,
  `id_dosen` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mk_dosen`
--

INSERT INTO `mk_dosen` (`id_mk_dosen`, `id_mk`, `id_dosen`) VALUES
(2, 1, 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `presensi`
--

CREATE TABLE `presensi` (
  `id_presensi` int(11) NOT NULL,
  `id_materi` int(11) NOT NULL,
  `id_mhs` int(11) NOT NULL,
  `tgl_presensi` datetime DEFAULT current_timestamp(),
  `status` enum('Hadir','Izin','Sakit','Alpa') DEFAULT 'Hadir'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `presensi`
--

INSERT INTO `presensi` (`id_presensi`, `id_materi`, `id_mhs`, `tgl_presensi`, `status`) VALUES
(3, 4, 6, '2026-01-18 20:39:50', 'Hadir');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `dosen`
--
ALTER TABLE `dosen`
  ADD PRIMARY KEY (`id_dosen`),
  ADD UNIQUE KEY `nidn` (`nidn`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `krs`
--
ALTER TABLE `krs`
  ADD PRIMARY KEY (`id_krs`),
  ADD KEY `id_mhs` (`id_mhs`),
  ADD KEY `id_mk` (`id_mk`),
  ADD KEY `id_dosen` (`id_dosen`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id_mhs`),
  ADD UNIQUE KEY `nim` (`nim`);

--
-- Indeks untuk tabel `matakuliah`
--
ALTER TABLE `matakuliah`
  ADD PRIMARY KEY (`id_mk`),
  ADD UNIQUE KEY `kode_mk` (`kode_mk`);

--
-- Indeks untuk tabel `materi`
--
ALTER TABLE `materi`
  ADD PRIMARY KEY (`id_materi`),
  ADD KEY `id_mk` (`id_mk`),
  ADD KEY `id_dosen` (`id_dosen`);

--
-- Indeks untuk tabel `mk_dosen`
--
ALTER TABLE `mk_dosen`
  ADD PRIMARY KEY (`id_mk_dosen`),
  ADD KEY `id_mk` (`id_mk`),
  ADD KEY `id_dosen` (`id_dosen`);

--
-- Indeks untuk tabel `presensi`
--
ALTER TABLE `presensi`
  ADD PRIMARY KEY (`id_presensi`),
  ADD KEY `fk_materi` (`id_materi`),
  ADD KEY `fk_mhs` (`id_mhs`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `dosen`
--
ALTER TABLE `dosen`
  MODIFY `id_dosen` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `krs`
--
ALTER TABLE `krs`
  MODIFY `id_krs` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id_mhs` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `matakuliah`
--
ALTER TABLE `matakuliah`
  MODIFY `id_mk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `materi`
--
ALTER TABLE `materi`
  MODIFY `id_materi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `mk_dosen`
--
ALTER TABLE `mk_dosen`
  MODIFY `id_mk_dosen` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `presensi`
--
ALTER TABLE `presensi`
  MODIFY `id_presensi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `krs`
--
ALTER TABLE `krs`
  ADD CONSTRAINT `krs_ibfk_1` FOREIGN KEY (`id_mhs`) REFERENCES `mahasiswa` (`id_mhs`) ON DELETE CASCADE,
  ADD CONSTRAINT `krs_ibfk_2` FOREIGN KEY (`id_mk`) REFERENCES `matakuliah` (`id_mk`),
  ADD CONSTRAINT `krs_ibfk_3` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id_dosen`);

--
-- Ketidakleluasaan untuk tabel `materi`
--
ALTER TABLE `materi`
  ADD CONSTRAINT `materi_ibfk_1` FOREIGN KEY (`id_mk`) REFERENCES `matakuliah` (`id_mk`),
  ADD CONSTRAINT `materi_ibfk_2` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id_dosen`);

--
-- Ketidakleluasaan untuk tabel `mk_dosen`
--
ALTER TABLE `mk_dosen`
  ADD CONSTRAINT `mk_dosen_ibfk_1` FOREIGN KEY (`id_mk`) REFERENCES `matakuliah` (`id_mk`) ON DELETE CASCADE,
  ADD CONSTRAINT `mk_dosen_ibfk_2` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id_dosen`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `presensi`
--
ALTER TABLE `presensi`
  ADD CONSTRAINT `fk_materi` FOREIGN KEY (`id_materi`) REFERENCES `materi` (`id_materi`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mhs` FOREIGN KEY (`id_mhs`) REFERENCES `mahasiswa` (`id_mhs`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
