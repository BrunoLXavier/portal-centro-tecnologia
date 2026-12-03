-- Limite de envios do pedido de visita sem login (RN-23). Só a chave embaralhada e o instante, em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_envios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chave` CHAR(64) NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chave_criado` (`chave`, `criado_em`),
  KEY `idx_criado` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
