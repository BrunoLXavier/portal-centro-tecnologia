-- Tela de coordenações (RN-140, RF-70): cada coordenação é de uma unidade, com gestores e centros de custo. O gestor
-- perde o texto Coordenação e os centros de custo da 1.23.0 (vazios no protótipo); as ligações passam à coordenação.
CREATE TABLE IF NOT EXISTS `#__centro_coordenacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_unidade_ordem` (`unidade_id`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_coordenacoes_gestores` (
  `coordenacao_id` INT UNSIGNED NOT NULL,
  `coordenador_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`coordenacao_id`, `coordenador_id`),
  KEY `idx_coordenador` (`coordenador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Ligações a gestores não têm para onde ir: sem a coluna, ficariam sem dono.
DELETE FROM `#__centro_centros_custo_ligacoes` WHERE `coordenador_id` IS NOT NULL;

ALTER TABLE `#__centro_centros_custo_ligacoes`
  DROP INDEX IF EXISTS `idx_coordenador`,
  DROP COLUMN IF EXISTS `coordenador_id`,
  ADD COLUMN IF NOT EXISTS `coordenacao_id` INT UNSIGNED NULL DEFAULT NULL AFTER `unidade_id`,
  ADD KEY IF NOT EXISTS `idx_coordenacao` (`coordenacao_id`);

ALTER TABLE `#__centro_coordenadores` DROP COLUMN IF EXISTS `coordenacao`;

-- RN-134: o pedido guarda a referência da coordenação, além do nome como estava no envio.
ALTER TABLE `#__centro_administrativos`
  ADD COLUMN IF NOT EXISTS `coordenacao_id` INT UNSIGNED NULL DEFAULT NULL AFTER `coordenacao`;

-- Ponto de partida (lista do Bruno, 05/12/2026): as 11 coordenações, com a unidade achada por parte do nome; sem a
-- unidade, ficam sem unidade, em destaque no painel. Só com o cadastro vazio.
INSERT INTO `#__centro_coordenacoes` (`nome`, `unidade_id`, `ordem`)
SELECT n.nome, (SELECT u.id FROM `#__centro_unidades` AS u WHERE u.nome LIKE n.unidade ORDER BY u.ordem, u.id LIMIT 1),
  n.ordem
FROM (
  SELECT 'QV - Química Verde' AS nome, '%Química Verde%' AS unidade, 1 AS ordem
  UNION ALL SELECT 'CBT - Coord. de Biotecnologia', '%Química Verde%', 2
  UNION ALL SELECT 'SUS - Sustentabilidade', '%Química Verde%', 3
  UNION ALL SELECT 'CPQ - Plataforma de Processos Químicos', '%Química Verde%', 4
  UNION ALL SELECT 'CIF - Coord. Inovação em Fibras', '%Fibras%', 1
  UNION ALL SELECT 'IM - Inspeção e Integridade', '%Fibras%', 2
  UNION ALL SELECT 'SVP - Sistema Virtual de Produção', '%Sistemas Virtuais%', 1
  UNION ALL SELECT 'SO - Saúde Ocupacional', '%Saúde Ocupacional%', 1
  UNION ALL SELECT 'PMO - Escritório de Projetos', '%Escritório de Projetos%', 1
  UNION ALL SELECT 'CIN - Plataforma de Inteligência de Negócios', '%Alianças%', 1
  UNION ALL SELECT 'GPD - Gestão', '%Gerência de P%', 1
) AS n
WHERE NOT EXISTS (SELECT 1 FROM `#__centro_coordenacoes`);
