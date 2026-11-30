ALTER TABLE box_codes
    ADD COLUMN encrypted_code CHAR(80) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER suffix;
