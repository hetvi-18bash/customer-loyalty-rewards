ALTER TABLE accounts
    ADD COLUMN owner_username VARCHAR(40) CHARACTER SET ascii COLLATE ascii_general_ci NULL UNIQUE AFTER email;

UPDATE accounts SET owner_username = CONCAT('owner-', id) WHERE role = 'owner' AND owner_username IS NULL;
