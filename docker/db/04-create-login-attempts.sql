BEGIN;

CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    remote_address INET NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS login_attempts_address_time_idx
    ON login_attempts (remote_address, attempted_at);

CREATE INDEX IF NOT EXISTS login_attempts_time_idx
    ON login_attempts (attempted_at);

COMMIT;
