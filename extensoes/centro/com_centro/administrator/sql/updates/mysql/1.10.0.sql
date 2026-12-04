-- Chamado 56: celular e WhatsApp dos coordenadores.
ALTER TABLE `#__centro_coordenadores` ADD COLUMN `celular` VARCHAR(20) NOT NULL DEFAULT '' AFTER `ramal`;
ALTER TABLE `#__centro_coordenadores` ADD COLUMN `whatsapp` VARCHAR(20) NOT NULL DEFAULT '' AFTER `celular`;
-- Chamados 59 e 65: a unidade solicitante passa a ser uma unidade de "Quem está no prédio". As visitas antigas
-- guardam o nome da opção da lista que sai, e a lista "Unidades solicitantes" é apagada.
ALTER TABLE `#__centro_visitas` ADD COLUMN `unidade_nome` VARCHAR(150) NULL DEFAULT NULL AFTER `unidade_id`;
UPDATE `#__centro_visitas` v INNER JOIN `#__centro_opcoes` o ON o.id = v.unidade_id AND o.lista = 'UnidadesSolicitantes'
  SET v.unidade_nome = o.nome, v.unidade_id = NULL;
DELETE FROM `#__centro_sugestoes` WHERE `lista` = 'UnidadesSolicitantes';
DELETE FROM `#__centro_opcoes` WHERE `lista` = 'UnidadesSolicitantes';
ALTER TABLE `#__centro_noticias_enviadas` ADD COLUMN `unidade_id` INT UNSIGNED NULL DEFAULT NULL AFTER `cargo_id`;
