-- Formulários, fase 5c: os "Dados para viagem" de cada conta (RN-113), cifrados juntos (ADR 0007).
CREATE TABLE IF NOT EXISTS `#__centro_dados_viagem` (
  `conta_id` INT UNSIGNED NOT NULL,
  `dados_cifrados` TEXT NOT NULL,
  `atualizado_em` DATETIME NOT NULL,
  PRIMARY KEY (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
