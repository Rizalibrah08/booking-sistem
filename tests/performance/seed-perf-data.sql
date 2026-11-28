-- Data sintetis untuk uji beban (HANYA untuk database uji, mis. mbs_booking_perf).
-- Menambahkan 600 riwayat peminjaman (± 90 hari ke belakang s.d. 30 hari ke depan)
-- agar query dashboard/daftar peminjaman tidak berjalan di atas tabel kosong.
-- Jalankan SETELAH `php artisan migrate:fresh --seed`.
SET @now := NOW();
INSERT INTO peminjamans
  (user_id, asset_id, tgl_pakai, jam_mulai, jam_selesai, tujuan, is_student_borrower,
   urgensi_score, lead_time_score, saw_final_score, status, created_at, updated_at)
WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 600)
SELECT
  3 + (n MOD 5)                                             AS user_id,      -- guru/staf id 3..7
  1 + (n MOD 8)                                             AS asset_id,
  DATE_ADD(CURDATE(), INTERVAL ((n MOD 120) - 90) DAY)      AS tgl_pakai,
  MAKETIME(7 + (n MOD 8), 0, 0)                             AS jam_mulai,
  MAKETIME(8 + (n MOD 8), 30, 0)                            AS jam_selesai,
  CONCAT('Data uji beban #', n)                             AS tujuan,
  0,
  1 + (n MOD 5), 1 + (n MOD 4),
  ROUND(0.4 + (n MOD 60) / 100, 4),
  ELT(1 + (n MOD 4), 'pending', 'approved', 'rejected', 'canceled'),
  DATE_SUB(@now, INTERVAL (600 - n) HOUR),
  DATE_SUB(@now, INTERVAL (600 - n) HOUR)
FROM seq;
