-- Listas de opções (RF-01, RN-02 e RN-03) e sugestões de "Não está na lista" (RN-04).
CREATE TABLE IF NOT EXISTS `#__centro_opcoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lista` VARCHAR(40) NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `complemento` VARCHAR(150) NULL DEFAULT NULL,
  `area_m2` INT UNSIGNED NULL DEFAULT NULL,
  `lugares` INT UNSIGNED NULL DEFAULT NULL,
  `endereco` VARCHAR(255) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  `ativa` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_lista_ativa_ordem` (`lista`, `ativa`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__centro_sugestoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lista` VARCHAR(40) NOT NULL,
  `texto` VARCHAR(150) NOT NULL,
  `visita_id` INT UNSIGNED NOT NULL,
  `recebida_em` DATETIME NOT NULL,
  `situacao` VARCHAR(20) NOT NULL DEFAULT 'pendente',
  `opcao_id` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Agenda de visitas (6.1). Data e horários no horário local do prédio; criada_em e aberta_em em UTC.
CREATE TABLE IF NOT EXISTS `#__centro_visitas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `data` DATE NOT NULL,
  `inicio` TIME NOT NULL,
  `fim` TIME NOT NULL,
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
  `observacoes` TEXT NULL DEFAULT NULL,
  `origem` VARCHAR(20) NOT NULL,
  `registrado_por` INT UNSIGNED NULL DEFAULT NULL,
  `criada_em` DATETIME NOT NULL,
  `aberta_em` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_data_sala` (`data`, `sala_id`),
  KEY `idx_estado` (`estado`)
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
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_unidade` (`unidade_id`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Notícias enviadas pelo site (RN-30, RN-37 a RN-39): ficam aqui até a administração transformar ou descartar.
CREATE TABLE IF NOT EXISTS `#__centro_noticias_enviadas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(200) NOT NULL,
  `texto` MEDIUMTEXT NOT NULL,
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
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `unidade_id` INT UNSIGNED NULL DEFAULT NULL,
  `conta_id` INT UNSIGNED NULL DEFAULT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'recebida',
  `artigo_id` INT UNSIGNED NULL DEFAULT NULL,
  `motivo_id` INT UNSIGNED NULL DEFAULT NULL,
  `criada_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_estado_criada` (`estado`, `criada_em`),
  KEY `idx_conta` (`conta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Várias organizações por visita (RN-05, chamado 58): opção da lista ou nome digitado, que vira sugestão (RN-04).
CREATE TABLE IF NOT EXISTS `#__centro_visitas_organizacoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visita_id` INT UNSIGNED NOT NULL,
  `organizacao_id` INT UNSIGNED NULL DEFAULT NULL,
  `texto` VARCHAR(150) NULL DEFAULT NULL,
  `ordem` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_visita` (`visita_id`, `ordem`),
  KEY `idx_organizacao` (`organizacao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
