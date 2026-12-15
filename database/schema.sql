CREATE DATABASE IF NOT EXISTS student_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_management;

CREATE TABLE IF NOT EXISTS `user` (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fullname VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    username VARCHAR(60) NOT NULL,
    password VARCHAR(255) NOT NULL,
    profpicId VARCHAR(255) DEFAULT NULL,
    created_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY user_email_unique (email),
    UNIQUE KEY user_username_unique (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sis_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_key VARCHAR(60) NOT NULL,
    category VARCHAR(24) NOT NULL,
    record_key VARCHAR(100) NOT NULL,
    payload LONGTEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY sis_record_unique (owner_key, category, record_key),
    KEY sis_owner_category (owner_key, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
