-- Menghapus tabel lama untuk memastikan setup yang bersih
DROP TABLE IF EXISTS `kehadiran`;
DROP TABLE IF EXISTS `konten_acara`;

-- Tabel untuk menyimpan status kehadiran (In/Out)
-- Menggunakan `nama` sebagai PRIMARY KEY adalah kunci untuk mencegah duplikasi
CREATE TABLE `kehadiran` (
  `nama` varchar(255) NOT NULL,
  `status` enum('in','out') NOT NULL,
  `waktu_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel untuk konten halaman yang bisa diubah-ubah melalui halaman admin
CREATE TABLE `konten_acara` (
  `id` int(11) NOT NULL DEFAULT 1,
  `judul` varchar(255) NOT NULL,
  `deskripsi` text NOT NULL,
  `tanggal` datetime NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `gambar_background` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Mengisi data awal untuk konten acara agar halaman tidak kosong
-- Anda bisa mengubah ini nanti melalui halaman admin.php
INSERT INTO `konten_acara` (`id`, `judul`, `deskripsi`, `tanggal`, `lokasi`, `gambar_background`) VALUES
(1, 'Undangan Kulineran Bebek Ganio', 'Sebuah undangan eksklusif untuk menikmati sensasi renyah dan gurih dari Bebek Ganio yang legendaris. Mari sejenak lupakan rutinitas dan rayakan momen bersama.', '2025-09-04 12:00:00', 'GWP MX PE G', 'bebek.jpg');