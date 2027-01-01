--
-- com_ciccsdashboard: cadastro que alimenta o painel de indicadores.
-- Colunas de #__ciccsdashboard_acoes = colunas da aba "AÇÕES PADRONIZADAS" da planilha
-- (Ano e Mês são derivados de `data`; Situação e Origem guardam a procedência das linhas importadas).
--

CREATE TABLE IF NOT EXISTS `#__ciccsdashboard_acoes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `data` date NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `evento` varchar(255) NOT NULL,
  `carga_horaria` decimal(6,2) unsigned NOT NULL DEFAULT 0,
  `publico` int unsigned NOT NULL DEFAULT 0,
  `promotor` varchar(150) NOT NULL,
  `situacao` varchar(20) NOT NULL DEFAULT 'Original',
  `origem` varchar(100) DEFAULT NULL,
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  `checked_out` int unsigned DEFAULT NULL,
  `checked_out_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_origem` (`origem`),
  KEY `idx_state_data` (`state`, `data`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_promotor` (`promotor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__ciccsdashboard_acessos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `mes` char(7) NOT NULL,
  `acessos` int unsigned NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  `checked_out` int unsigned DEFAULT NULL,
  `checked_out_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_mes` (`mes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
