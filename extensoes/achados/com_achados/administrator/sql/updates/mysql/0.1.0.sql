CREATE TABLE IF NOT EXISTS `#__achados` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `autor_id` INT UNSIGNED NOT NULL,
  `endereco` VARCHAR(2048) NOT NULL DEFAULT '',
  `titulo_tela` VARCHAR(255) NOT NULL DEFAULT '',
  `descricao` TEXT NOT NULL,
  `estado` VARCHAR(30) NOT NULL DEFAULT 'aberto',
  `dados_tecnicos` TEXT NOT NULL,
  `imagem` VARCHAR(255) NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `atualizado_em` DATETIME NOT NULL,
  `encerrado_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_autor` (`autor_id`, `criado_em`),
  KEY `idx_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__achados_marcacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `achado_id` INT UNSIGNED NOT NULL,
  `numero` INT UNSIGNED NOT NULL DEFAULT 0,
  `tipo` VARCHAR(20) NOT NULL,
  `x` DECIMAL(6,5) NOT NULL,
  `y` DECIMAL(6,5) NOT NULL,
  `largura` DECIMAL(6,5) NOT NULL,
  `altura` DECIMAL(6,5) NOT NULL,
  `comentario` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_achado` (`achado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__achados_historico` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `achado_id` INT UNSIGNED NOT NULL,
  `de` VARCHAR(30) NULL DEFAULT NULL,
  `para` VARCHAR(30) NOT NULL,
  `autor_id` INT UNSIGNED NOT NULL,
  `comentario` TEXT NULL,
  `quando` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_achado` (`achado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__achados_comentarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `achado_id` INT UNSIGNED NOT NULL,
  `autor_id` INT UNSIGNED NOT NULL,
  `texto` TEXT NOT NULL,
  `quando` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_achado` (`achado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__achados_leituras` (
  `achado_id` INT UNSIGNED NOT NULL,
  `usuario_id` INT UNSIGNED NOT NULL,
  `lido_em` DATETIME NOT NULL,
  PRIMARY KEY (`achado_id`, `usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
