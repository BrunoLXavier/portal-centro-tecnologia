-- Formulários, fase 5: pedidos administrativos (RN-105 a RN-112). As respostas de cada tipo ficam em JSON, com os
-- campos sensíveis cifrados um a um (ADR 0007); anexos fora da pasta pública; instantes em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_administrativos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `plataforma_id` INT UNSIGNED NULL DEFAULT NULL,
  `tipo` VARCHAR(20) NOT NULL,
  `respostas` MEDIUMTEXT NOT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'recebido',
  `texto_financeiro` TEXT NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `aberto_em` DATETIME NULL DEFAULT NULL,
  `estado_em` DATETIME NULL DEFAULT NULL,
  `dados_apagados_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado` (`estado`, `criado_em`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_conta` (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Anexos por campo do caminho (RN-109); "rodada" 0 é o envio, e cada "Enviar o que falta" soma um (RN-110).
CREATE TABLE IF NOT EXISTS `#__centro_administrativos_anexos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `administrativo_id` INT UNSIGNED NOT NULL,
  `campo` VARCHAR(40) NOT NULL,
  `rodada` INT UNSIGNED NOT NULL DEFAULT 0,
  `nome_original` VARCHAR(255) NOT NULL,
  `arquivo` VARCHAR(255) NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `bytes` INT UNSIGNED NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_administrativo` (`administrativo_id`, `campo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Comentários de "Enviar o que falta" (RN-110), na ordem em que chegaram.
CREATE TABLE IF NOT EXISTS `#__centro_administrativos_correcoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `administrativo_id` INT UNSIGNED NOT NULL,
  `rodada` INT UNSIGNED NOT NULL,
  `comentario` TEXT NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_administrativo` (`administrativo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- O texto breve de cada tipo do pedido administrativo, que a administração muda no painel (RN-106).
CREATE TABLE IF NOT EXISTS `#__centro_administrativos_tipos` (
  `tipo` VARCHAR(20) NOT NULL,
  `texto` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
