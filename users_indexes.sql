users_indexes.sql
-- Kullanıcı aramalarını ve filtrelemeyi hızlandırmak için:
CREATE INDEX IF NOT EXISTS idx_users_username ON users(username);
CREATE INDEX IF NOT EXISTS idx_users_email   ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_role    ON users(role);
