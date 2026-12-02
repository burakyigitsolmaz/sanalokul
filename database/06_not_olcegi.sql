-- =====================================================================
-- Not ölçeği güncellemesi: A / B1..B3 / C1..C3 / F1..F4
--
-- Bu betik YALNIZCA mevcut (eski ölçekle kurulmuş) veritabanını
-- güncellemek içindir. Sıfırdan kurulumda 01_schema.sql ve
-- 03_triggers.sql zaten yeni tanımları içerir.
--
-- Uygulamak için:
--   C:\xampp\mysql\bin\mysql.exe -u root sanalokul < database\06_not_olcegi.sql
-- =====================================================================

SET NAMES utf8mb4;

-- 1) Özel durum kolonu (F3 = sınava girmedi, F4 = devamsız)
ALTER TABLE notlar
    ADD COLUMN IF NOT EXISTS ozel_durum VARCHAR(10) NULL
        COMMENT 'girmedi (F3) | devamsiz (F4)' AFTER harf_notu;

-- CHECK kısıtı yoksa ekle (MariaDB ADD CONSTRAINT IF NOT EXISTS desteklemez)
SET @kisit_var := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notlar'
      AND CONSTRAINT_NAME = 'chk_not_ozel_durum'
);

SET @sql := IF(@kisit_var = 0,
    'ALTER TABLE notlar ADD CONSTRAINT chk_not_ozel_durum CHECK (ozel_durum IS NULL OR ozel_durum IN (''girmedi'', ''devamsiz''))',
    'SELECT ''chk_not_ozel_durum zaten var'' AS bilgi');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

DELIMITER $$

DROP TRIGGER IF EXISTS trg_notlar_hesapla_ins$$
CREATE TRIGGER trg_notlar_hesapla_ins
BEFORE INSERT ON notlar
FOR EACH ROW
BEGIN
    IF NEW.ozel_durum IS NOT NULL THEN
        SET NEW.ortalama  = NULL;
        SET NEW.harf_notu = CASE NEW.ozel_durum
            WHEN 'girmedi'  THEN 'F3'
            WHEN 'devamsiz' THEN 'F4'
            ELSE NULL
        END;
    ELSEIF NEW.vize IS NULL OR NEW.`final` IS NULL THEN
        SET NEW.ortalama  = NULL;
        SET NEW.harf_notu = NULL;
    ELSE
        SET NEW.ortalama = ROUND(NEW.vize * 0.40 + NEW.`final` * 0.60, 2);
        SET NEW.harf_notu = CASE
            WHEN NEW.ortalama >= 90 THEN 'A'
            WHEN NEW.ortalama >= 85 THEN 'B1'
            WHEN NEW.ortalama >= 80 THEN 'B2'
            WHEN NEW.ortalama >= 75 THEN 'B3'
            WHEN NEW.ortalama >= 70 THEN 'C1'
            WHEN NEW.ortalama >= 65 THEN 'C2'
            WHEN NEW.ortalama >= 60 THEN 'C3'
            WHEN NEW.ortalama >= 50 THEN 'F1'
            ELSE 'F2'
        END;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_notlar_hesapla_upd$$
CREATE TRIGGER trg_notlar_hesapla_upd
BEFORE UPDATE ON notlar
FOR EACH ROW
BEGIN
    IF NEW.ozel_durum IS NOT NULL THEN
        SET NEW.ortalama  = NULL;
        SET NEW.harf_notu = CASE NEW.ozel_durum
            WHEN 'girmedi'  THEN 'F3'
            WHEN 'devamsiz' THEN 'F4'
            ELSE NULL
        END;
    ELSEIF NEW.vize IS NULL OR NEW.`final` IS NULL THEN
        SET NEW.ortalama  = NULL;
        SET NEW.harf_notu = NULL;
    ELSE
        SET NEW.ortalama = ROUND(NEW.vize * 0.40 + NEW.`final` * 0.60, 2);
        SET NEW.harf_notu = CASE
            WHEN NEW.ortalama >= 90 THEN 'A'
            WHEN NEW.ortalama >= 85 THEN 'B1'
            WHEN NEW.ortalama >= 80 THEN 'B2'
            WHEN NEW.ortalama >= 75 THEN 'B3'
            WHEN NEW.ortalama >= 70 THEN 'C1'
            WHEN NEW.ortalama >= 65 THEN 'C2'
            WHEN NEW.ortalama >= 60 THEN 'C3'
            WHEN NEW.ortalama >= 50 THEN 'F1'
            ELSE 'F2'
        END;
    END IF;
END$$

DELIMITER ;

-- 2) Mevcut notları yeni ölçekle yeniden hesapla
UPDATE notlar SET vize = vize;

-- 3) Harf notu dağılımı view'ını yeniden oluştur
CREATE OR REPLACE VIEW v_harf_notu_dagilimi AS
SELECT
    dn.id                                    AS donem_id,
    dn.ad                                    AS donem,
    COALESCE(n.harf_notu, '-')               AS harf_notu,
    COUNT(*)                                 AS adet
FROM notlar n
    JOIN ders_kayitlari dk  ON dk.id = n.ders_kaydi_id
    JOIN ders_acilislari da ON da.id = dk.ders_acilis_id
    JOIN donemler dn        ON dn.id = da.donem_id
WHERE dk.durum = 'aktif'
GROUP BY dn.id, dn.ad, n.harf_notu
ORDER BY dn.id DESC,
         FIELD(COALESCE(n.harf_notu, '-'),
               'A', 'B1', 'B2', 'B3', 'C1', 'C2', 'C3',
               'F1', 'F2', 'F3', 'F4', '-');
