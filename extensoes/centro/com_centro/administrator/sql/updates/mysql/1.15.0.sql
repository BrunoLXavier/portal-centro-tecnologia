-- Formulários, fase 2: o bloco "Solicitante" (RN-55) dá ao Enviar notícia o telefone e a unidade "Outra" (RN-56).
ALTER TABLE `#__centro_noticias_enviadas`
  ADD COLUMN IF NOT EXISTS `telefone` VARCHAR(30) NULL DEFAULT NULL AFTER `email`,
  ADD COLUMN IF NOT EXISTS `unidade_nome` VARCHAR(150) NULL DEFAULT NULL AFTER `unidade_id`;

-- Formulários, fase 2: pedidos de manutenção (RN-57 a RN-63). O Solicitante segue RN-55; instantes em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_manutencoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `tipo` VARCHAR(15) NOT NULL,
  `descricao` TEXT NOT NULL,
  `equipamento` VARCHAR(255) NULL DEFAULT NULL,
  `prioridade` VARCHAR(10) NOT NULL,
  `justificativa` TEXT NULL DEFAULT NULL,
  `estado` VARCHAR(15) NOT NULL DEFAULT 'recebido',
  `motivo` TEXT NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `aberto_em` DATETIME NULL DEFAULT NULL,
  `estado_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado_prioridade` (`estado`, `prioridade`, `criado_em`),
  KEY `idx_conta` (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
