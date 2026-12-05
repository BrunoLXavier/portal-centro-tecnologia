-- Chamados 99 a 108. RN-143: a administração marca os gestores em destaque, que vêm na frente em Contatos.
ALTER TABLE `#__centro_coordenadores`
  ADD COLUMN IF NOT EXISTS `destaque` TINYINT NOT NULL DEFAULT 0 AFTER `whatsapp`,
  -- RN-145: Coordenador ou Gerente, que vale para a conta com o mesmo e-mail. Todos nascem Coordenador; a
  -- administração marca os Gerentes logo depois de instalar.
  ADD COLUMN IF NOT EXISTS `cargo` VARCHAR(20) NOT NULL DEFAULT 'Coordenador' AFTER `email`;

-- RN-148: Item contábil e Classe de valor escolhidos nas listas; o texto de hoje fica para o "Outro" e a lista vazia.
ALTER TABLE `#__centro_visitas`
  ADD COLUMN IF NOT EXISTS `item_contabil_id` INT UNSIGNED NULL DEFAULT NULL AFTER `centro_custo_texto`,
  ADD COLUMN IF NOT EXISTS `classe_valor_id` INT UNSIGNED NULL DEFAULT NULL AFTER `item_contabil`;

-- RN-148: a sugestão também nasce do Pedido administrativo, sem visita.
ALTER TABLE `#__centro_sugestoes`
  MODIFY `visita_id` INT UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `administrativo_id` INT UNSIGNED NULL DEFAULT NULL AFTER `visita_id`;
