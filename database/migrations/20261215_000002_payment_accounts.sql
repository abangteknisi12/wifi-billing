-- Rekening pembayaran, QRIS, dan kontak bantuan awal.
-- Idempoten: nilai yang sudah pernah diubah admin tidak ditimpa.

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('payment_accounts', '[{"label":"NAGARI","number":"05020234000445","holder":"HENDRA YONO","type":"bank"},{"label":"BRI","number":"548701015172538","holder":"HENDRA YONO","type":"bank"},{"label":"BNI","number":"1387519982","holder":"HENDRA YONO","type":"bank"},{"label":"BTN","number":"119301500010783","holder":"HENDRA YONO","type":"bank"},{"label":"SEABANK","number":"901342161869","holder":"HENDRA YONO","type":"bank"},{"label":"DANA","number":"082284665609","holder":"HENDRA YONO","type":"ewallet"},{"label":"OVO","number":"082284665609","holder":"HENDRA YONO","type":"ewallet"},{"label":"LINKaja","number":"082284665609","holder":"HENDRA YONO","type":"ewallet"},{"label":"ShopeePay","number":"082284665609","holder":"HENDRA YONO","type":"ewallet"}]'),
('payment_note', 'INFO PELANGGAN - HARAP TEPAT WAKTU, BIAR INTERNET TIDAK TERPUTUS.\nUntuk iuran offline dan online, pembayaran tersedia di rekening berikut:'),
('payment_qr_image', 'img/qris-hf-media.jpg'),
('support_website', 'https://hfmedia.my.id'),
('support_whatsapp', '082284665609'),
('support_cs', '085173355609');

UPDATE settings SET setting_value = '082284665609'
WHERE setting_key = 'company_phone' AND setting_value IN ('0812-0000-0000', '');

UPDATE settings SET setting_value = 'NAGARI'
WHERE setting_key = 'bank_name' AND setting_value IN ('BCA', '');

UPDATE settings SET setting_value = '05020234000445'
WHERE setting_key = 'bank_account_number' AND setting_value IN ('1234567890', '');

UPDATE settings SET setting_value = 'HENDRA YONO'
WHERE setting_key = 'bank_account_name' AND setting_value IN ('NetBill Internet', '');
