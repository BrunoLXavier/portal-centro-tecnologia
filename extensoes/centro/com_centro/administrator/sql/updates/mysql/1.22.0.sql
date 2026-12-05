-- Textos e e-mails configuráveis (PEN-008, RN-121): só os textos que a administração mudou.
CREATE TABLE IF NOT EXISTS `#__centro_formularios_textos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `formulario` VARCHAR(40) NOT NULL,
  `chave` VARCHAR(60) NOT NULL,
  `texto` TEXT NOT NULL,
  `alterado_em` DATETIME NOT NULL,
  `alterado_por` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_formulario_chave` (`formulario`, `chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
