
-- ============================================
-- PLANME - CO SO DU LIEU
-- Quan ly lich ca nhan, cong viec va deadline
-- ============================================

-- 1. TAO DATABASE RIENG CHO PLANME

CREATE DATABASE IF NOT EXISTS planme
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE planme;


-- ============================================
-- 2. BANG NGUOI DUNG
-- ============================================

CREATE TABLE IF NOT EXISTS nguoi_dung (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ho_ten VARCHAR(100) NOT NULL,

    email VARCHAR(191) NOT NULL UNIQUE,

    mat_khau_hash VARCHAR(255) NOT NULL,

    ngay_tao TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================
-- 3. BANG SU KIEN
-- ============================================

CREATE TABLE IF NOT EXISTS su_kien (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    nguoi_dung_id BIGINT UNSIGNED NOT NULL,

    ten_su_kien VARCHAR(100) NOT NULL,

    ngay DATE NOT NULL,

    gio_bat_dau TIME NOT NULL,

    gio_ket_thuc TIME NOT NULL,

    loai VARCHAR(20) NOT NULL
        DEFAULT 'personal',

    mo_ta TEXT,

    ngay_tao TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_su_kien_nguoi_dung_ngay
        (nguoi_dung_id, ngay),

    CONSTRAINT fk_su_kien_nguoi_dung
        FOREIGN KEY (nguoi_dung_id)
        REFERENCES nguoi_dung(id)
        ON DELETE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================
-- 4. BANG CONG VIEC VA DEADLINE
-- ============================================

CREATE TABLE IF NOT EXISTS cong_viec (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    nguoi_dung_id BIGINT UNSIGNED NOT NULL,

    ten_cong_viec VARCHAR(100) NOT NULL,

    mo_ta TEXT,

    han_hoan_thanh DATE NOT NULL,

    da_hoan_thanh TINYINT(1) NOT NULL
        DEFAULT 0,

    ngay_tao TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_cong_viec_nguoi_dung_han
        (nguoi_dung_id, han_hoan_thanh),

    CONSTRAINT fk_cong_viec_nguoi_dung
        FOREIGN KEY (nguoi_dung_id)
        REFERENCES nguoi_dung(id)
        ON DELETE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================
-- 5. KIEM TRA KET QUA
-- ============================================

SELECT DATABASE() AS database_hien_tai;

SHOW TABLES;
