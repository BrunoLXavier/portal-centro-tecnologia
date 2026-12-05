-- Melhoria dos formulários (RN-134, RN-135, RF-68): a coordenação de cada gestor e os centros de custo ligados a
-- unidades e gestores (uma linha por ligação; unidade ou gestor, nunca os dois).
ALTER TABLE `#__centro_coordenadores`
  ADD COLUMN IF NOT EXISTS `coordenacao` VARCHAR(150) NOT NULL DEFAULT '' AFTER `email`;

CREATE TABLE IF NOT EXISTS `#__centro_centros_custo_ligacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `opcao_id` INT UNSIGNED NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `coordenador_id` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unidade` (`unidade_id`),
  KEY `idx_coordenador` (`coordenador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- RN-134: o pedido administrativo guarda o nome da coordenação como estava no envio; plataforma_id fica para os
-- pedidos de antes.
ALTER TABLE `#__centro_administrativos`
  ADD COLUMN IF NOT EXISTS `coordenacao` VARCHAR(150) NOT NULL DEFAULT '' AFTER `plataforma_id`;
