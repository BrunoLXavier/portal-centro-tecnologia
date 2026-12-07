-- Entrar com a conta da Firjan (RN-175, RF-77, ADR 0014): a conta do site ligada à pessoa no Entra (`oid`).
CREATE TABLE IF NOT EXISTS `#__centro_contas_microsoft` (
  `user_id` INT NOT NULL,
  `oid` VARCHAR(64) NOT NULL,
  `ligada_em` DATETIME NOT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `idx_oid` (`oid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
