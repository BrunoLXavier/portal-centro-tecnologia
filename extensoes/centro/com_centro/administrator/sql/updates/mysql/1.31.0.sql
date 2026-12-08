-- Achados 123 a 130 (RN-179, RF-78): o texto do "Outro" de cada lista fica com o pedido, um item por linha, e cada item
-- vira sugestão pendente com a origem (formulário e número do pedido).
CREATE TABLE IF NOT EXISTS `#__centro_respostas_outro` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `formulario` VARCHAR(40) NOT NULL,
  `pedido_id` INT UNSIGNED NOT NULL,
  `campo` VARCHAR(100) NOT NULL,
  `lista` VARCHAR(40) NOT NULL,
  `texto` VARCHAR(150) NOT NULL,
  `ordem` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pedido` (`formulario`, `pedido_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `#__centro_sugestoes`
  ADD COLUMN IF NOT EXISTS `formulario` VARCHAR(40) NULL DEFAULT NULL AFTER `administrativo_id`,
  ADD COLUMN IF NOT EXISTS `pedido_id` INT UNSIGNED NULL DEFAULT NULL AFTER `formulario`;

-- As sugestões de antes ganham a origem: visita ou evento pela natureza, e o pedido administrativo.
UPDATE `#__centro_sugestoes` s
  INNER JOIN `#__centro_visitas` v ON v.id = s.visita_id
  SET s.formulario = v.natureza, s.pedido_id = s.visita_id
  WHERE s.formulario IS NULL;
UPDATE `#__centro_sugestoes`
  SET formulario = 'administrativo', pedido_id = administrativo_id
  WHERE formulario IS NULL AND administrativo_id IS NOT NULL;

-- RN-179: o site põe o "Outro" no fim da lista; a opção cadastrada com esse nome sai dos formulários (RN-03), e os
-- pedidos que a usaram continuam com ela. As listas só do painel (motivos, seções, plataformas) ficam como estão.
UPDATE `#__centro_opcoes`
  SET ativa = 0
  WHERE ativa = 1
    AND LOWER(TRIM(nome)) IN ('outro', 'outra', 'outros', 'outras')
    AND lista NOT IN ('MotivosRecusaCancelamento', 'MotivosNaoPublicacao', 'SecoesConecta', 'Plataformas');

-- RN-183: os campos movidos de bloco levam o que a administração já mudou neles (nome, ajuda, aparece, obrigatório,
-- limites); a ordem dentro do bloco volta ao padrão do catálogo, porque o bloco de destino é outro.
UPDATE `#__centro_formularios_ajustes`
  SET bloco = 'organizacoes', ordem = NULL
  WHERE formulario = 'visita' AND bloco = 'a_visita' AND campo IN ('organizacoes', 'organizacoes_texto', 'procedencia');
UPDATE `#__centro_formularios_ajustes`
  SET bloco = 'espaco', ordem = NULL
  WHERE formulario = 'visita' AND bloco = 'a_visita' AND campo = 'laboratorios';
UPDATE `#__centro_formularios_ajustes`
  SET bloco = 'espaco', ordem = NULL
  WHERE formulario IN ('visita', 'evento') AND bloco = 'apoio' AND campo = 'sala_id';
UPDATE `#__centro_formularios_ajustes`
  SET bloco = 'previstos', ordem = NULL
  WHERE formulario IN ('visita', 'evento') AND bloco = 'apoio' AND campo = 'pessoas';

-- RN-184: o que a administração mudou em "Começa" e "Termina" passa para as horas novas do bloco Quando.
UPDATE `#__centro_formularios_ajustes`
  SET campo = 'hora_inicio'
  WHERE formulario IN ('visita', 'evento') AND bloco = 'quando' AND campo = 'inicio_em';
UPDATE `#__centro_formularios_ajustes`
  SET campo = 'hora_fim'
  WHERE formulario IN ('visita', 'evento') AND bloco = 'quando' AND campo = 'fim_em';
