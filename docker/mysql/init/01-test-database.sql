-- Base de test utilisée par PHPUnit (DECISIONS.md, R9).
-- MySQL n'exécute ce script qu'une fois, à la création du volume de données.
CREATE DATABASE IF NOT EXISTS `resto_test`;
GRANT ALL PRIVILEGES ON `resto_test`.* TO 'app'@'%';
