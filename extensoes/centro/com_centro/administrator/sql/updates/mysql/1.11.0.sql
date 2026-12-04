-- Várias organizações por visita (RN-05, chamado 58): opção da lista ou nome digitado, que vira sugestão (RN-04).
CREATE TABLE IF NOT EXISTS `#__centro_visitas_organizacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `organizacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `texto` VARCHAR(150) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_organizacao` (`organizacao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
INSERT INTO `#__centro_visitas_organizacoes` (`visita_id`, `organizacao_id`, `texto`, `ordem`)
  SELECT `id`, IF(`organizacao_id` > 0, `organizacao_id`, NULL), IF(`organizacao_id` > 0, NULL, `organizacao_texto`), 1
  FROM `#__centro_visitas`
  WHERE `organizacao_id` > 0 OR (`organizacao_texto` IS NOT NULL AND `organizacao_texto` <> '');
ALTER TABLE `#__centro_visitas` DROP COLUMN `organizacao_id`, DROP COLUMN `organizacao_texto`;
