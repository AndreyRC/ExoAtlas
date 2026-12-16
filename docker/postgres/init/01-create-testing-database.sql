-- ExoAtlas - create the database used by the automated test suite.
--
-- PostgreSQL runs scripts in /docker-entrypoint-initdb.d only when it
-- initializes an EMPTY data volume. For an existing volume, create the
-- database once by hand (see docs/docker.md, "Database Testing Strategy").
--
-- The database is owned by POSTGRES_USER, the user running this script.

CREATE DATABASE exoatlas_testing;
