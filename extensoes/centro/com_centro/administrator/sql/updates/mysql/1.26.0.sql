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
