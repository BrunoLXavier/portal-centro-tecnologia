-- Área, lugares e endereço de cada sala (RN-47, achados 78 e 79); só a lista Salas usa.
ALTER TABLE `#__centro_opcoes`
  ADD COLUMN `area_m2` INT UNSIGNED NULL DEFAULT NULL AFTER `complemento`,
  ADD COLUMN `lugares` INT UNSIGNED NULL DEFAULT NULL AFTER `area_m2`,
  ADD COLUMN `endereco` VARCHAR(255) NULL DEFAULT NULL AFTER `lugares`;
