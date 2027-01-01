-- 2.2.0: o tipo "ZERO" da planilha passa a se chamar "Outros" e a contar nos totais do painel.
UPDATE `#__ciccsdashboard_acoes` SET `tipo` = 'OUTROS' WHERE `tipo` = 'ZERO';
