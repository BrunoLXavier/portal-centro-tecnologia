-- Formulários, fase 1. Início e fim passam a ser data e hora contínuas (RN-13): as visitas de um dia só levam a
-- data para as duas pontas, no relógio de parede de antes.
ALTER TABLE `#__centro_visitas`
  ADD COLUMN `natureza` VARCHAR(10) NOT NULL DEFAULT 'visita' AFTER `id`,
  ADD COLUMN `inicio_em` DATETIME NULL DEFAULT NULL AFTER `natureza`,
  ADD COLUMN `fim_em` DATETIME NULL DEFAULT NULL AFTER `inicio_em`;
UPDATE `#__centro_visitas` SET `inicio_em` = TIMESTAMP(`data`, `inicio`), `fim_em` = TIMESTAMP(`data`, `fim`);
ALTER TABLE `#__centro_visitas`
  MODIFY `inicio_em` DATETIME NOT NULL,
  MODIFY `fim_em` DATETIME NOT NULL,
  DROP INDEX `idx_data_sala`,
  DROP COLUMN `data`,
  DROP COLUMN `inicio`,
  DROP COLUMN `fim`,
  ADD KEY `idx_inicio_sala` (`inicio_em`, `sala_id`);

-- Campos do Forms na visita e no evento (RN-26 a RN-28, RN-48, RN-54).
ALTER TABLE `#__centro_visitas`
  ADD COLUMN `telefone` VARCHAR(30) NULL DEFAULT NULL AFTER `email`,
  ADD COLUMN `procedencia` VARCHAR(20) NULL DEFAULT NULL AFTER `origem`,
  ADD COLUMN `area_interesse_id` INT UNSIGNED NULL DEFAULT NULL AFTER `procedencia`,
  ADD COLUMN `projeto` VARCHAR(255) NULL DEFAULT NULL AFTER `area_interesse_id`,
  ADD COLUMN `iniciativa` VARCHAR(10) NULL DEFAULT NULL AFTER `projeto`,
  ADD COLUMN `pessoas` SMALLINT UNSIGNED NULL DEFAULT NULL AFTER `iniciativa`,
  ADD COLUMN `placas` TEXT NULL DEFAULT NULL AFTER `pessoas`,
  ADD COLUMN `alimentacao_id` INT UNSIGNED NULL DEFAULT NULL AFTER `placas`,
  ADD COLUMN `dados_contabeis` TEXT NULL DEFAULT NULL AFTER `alimentacao_id`,
  ADD COLUMN `evento_nome` VARCHAR(255) NULL DEFAULT NULL AFTER `dados_contabeis`,
  ADD COLUMN `evento_descricao` TEXT NULL DEFAULT NULL AFTER `evento_nome`,
  ADD COLUMN `evento_cronograma` TEXT NULL DEFAULT NULL AFTER `evento_descricao`,
  ADD COLUMN `ciente_em` DATETIME NULL DEFAULT NULL AFTER `aberta_em`,
  ADD COLUMN `lembrete_dispensado_em` DATETIME NULL DEFAULT NULL AFTER `ciente_em`;

-- Opção de alimentação que pede dados contábeis (RN-28); só a lista Alimentação usa.
ALTER TABLE `#__centro_opcoes` ADD COLUMN `pede_contabeis` TINYINT NOT NULL DEFAULT 0 AFTER `endereco`;

CREATE TABLE IF NOT EXISTS `#__centro_visitas_escolhas` (
  `visita_id` INT UNSIGNED NOT NULL,
  `lista` VARCHAR(40) NOT NULL,
  `opcao_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`visita_id`, `lista`, `opcao_id`),
  KEY `idx_opcao` (`opcao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_visitas_documentos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `nome_original` VARCHAR(255) NOT NULL,
  `arquivo` VARCHAR(255) NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `bytes` INT UNSIGNED NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
