-- For databases initialized before the baseline included TOTP columns only.
ALTER TABLE admins ADD COLUMN totp_secret VARCHAR(128), ADD COLUMN last_totp_step BIGINT DEFAULT -1;
