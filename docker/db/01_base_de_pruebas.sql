-- Base separada para los tests automaticos (nunca se prueba sobre los datos de desarrollo)
-- y permisos del usuario de la aplicacion sobre ella.
CREATE DATABASE IF NOT EXISTS wms_mcl_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON wms_mcl_test.* TO 'wms_mcl'@'%';
FLUSH PRIVILEGES;
