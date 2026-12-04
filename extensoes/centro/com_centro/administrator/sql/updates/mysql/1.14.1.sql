-- Formulários, fase 1: "Sobre o quê?" no Enviar notícia e a atividade externa (RN-53), que fica guardada mesmo se
-- a sugestão for descartada, como registro da unidade.
ALTER TABLE `#__centro_noticias_enviadas`
  ADD COLUMN `sobre` VARCHAR(10) NOT NULL DEFAULT 'outro' AFTER `texto`,
  ADD COLUMN `visita_id` INT UNSIGNED NULL DEFAULT NULL AFTER `sobre`,
  ADD KEY `idx_visita` (`visita_id`);

CREATE TABLE IF NOT EXISTS `#__centro_atividades_externas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `noticia_id` INT UNSIGNED NOT NULL,
  `tipo` VARCHAR(10) NOT NULL,
  `data` DATE NOT NULL,
  `nome` VARCHAR(255) NOT NULL,
  `formato_id` INT UNSIGNED NULL DEFAULT NULL,
  `participacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `contatos` INT UNSIGNED NOT NULL DEFAULT 0,
  `empresas` TEXT NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_noticia` (`noticia_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
