-- Notícias enviadas pelo site (RN-30, RN-37 a RN-39): ficam aqui até a administração transformar ou descartar.
CREATE TABLE IF NOT EXISTS `#__centro_noticias_enviadas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(200) NOT NULL,
  `texto` MEDIUMTEXT NOT NULL,
  `categoria_id` INT UNSIGNED NOT NULL,
  `edicao_id` INT UNSIGNED NULL DEFAULT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT '',
  `foto_descricao` VARCHAR(255) NOT NULL DEFAULT '',
  `autorizacao` VARCHAR(20) NOT NULL DEFAULT '',
  `nome` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'recebida',
  `artigo_id` INT UNSIGNED NULL DEFAULT NULL,
  `motivo_id` INT UNSIGNED NULL DEFAULT NULL,
  `criada_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado_criada` (`estado`, `criada_em`),
  KEY `idx_conta` (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
