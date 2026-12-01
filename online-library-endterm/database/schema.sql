-- Online Library — database schema (MySQL 5.7+ / MariaDB 10.3+)
-- Import this file first (phpMyAdmin -> Import), then database/seed.sql.

CREATE DATABASE IF NOT EXISTS online_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE online_library;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_log, reviews, bookings, booking_statuses, book_genres, books, genres, authors, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. roles: access levels (RBAC)
CREATE TABLE roles (
  id   TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(20) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB;

-- 2. users
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id       TINYINT UNSIGNED NOT NULL DEFAULT 2,
  first_name    VARCHAR(50)  NOT NULL,
  last_name     VARCHAR(50)  NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,          -- bcrypt hash made by password_hash()
  phone         VARCHAR(25)  NULL,
  dob           DATE         NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB;

-- 3. authors
CREATE TABLE authors (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name    VARCHAR(100) NOT NULL,
  country VARCHAR(60)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_authors_name (name)
) ENGINE=InnoDB;

-- 4. genres
CREATE TABLE genres (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(40)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_genres_name (name)
) ENGINE=InnoDB;

-- 5. books  (copies = free paper copies right now)
CREATE TABLE books (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_id    INT UNSIGNED NOT NULL,
  title        VARCHAR(150) NOT NULL,
  publish_year SMALLINT UNSIGNED NOT NULL,
  pages        SMALLINT UNSIGNED NOT NULL,
  description  TEXT NOT NULL,
  cover        VARCHAR(80) NOT NULL DEFAULT 'default.svg',
  has_paper    TINYINT(1) NOT NULL DEFAULT 1,
  has_ebook    TINYINT(1) NOT NULL DEFAULT 0,
  has_audio    TINYINT(1) NOT NULL DEFAULT 0,
  copies       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  added_at     DATE NOT NULL,
  PRIMARY KEY (id),
  KEY idx_books_title (title),
  KEY idx_books_author (author_id),
  CONSTRAINT fk_books_author FOREIGN KEY (author_id) REFERENCES authors (id),
  CONSTRAINT chk_books_format CHECK (has_paper = 1 OR has_ebook = 1)
) ENGINE=InnoDB;

-- 6. book_genres: many-to-many between books and genres
CREATE TABLE book_genres (
  book_id  INT UNSIGNED NOT NULL,
  genre_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (book_id, genre_id),
  CONSTRAINT fk_bg_book  FOREIGN KEY (book_id)  REFERENCES books (id)  ON DELETE CASCADE,
  CONSTRAINT fk_bg_genre FOREIGN KEY (genre_id) REFERENCES genres (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. booking_statuses (holds_copy = 1: a paper booking in this status keeps one copy)
CREATE TABLE booking_statuses (
  id         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(20) NOT NULL,
  holds_copy TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_status_name (name)
) ENGINE=InnoDB;

-- 8. bookings (borrow / reserve requests)
CREATE TABLE bookings (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  book_id     INT UNSIGNED NOT NULL,
  status_id   TINYINT UNSIGNED NOT NULL DEFAULT 1,
  format      ENUM('paper','ebook') NOT NULL,
  type        ENUM('borrow','reserve') NOT NULL,
  start_date  DATE NOT NULL,
  days        TINYINT UNSIGNED NOT NULL,
  return_date DATE NOT NULL,
  pickup_time TIME NULL,
  note        VARCHAR(300) NOT NULL DEFAULT '',
  copy_held   TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_book (book_id),
  KEY idx_bookings_status (status_id),
  KEY idx_bookings_start (start_date),
  CONSTRAINT fk_bookings_user   FOREIGN KEY (user_id)   REFERENCES users (id)            ON DELETE CASCADE,
  CONSTRAINT fk_bookings_book   FOREIGN KEY (book_id)   REFERENCES books (id)            ON DELETE CASCADE,
  CONSTRAINT fk_bookings_status FOREIGN KEY (status_id) REFERENCES booking_statuses (id),
  CONSTRAINT chk_bookings_days  CHECK (days BETWEEN 1 AND 30)
) ENGINE=InnoDB AUTO_INCREMENT=10234;

-- 9. reviews: one review per user per book
CREATE TABLE reviews (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  book_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  rating     TINYINT UNSIGNED NOT NULL,
  comment    VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_user_book (book_id, user_id),
  CONSTRAINT fk_reviews_book FOREIGN KEY (book_id) REFERENCES books (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- 10. activity_log: audit trail of important actions
CREATE TABLE activity_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(40)  NOT NULL,
  details    VARCHAR(255) NOT NULL DEFAULT '',
  ip         VARCHAR(45)  NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_user (user_id),
  KEY idx_log_created (created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;
