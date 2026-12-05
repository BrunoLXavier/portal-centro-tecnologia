-- Configuração dos formulários pelo painel (ADR 0008): só o que a administração mudou em cada campo ou bloco.
CREATE TABLE IF NOT EXISTS `#__centro_formularios_ajustes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `formulario` VARCHAR(40) NOT NULL,
  `bloco` VARCHAR(60) NOT NULL,
  `campo` VARCHAR(60) NULL DEFAULT NULL,
  `rotulo` VARCHAR(255) NULL DEFAULT NULL,
  `ajuda` VARCHAR(1000) NULL DEFAULT NULL,
  `aparece` TINYINT NULL DEFAULT NULL,
  `obrigatorio` TINYINT NULL DEFAULT NULL,
  `limites` JSON NULL DEFAULT NULL,
  `ordem` INT NULL DEFAULT NULL,
  `alterado_em` DATETIME NOT NULL,
  `alterado_por` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_formulario_bloco_campo` (`formulario`, `bloco`, `campo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
