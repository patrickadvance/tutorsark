-- E5 comparator (schema-per-tenant): its own database on the same PostgreSQL server.
-- Mounted into /docker-entrypoint-initdb.d, so it only runs when the pgsql volume is first created.
SELECT 'CREATE DATABASE tutorsark_schema'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'tutorsark_schema')\gexec
