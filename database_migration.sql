-- Jalankan satu kali pada database sempatcoffee.
-- Kolom ini menyimpan apakah transfer dilakukan melalui QRIS atau bank.
ALTER TABLE pembayaran
ADD COLUMN jenis_transfer ENUM('qris','bank') NULL
AFTER metode;

-- Kolom untuk mencatat uang tunai yang diterima dan kembalian.
ALTER TABLE pembayaran
ADD COLUMN uang_diterima INT UNSIGNED NULL AFTER jumlah_bayar,
ADD COLUMN kembalian INT UNSIGNED NULL AFTER uang_diterima;
