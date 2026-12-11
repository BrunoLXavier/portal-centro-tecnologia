-- RN-201 (achado 132): cada organização da visita é nacional ou internacional. As de antes herdam a da visita.
ALTER TABLE `#__centro_visitas_organizacoes` ADD COLUMN IF NOT EXISTS `procedencia` VARCHAR(20) NULL DEFAULT NULL AFTER `texto`;
UPDATE `#__centro_visitas_organizacoes` vo
  INNER JOIN `#__centro_visitas` v ON v.id = vo.visita_id
  SET vo.procedencia = v.procedencia
  WHERE vo.procedencia IS NULL AND v.procedencia IS NOT NULL;
