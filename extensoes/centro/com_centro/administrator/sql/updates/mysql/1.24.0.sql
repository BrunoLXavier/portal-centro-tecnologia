-- Chamados 99 a 108. RN-143: a administração marca os gestores em destaque, que vêm na frente em Contatos.
ALTER TABLE `#__centro_coordenadores`
  ADD COLUMN IF NOT EXISTS `destaque` TINYINT NOT NULL DEFAULT 0 AFTER `whatsapp`,
  -- RN-145: Coordenador ou Gerente, que vale para a conta com o mesmo e-mail. Todos nascem Coordenador; a
  -- administração marca os Gerentes logo depois de instalar.
  ADD COLUMN IF NOT EXISTS `cargo` VARCHAR(20) NOT NULL DEFAULT 'Coordenador' AFTER `email`;
