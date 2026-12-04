-- Quem está no prédio (6.5, RN-42): unidades (institutos, centros e áreas) e os coordenadores de cada uma.
CREATE TABLE IF NOT EXISTS `#__centro_unidades` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `tipo` VARCHAR(20) NOT NULL,
  `competencias` VARCHAR(255) NOT NULL DEFAULT '',
  `ordem` INT NOT NULL DEFAULT 0,
  `publicada` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_publicada_ordem` (`publicada`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_coordenadores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unidade_id` INT UNSIGNED NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `ramal` VARCHAR(20) NOT NULL DEFAULT '',
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_unidade` (`unidade_id`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
