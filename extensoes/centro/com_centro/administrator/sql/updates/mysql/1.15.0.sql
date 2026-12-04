-- Formulários, fase 2: o bloco "Solicitante" (RN-55) dá ao Enviar notícia o telefone e a unidade "Outra" (RN-56).
ALTER TABLE `#__centro_noticias_enviadas`
  ADD COLUMN IF NOT EXISTS `telefone` VARCHAR(30) NULL DEFAULT NULL AFTER `email`,
  ADD COLUMN IF NOT EXISTS `unidade_nome` VARCHAR(150) NULL DEFAULT NULL AFTER `unidade_id`;
