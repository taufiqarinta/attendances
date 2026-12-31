-- =====================================================================
-- Tabel transaksi cuti (MySQL) - data tambahan yang tidak bisa disimpan
-- di SQL Server (dbHRDprd).
--
-- Dipakai untuk CUTI PRIBADI (1100) dan CUTI KHUSUS (1300) saja.
-- Menyimpan:
--   - sisa_cuti_setelah_pengajuan : sisa cuti awal - jumlah hari pengajuan
--   - tanggal_masuk_kembali       : input manual user (tanggal lengkap)
--   - pengganti_tugas             : input manual user
--
-- Status:
--    0 = menunggu approve
--    1 = approved
--   -1 = rejected
--   -2 = cancel
-- =====================================================================

CREATE TABLE IF NOT EXISTS `cuti_transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nik` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(150) DEFAULT NULL,
  `absencetype` VARCHAR(4) NOT NULL,
  `jenisdispen` VARCHAR(10) DEFAULT NULL,
  `tahun_sumber` SMALLINT DEFAULT NULL,
  `tgl_mulai` DATE NOT NULL,
  `tgl_selesai` DATE NOT NULL,
  `jumlah_hari` INT NOT NULL DEFAULT 0,
  `sisa_cuti_awal` INT NOT NULL DEFAULT 0,
  `sisa_cuti_setelah_pengajuan` INT NOT NULL DEFAULT 0,
  `tanggal_masuk_kembali` DATE DEFAULT NULL,
  `pengganti_tugas` VARCHAR(150) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `status` TINYINT NOT NULL DEFAULT 0,
  `alasan_ditolak` VARCHAR(300) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cuti_transaksi_nik` (`nik`),
  KEY `idx_cuti_transaksi_range` (`nik`, `tgl_mulai`, `tgl_selesai`),
  KEY `idx_cuti_transaksi_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================
-- Referensi tabel yang sudah ada (tidak dibuat ulang di sini):
--   sisa_cuti_tahun_lalu      : saldo carryover cuti tahun lalu
--   cuti_carryover_transaksi  : pemakaian saldo carryover
-- =====================================================================
