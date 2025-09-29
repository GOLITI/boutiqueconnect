-- init.sql - Initialisation de la base de données
CREATE DATABASE IF NOT EXISTS boutiqueconnect;
USE boutiqueconnect;

-- Configuration UTF8
ALTER DATABASE boutiqueconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Créer un utilisateur pour l'application
CREATE USER IF NOT EXISTS 'boutiqueconnect'@'%' IDENTIFIED BY 'password';
GRANT ALL PRIVILEGES ON boutiqueconnect.* TO 'boutiqueconnect'@'%';
FLUSH PRIVILEGES;