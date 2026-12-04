-- Conecta News (RN-44, chamado 68): seção, mais fotos com descrição e botão na notícia enviada.
ALTER TABLE `#__centro_noticias_enviadas`
  ADD COLUMN `secao_id` INT UNSIGNED NULL DEFAULT NULL AFTER `edicao_id`,
  ADD COLUMN `mais_fotos` TEXT NULL DEFAULT NULL AFTER `autorizacao`,
  ADD COLUMN `botao_texto` VARCHAR(60) NOT NULL DEFAULT '' AFTER `mais_fotos`,
  ADD COLUMN `botao_endereco` VARCHAR(255) NOT NULL DEFAULT '' AFTER `botao_texto`;
