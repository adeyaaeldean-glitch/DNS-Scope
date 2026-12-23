-- Run once, only on a database created with the earlier schema.sql.
BEGIN;
ALTER TABLE security_check ADD COLUMN counted BOOLEAN;
UPDATE security_check SET counted = status NOT IN ('na', 'unknown');
UPDATE security_check SET max_points = CASE name
    WHEN 'SPF' THEN 20 WHEN 'DMARC' THEN 20 WHEN 'DNSSEC' THEN 15 WHEN 'CAA' THEN 10
    WHEN 'Name server redundancy' THEN 10 WHEN 'MX records' THEN 10 ELSE 5 END
    WHERE NOT counted;
ALTER TABLE security_check ALTER COLUMN counted SET NOT NULL;
COMMIT;
