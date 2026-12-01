ALTER TABLE code_batches ADD COLUMN lot_number VARCHAR(64) NULL;

ALTER TABLE rewards
    ADD COLUMN unit_cost_paise INT UNSIGNED NULL,
    ADD COLUMN reorder_level SMALLINT UNSIGNED NOT NULL DEFAULT 3;

ALTER TABLE redemptions
    ADD COLUMN unit_cost_paise INT UNSIGNED NULL,
    ADD COLUMN pickup_ref CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    ADD COLUMN ready_at DATETIME NULL;

UPDATE redemptions SET pickup_ref = LPAD(HEX(id), 12, '0') WHERE pickup_ref IS NULL;

ALTER TABLE redemptions MODIFY pickup_ref CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL;

CREATE TABLE IF NOT EXISTS wallet_adjustments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_id INT UNSIGNED NOT NULL,
    owner_id INT UNSIGNED NOT NULL,
    delta INT NOT NULL CHECK (delta <> 0),
    reason VARCHAR(160) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES accounts(id),
    FOREIGN KEY (owner_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward_budgets (
    month_start DATE PRIMARY KEY,
    amount_paise INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    account_id INT UNSIGNED PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
