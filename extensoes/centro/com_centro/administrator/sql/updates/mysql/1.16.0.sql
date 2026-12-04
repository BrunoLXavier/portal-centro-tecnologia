-- Formulários, fase 3: marcas das listas do acesso (RN-88).
ALTER TABLE `#__centro_opcoes`
  ADD COLUMN IF NOT EXISTS `pede_biosseguranca` TINYINT NOT NULL DEFAULT 0 AFTER `pede_contabeis`,
  ADD COLUMN IF NOT EXISTS `ja_tem_acesso` TINYINT NOT NULL DEFAULT 0 AFTER `pede_biosseguranca`;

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
