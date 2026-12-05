-- Formulários, fase 4: visitantes dos pedidos de visita e de evento, e os avulsos da recepção (RN-98 a RN-103).
-- O CPF segue o ADR 0007; o avulso não tem pedido e guarda o próprio dia, horário e ponto focal.
CREATE TABLE IF NOT EXISTS `#__centro_visitantes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NULL DEFAULT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NULL DEFAULT NULL,
  `empresa` VARCHAR(150) NULL DEFAULT NULL,
  `cargo` VARCHAR(150) NULL DEFAULT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `cpf_cifrado` TEXT NULL DEFAULT NULL,
  `cpf_finais` CHAR(2) NULL DEFAULT NULL,
  `primeira_vez` TINYINT NULL DEFAULT NULL,
  `avulso_em` DATETIME NULL DEFAULT NULL,
  `avulso_ponto_focal` VARCHAR(150) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  `criado_em` DATETIME NOT NULL,
  `dados_apagados_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_avulso` (`avulso_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Formulários, fase 4: o código de correção dos visitantes de quem pediu sem login (RN-100), só o resumo.
ALTER TABLE `#__centro_visitas`
  ADD COLUMN IF NOT EXISTS `codigo_resumo` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `codigo_tentativas` INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `codigo_bloqueado_ate` DATETIME NULL DEFAULT NULL;
