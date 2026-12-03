-- Listas de opções (RF-01, RN-02 e RN-03) e sugestões de "Não está na lista" (RN-04).
CREATE TABLE IF NOT EXISTS `#__centro_opcoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lista` VARCHAR(40) NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `complemento` VARCHAR(150) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  `ativa` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_lista_ativa_ordem` (`lista`, `ativa`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_sugestoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lista` VARCHAR(40) NOT NULL,
  `texto` VARCHAR(150) NOT NULL,
  `visita_id` INT UNSIGNED NOT NULL,
  `recebida_em` DATETIME NOT NULL,
  `situacao` VARCHAR(20) NOT NULL DEFAULT 'pendente',
  `opcao_id` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
