-- Para bancos criados antes do reset de senha sem refazer o sorteio. Rodar uma única vez.
ALTER TABLE draw_results ADD COLUMN recovery VARBINARY(128) NULL;
