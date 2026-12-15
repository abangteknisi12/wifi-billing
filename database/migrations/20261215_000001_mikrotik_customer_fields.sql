-- Integrasi MikroTik: kolom layanan dan sinkronisasi pada tabel customers.
-- Idempoten untuk database lama maupun instalasi baru (schema.sql sudah memuat kolom ini).

SET @has_service_type := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'customers'
      AND COLUMN_NAME = 'service_type'
);

SET @ddl := IF(
    @has_service_type = 0,
    'ALTER TABLE customers
        ADD COLUMN service_type ENUM(''none'', ''pppoe'', ''hotspot'') NOT NULL DEFAULT ''none'' AFTER status,
        ADD COLUMN mikrotik_username VARCHAR(64) NULL AFTER service_type,
        ADD COLUMN mikrotik_password TEXT NULL AFTER mikrotik_username,
        ADD COLUMN mikrotik_profile VARCHAR(64) NULL AFTER mikrotik_password,
        ADD COLUMN mikrotik_synced_at DATETIME NULL AFTER mikrotik_profile,
        ADD COLUMN mikrotik_last_error VARCHAR(255) NULL AFTER mikrotik_synced_at,
        ADD UNIQUE KEY uniq_customers_mikrotik_username (mikrotik_username),
        ADD KEY idx_customers_service (service_type)',
    'DO 0'
);

PREPARE netbill_stmt FROM @ddl;
EXECUTE netbill_stmt;
DEALLOCATE PREPARE netbill_stmt;
