-- Research experiment databases on the same PostgreSQL server (see docs/research/):
--   tutorsark_rls     shared-schema model (Row-Level Security) used by the k6 experiments E3–E5
--   tutorsark_schema  schema-per-tenant comparator (E5)
-- Mounted into /docker-entrypoint-initdb.d, so it only runs when the pgsql volume is first created.
SELECT 'CREATE DATABASE tutorsark_rls'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'tutorsark_rls')\gexec

SELECT 'CREATE DATABASE tutorsark_schema'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'tutorsark_schema')\gexec
