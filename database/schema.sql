CREATE TABLE domain (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(253) NOT NULL UNIQUE,
    first_checked TIMESTAMPTZ NOT NULL
);
CREATE TABLE lookup (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    domain_id BIGINT NOT NULL REFERENCES domain(id),
    looked_up_at TIMESTAMPTZ NOT NULL,
    score SMALLINT CHECK (score BETWEEN 0 AND 100),
    status VARCHAR(10) NOT NULL CHECK (status IN ('complete', 'partial')),
    error_summary TEXT
);
-- One row per query, so "no records" and "lookup failed" stay distinct.
CREATE TABLE lookup_query (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    lookup_id BIGINT NOT NULL REFERENCES lookup(id) ON DELETE CASCADE,
    record_type VARCHAR(10) NOT NULL,
    succeeded BOOLEAN NOT NULL,
    UNIQUE (lookup_id, record_type)
);
CREATE TABLE dns_record (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    lookup_id BIGINT NOT NULL REFERENCES lookup(id) ON DELETE CASCADE,
    record_type VARCHAR(10) NOT NULL,
    value TEXT NOT NULL,
    ttl BIGINT NOT NULL
);
CREATE TABLE security_check (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    lookup_id BIGINT NOT NULL REFERENCES lookup(id) ON DELETE CASCADE,
    name VARCHAR(40) NOT NULL,
    status VARCHAR(10) NOT NULL CHECK (status IN ('pass', 'warn', 'fail', 'na', 'unknown')),
    points SMALLINT NOT NULL,
    max_points SMALLINT NOT NULL,
    counted BOOLEAN NOT NULL,
    details TEXT NOT NULL,
    recommendation TEXT NOT NULL,
    UNIQUE (lookup_id, name)
);
CREATE INDEX lookup_date_index ON lookup (looked_up_at DESC);
CREATE INDEX lookup_domain_index ON lookup (domain_id);
CREATE INDEX dns_record_lookup_index ON dns_record (lookup_id);
-- Blocks Supabase's public Data API; the PHP app connects as the table owner.
ALTER TABLE domain ENABLE ROW LEVEL SECURITY;
ALTER TABLE lookup ENABLE ROW LEVEL SECURITY;
ALTER TABLE lookup_query ENABLE ROW LEVEL SECURITY;
ALTER TABLE dns_record ENABLE ROW LEVEL SECURITY;
ALTER TABLE security_check ENABLE ROW LEVEL SECURITY;
