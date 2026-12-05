-- Chamados 99 a 108. RN-143: a administração marca os gestores em destaque, que vêm na frente em Contatos.
ALTER TABLE `#__centro_coordenadores`
  ADD COLUMN IF NOT EXISTS `destaque` TINYINT NOT NULL DEFAULT 0 AFTER `whatsapp`;
