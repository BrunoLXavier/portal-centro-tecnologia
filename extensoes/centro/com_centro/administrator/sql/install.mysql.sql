-- Listas de opções (RF-01, RN-02 e RN-03) e sugestões de "Não está na lista" (RN-04).
CREATE TABLE IF NOT EXISTS `#__centro_opcoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lista` VARCHAR(40) NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `complemento` VARCHAR(150) NULL DEFAULT NULL,
  `area_m2` INT UNSIGNED NULL DEFAULT NULL,
  `lugares` INT UNSIGNED NULL DEFAULT NULL,
  `endereco` VARCHAR(255) NULL DEFAULT NULL,
  `pede_contabeis` TINYINT NOT NULL DEFAULT 0,
  `pede_biosseguranca` TINYINT NOT NULL DEFAULT 0,
  `ja_tem_acesso` TINYINT NOT NULL DEFAULT 0,
  `ordem` INT NOT NULL DEFAULT 0,
  `ativa` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_lista_ativa_ordem` (`lista`, `ativa`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_sugestoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lista` VARCHAR(40) NOT NULL,
  `texto` VARCHAR(150) NOT NULL,
  `visita_id` INT UNSIGNED NULL DEFAULT NULL,
  `administrativo_id` INT UNSIGNED NULL DEFAULT NULL,
  `formulario` VARCHAR(40) NULL DEFAULT NULL,
  `pedido_id` INT UNSIGNED NULL DEFAULT NULL,
  `recebida_em` DATETIME NOT NULL,
  `situacao` VARCHAR(20) NOT NULL DEFAULT 'pendente',
  `opcao_id` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Agenda de visitas e eventos (6.1, RN-25). Início e fim no relógio de parede do prédio, e podem cair em dias
-- diferentes (RN-13); criada_em, aberta_em, ciente_em e lembrete_dispensado_em em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_visitas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `natureza` VARCHAR(10) NOT NULL DEFAULT 'visita',
  `inicio_em` DATETIME NOT NULL,
  `fim_em` DATETIME NOT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'solicitada',
  `sala_id` INT UNSIGNED NULL DEFAULT NULL,
  `objetivo_id` INT UNSIGNED NULL DEFAULT NULL,
  `objetivo_texto` VARCHAR(150) NULL DEFAULT NULL,
  `tipo_solicitacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `motivo_id` INT UNSIGNED NULL DEFAULT NULL,
  `demandante` VARCHAR(150) NOT NULL DEFAULT '',
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL DEFAULT '',
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `observacoes` TEXT NULL DEFAULT NULL,
  `origem` VARCHAR(20) NOT NULL,
  `procedencia` VARCHAR(20) NULL DEFAULT NULL,
  `area_interesse_id` INT UNSIGNED NULL DEFAULT NULL,
  `projeto` VARCHAR(255) NULL DEFAULT NULL,
  `iniciativa` VARCHAR(10) NULL DEFAULT NULL,
  `pessoas` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `placas` TEXT NULL DEFAULT NULL,
  `alimentacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `dados_contabeis` TEXT NULL DEFAULT NULL,
  `centro_custo_id` INT UNSIGNED NULL DEFAULT NULL,
  `centro_custo_texto` VARCHAR(100) NULL DEFAULT NULL,
  `item_contabil_id` INT UNSIGNED NULL DEFAULT NULL,
  `item_contabil` VARCHAR(100) NULL DEFAULT NULL,
  `classe_valor_id` INT UNSIGNED NULL DEFAULT NULL,
  `classe_valor` VARCHAR(100) NULL DEFAULT NULL,
  `evento_nome` VARCHAR(255) NULL DEFAULT NULL,
  `evento_descricao` TEXT NULL DEFAULT NULL,
  `evento_cronograma` TEXT NULL DEFAULT NULL,
  `registrado_por` INT UNSIGNED NULL DEFAULT NULL,
  `criada_em` DATETIME NOT NULL,
  `aberta_em` DATETIME NULL DEFAULT NULL,
  `ciente_em` DATETIME NULL DEFAULT NULL,
  `lembrete_dispensado_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_inicio_sala` (`inicio_em`, `sala_id`),
  KEY `idx_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Escolhas múltiplas do pedido (RN-26, RN-27): laboratórios, públicos e necessidades do evento.
CREATE TABLE IF NOT EXISTS `#__centro_visitas_escolhas` (
  `visita_id` INT UNSIGNED NOT NULL,
  `lista` VARCHAR(40) NOT NULL,
  `opcao_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`visita_id`, `lista`, `opcao_id`),
  KEY `idx_opcao` (`opcao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Documentos do evento (RN-49), guardados fora da pasta pública; "arquivo" é o caminho relativo no disco.
CREATE TABLE IF NOT EXISTS `#__centro_visitas_documentos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `nome_original` VARCHAR(255) NOT NULL,
  `arquivo` VARCHAR(255) NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `bytes` INT UNSIGNED NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Limite de envios do pedido de visita sem login (RN-23). Só a chave embaralhada e o instante, em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_envios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chave` CHAR(64) NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chave_criado` (`chave`, `criado_em`),
  KEY `idx_criado` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Quem está no prédio (6.5, RN-42): unidades (institutos, centros e áreas) e os coordenadores de cada uma.
CREATE TABLE IF NOT EXISTS `#__centro_unidades` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `tipo` VARCHAR(20) NOT NULL,
  `competencias` VARCHAR(255) NOT NULL DEFAULT '',
  `ordem` INT NOT NULL DEFAULT 0,
  `publicada` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_publicada_ordem` (`publicada`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_coordenadores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unidade_id` INT UNSIGNED NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `ramal` VARCHAR(20) NOT NULL DEFAULT '',
  `celular` VARCHAR(20) NOT NULL DEFAULT '',
  `whatsapp` VARCHAR(20) NOT NULL DEFAULT '',
  `destaque` TINYINT NOT NULL DEFAULT 0,
  `cargo` VARCHAR(20) NOT NULL DEFAULT 'Coordenador',
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_unidade` (`unidade_id`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Coordenações (RN-140, RF-70): cada uma de uma unidade, com gestores (um ou mais) e centros de custo.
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

-- Centros de custo ligados a unidades e coordenações (RN-135): unidade ou coordenação, nunca as duas.
CREATE TABLE IF NOT EXISTS `#__centro_centros_custo_ligacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `opcao_id` INT UNSIGNED NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `coordenacao_id` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unidade` (`unidade_id`),
  KEY `idx_coordenacao` (`coordenacao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Notícias enviadas pelo site (RN-30, RN-37 a RN-39): ficam aqui até a administração transformar ou descartar.
CREATE TABLE IF NOT EXISTS `#__centro_noticias_enviadas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(200) NOT NULL,
  `texto` MEDIUMTEXT NOT NULL,
  `sobre` VARCHAR(10) NOT NULL DEFAULT 'outro',
  `visita_id` INT UNSIGNED NULL DEFAULT NULL,
  `categoria_id` INT UNSIGNED NOT NULL,
  `edicao_id` INT UNSIGNED NULL DEFAULT NULL,
  `secao_id` INT UNSIGNED NULL DEFAULT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT '',
  `foto_descricao` VARCHAR(255) NOT NULL DEFAULT '',
  `autorizacao` VARCHAR(20) NOT NULL DEFAULT '',
  `mais_fotos` TEXT NULL DEFAULT NULL,
  `botao_texto` VARCHAR(60) NOT NULL DEFAULT '',
  `botao_endereco` VARCHAR(255) NOT NULL DEFAULT '',
  `nome` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'recebida',
  `artigo_id` INT UNSIGNED NULL DEFAULT NULL,
  `motivo_id` INT UNSIGNED NULL DEFAULT NULL,
  `criada_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado_criada` (`estado`, `criada_em`),
  KEY `idx_conta` (`conta_id`),
  KEY `idx_visita` (`visita_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Atividade fora do prédio (RN-53): fica mesmo se a sugestão de notícia for descartada.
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

-- Várias organizações por visita (RN-05, chamado 58): opção da lista ou nome digitado, que vira sugestão (RN-04).
CREATE TABLE IF NOT EXISTS `#__centro_visitas_organizacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `organizacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `texto` VARCHAR(150) NULL DEFAULT NULL,
  `procedencia` VARCHAR(20) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_organizacao` (`organizacao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Formulários, fase 2: pedidos de manutenção (RN-57 a RN-63). O Solicitante segue RN-55; instantes em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_manutencoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `tipo` VARCHAR(15) NOT NULL,
  `descricao` TEXT NOT NULL,
  `equipamento` VARCHAR(255) NULL DEFAULT NULL,
  `prioridade` VARCHAR(10) NOT NULL,
  `justificativa` TEXT NULL DEFAULT NULL,
  `estado` VARCHAR(15) NOT NULL DEFAULT 'recebido',
  `motivo` TEXT NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `aberto_em` DATETIME NULL DEFAULT NULL,
  `estado_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado_prioridade` (`estado`, `prioridade`, `criado_em`),
  KEY `idx_conta` (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Formulários, fase 3: pedidos de acesso ao Parque (RN-85 a RN-93). CPF cifrado (ADR 0007); instantes em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_acessos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `para_mim` TINYINT NOT NULL DEFAULT 1,
  `recebe_nome` VARCHAR(150) NOT NULL,
  `recebe_telefone` VARCHAR(30) NOT NULL,
  `cpf_cifrado` TEXT NULL DEFAULT NULL,
  `cpf_resumo` CHAR(64) NULL DEFAULT NULL,
  `cpf_finais` CHAR(2) NULL DEFAULT NULL,
  `cracha` VARCHAR(30) NOT NULL,
  `contratacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `area_restrita_id` INT UNSIGNED NULL DEFAULT NULL,
  `treinamento_em` DATE NULL DEFAULT NULL,
  `estado` VARCHAR(15) NOT NULL DEFAULT 'recebido',
  `motivo` TEXT NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `aberto_em` DATETIME NULL DEFAULT NULL,
  `estado_em` DATETIME NULL DEFAULT NULL,
  `dados_apagados_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado` (`estado`, `criado_em`),
  KEY `idx_conta` (`conta_id`),
  KEY `idx_cpf_resumo` (`cpf_resumo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Opções de Hub+ e de áreas comuns marcadas em cada pedido de acesso (RN-87).
CREATE TABLE IF NOT EXISTS `#__centro_acessos_escolhas` (
  `acesso_id` INT UNSIGNED NOT NULL,
  `opcao_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`acesso_id`, `opcao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Arquivos do de acordo (RN-89), fora da pasta pública, como os documentos do evento (RN-49).
CREATE TABLE IF NOT EXISTS `#__centro_acessos_arquivos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `acesso_id` INT UNSIGNED NOT NULL,
  `nome_original` VARCHAR(255) NOT NULL,
  `arquivo` VARCHAR(255) NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `bytes` INT UNSIGNED NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_acesso` (`acesso_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Formulários, fase 4: visitantes dos pedidos de visita e de evento, e os avulsos da recepção (RN-98 a RN-103).
-- O CPF segue o ADR 0007; o avulso não tem pedido e guarda o próprio dia, horário e ponto focal.
CREATE TABLE IF NOT EXISTS `#__centro_visitantes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NULL DEFAULT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NULL DEFAULT NULL,
  `empresa` VARCHAR(150) NULL DEFAULT NULL,
  `cargo` VARCHAR(150) NULL DEFAULT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `cpf_cifrado` TEXT NULL DEFAULT NULL,
  `cpf_finais` CHAR(2) NULL DEFAULT NULL,
  `primeira_vez` TINYINT NULL DEFAULT NULL,
  `avulso_em` DATETIME NULL DEFAULT NULL,
  `avulso_ponto_focal` VARCHAR(150) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  `criado_em` DATETIME NOT NULL,
  `dados_apagados_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_avulso` (`avulso_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Formulários, fase 4: o código de correção dos visitantes de quem pediu sem login (RN-100), só o resumo.
ALTER TABLE `#__centro_visitas`
  ADD COLUMN IF NOT EXISTS `codigo_resumo` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `codigo_tentativas` INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `codigo_bloqueado_ate` DATETIME NULL DEFAULT NULL;

-- Formulários, fase 5: pedidos administrativos (RN-105 a RN-112). As respostas de cada tipo ficam em JSON, com os
-- campos sensíveis cifrados um a um (ADR 0007); anexos fora da pasta pública; instantes em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_administrativos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_nome` VARCHAR(150) NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefone` VARCHAR(30) NULL DEFAULT NULL,
  `plataforma_id` INT UNSIGNED NULL DEFAULT NULL,
  `coordenacao` VARCHAR(150) NOT NULL DEFAULT '',
  `coordenacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `tipo` VARCHAR(20) NOT NULL,
  `respostas` MEDIUMTEXT NOT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'recebido',
  `texto_financeiro` TEXT NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `aberto_em` DATETIME NULL DEFAULT NULL,
  `estado_em` DATETIME NULL DEFAULT NULL,
  `dados_apagados_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado` (`estado`, `criado_em`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_conta` (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Anexos por campo do caminho (RN-109); "rodada" 0 é o envio, e cada "Enviar o que falta" soma um (RN-110).
CREATE TABLE IF NOT EXISTS `#__centro_administrativos_anexos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `administrativo_id` INT UNSIGNED NOT NULL,
  `campo` VARCHAR(40) NOT NULL,
  `rodada` INT UNSIGNED NOT NULL DEFAULT 0,
  `nome_original` VARCHAR(255) NOT NULL,
  `arquivo` VARCHAR(255) NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `bytes` INT UNSIGNED NOT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_administrativo` (`administrativo_id`, `campo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Comentários de "Enviar o que falta" (RN-110), na ordem em que chegaram.
CREATE TABLE IF NOT EXISTS `#__centro_administrativos_correcoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `administrativo_id` INT UNSIGNED NOT NULL,
  `rodada` INT UNSIGNED NOT NULL,
  `comentario` TEXT NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_administrativo` (`administrativo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- O texto breve de cada tipo do pedido administrativo, que a administração muda no painel (RN-106).
CREATE TABLE IF NOT EXISTS `#__centro_administrativos_tipos` (
  `tipo` VARCHAR(20) NOT NULL,
  `texto` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Formulários, fase 5c: os "Dados para viagem" de cada conta (RN-113), cifrados juntos (ADR 0007).
CREATE TABLE IF NOT EXISTS `#__centro_dados_viagem` (
  `conta_id` INT UNSIGNED NOT NULL,
  `dados_cifrados` TEXT NOT NULL,
  `atualizado_em` DATETIME NOT NULL,
  PRIMARY KEY (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Configuração dos formulários pelo painel (ADR 0008): só o que a administração mudou em cada campo ou bloco.
CREATE TABLE IF NOT EXISTS `#__centro_formularios_ajustes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `formulario` VARCHAR(40) NOT NULL,
  `bloco` VARCHAR(60) NOT NULL,
  `campo` VARCHAR(60) NULL DEFAULT NULL,
  `rotulo` VARCHAR(255) NULL DEFAULT NULL,
  `ajuda` VARCHAR(1000) NULL DEFAULT NULL,
  `aparece` TINYINT NULL DEFAULT NULL,
  `obrigatorio` TINYINT NULL DEFAULT NULL,
  `limites` JSON NULL DEFAULT NULL,
  `ordem` INT NULL DEFAULT NULL,
  `alterado_em` DATETIME NOT NULL,
  `alterado_por` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_formulario_bloco_campo` (`formulario`, `bloco`, `campo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Textos e e-mails configuráveis (PEN-008, RN-121): só os textos que a administração mudou.
CREATE TABLE IF NOT EXISTS `#__centro_formularios_textos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `formulario` VARCHAR(40) NOT NULL,
  `chave` VARCHAR(60) NOT NULL,
  `texto` TEXT NOT NULL,
  `alterado_em` DATETIME NOT NULL,
  `alterado_por` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_formulario_chave` (`formulario`, `chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Modelos de documentos (RN-152 a RN-160, ADR 0011): um modelo Word por campo de arquivo ("bloco.campo"), seus
-- marcadores e os PDFs gerados no site. O Word e os PDFs ficam em /var/www/centro-documentos, fora da pasta pública.
CREATE TABLE IF NOT EXISTS `#__centro_modelos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `formulario` VARCHAR(40) NOT NULL,
  `campo` VARCHAR(100) NOT NULL,
  `arquivo` VARCHAR(255) NOT NULL DEFAULT '',
  `pede_assinatura` TINYINT NOT NULL DEFAULT 0,
  `publicado` TINYINT NOT NULL DEFAULT 0,
  `atualizado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_formulario_campo` (`formulario`, `campo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_modelos_marcadores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `modelo_id` INT UNSIGNED NOT NULL,
  `chave` VARCHAR(40) NOT NULL,
  `nome` VARCHAR(150) NOT NULL DEFAULT '',
  `ajuda` VARCHAR(500) NOT NULL DEFAULT '',
  `tipo` VARCHAR(20) NOT NULL DEFAULT 'texto',
  `obrigatorio` TINYINT NOT NULL DEFAULT 0,
  `sensivel` TINYINT NOT NULL DEFAULT 0,
  `origem` VARCHAR(100) NULL DEFAULT NULL,
  `ordem` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_modelo_chave` (`modelo_id`, `chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- RN-156, RN-157: o PDF nasce preso à sessão (pedido_id nulo, sessao com o resumo do id da sessão) e passa ao pedido no
-- envio; os valores (sensíveis em cifrados, ADR 0007) se apagam quando o pedido chega ao fim. A versão conta as
-- correções do mesmo documento (RN-158).
CREATE TABLE IF NOT EXISTS `#__centro_documentos_gerados` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `modelo_id` INT UNSIGNED NOT NULL,
  `formulario` VARCHAR(40) NOT NULL,
  `campo` VARCHAR(100) NOT NULL,
  `pedido_id` INT UNSIGNED NULL DEFAULT NULL,
  `versao` INT UNSIGNED NOT NULL DEFAULT 1,
  `sessao` CHAR(64) NOT NULL,
  `dono_id` INT UNSIGNED NULL DEFAULT NULL,
  `valores` MEDIUMTEXT NULL DEFAULT NULL,
  `cifrados` MEDIUMTEXT NULL DEFAULT NULL,
  `arquivo` VARCHAR(255) NOT NULL,
  `bytes` INT UNSIGNED NOT NULL DEFAULT 0,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pedido` (`formulario`, `pedido_id`),
  KEY `idx_sessao` (`sessao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Entrar com a conta da Firjan (RN-175, RF-77, ADR 0014): a conta do site ligada à pessoa no Entra (`oid`).
CREATE TABLE IF NOT EXISTS `#__centro_contas_microsoft` (
  `user_id` INT NOT NULL,
  `oid` VARCHAR(64) NOT NULL,
  `ligada_em` DATETIME NOT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `idx_oid` (`oid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Achados 123 a 130 (RN-179, RF-78): o texto do "Outro" de cada lista, com o pedido; um item por linha.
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

-- RN-199 e RN-200 (achado 131): os dias de cada visita, cada um com início e fim.
CREATE TABLE IF NOT EXISTS `#__centro_visitas_dias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `ordem` INT NOT NULL DEFAULT 1,
  `inicio_em` DATETIME NOT NULL,
  `fim_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_periodo` (`inicio_em`, `fim_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
