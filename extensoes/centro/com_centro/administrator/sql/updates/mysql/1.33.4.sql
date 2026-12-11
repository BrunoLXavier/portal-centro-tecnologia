-- RN-199 e RN-200 (achado 131): os dias de cada visita, cada um com início e fim. Cada visita de antes vira
-- um dia com o seu início e o seu fim; nenhuma visita dos dois sites atravessava a meia-noite em 11/12/2026.
CREATE TABLE IF NOT EXISTS `#__centro_visitas_dias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `ordem` INT NOT NULL DEFAULT 1,
  `inicio_em` DATETIME NOT NULL,
  `fim_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_periodo` (`inicio_em`, `fim_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
INSERT INTO `#__centro_visitas_dias` (`visita_id`, `ordem`, `inicio_em`, `fim_em`)
  SELECT v.id, 1, v.inicio_em, v.fim_em FROM `#__centro_visitas` v
  WHERE NOT EXISTS (SELECT 1 FROM `#__centro_visitas_dias` d WHERE d.visita_id = v.id);
