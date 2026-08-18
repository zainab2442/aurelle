-- =========================================================
-- Migration: add video support to product_images
-- Run this ONCE against your existing database if you already
-- ran the original schema.sql before video uploads were added.
--
-- In phpMyAdmin: select your database -> SQL tab -> paste this -> Go
-- =========================================================
ALTER TABLE product_images
  ADD COLUMN media_type ENUM('image','video') NOT NULL DEFAULT 'image' AFTER image_path;
