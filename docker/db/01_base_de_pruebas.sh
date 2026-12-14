#!/bin/sh
# Base separada para los tests automaticos (nunca se prueba sobre los datos de desarrollo).
set -e
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -c "CREATE DATABASE wms_mcl_test;"
