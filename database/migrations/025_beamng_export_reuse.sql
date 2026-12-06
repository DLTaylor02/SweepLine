CREATE INDEX IF NOT EXISTS beamng_export_reuse ON beamng_exports (user_id,fingerprint,created_at DESC)
    WHERE status IN ('queued','running','complete');

UPDATE beamng_exports
SET expires_at=GREATEST(expires_at,updated_at+interval '24 hours'),
    progress='Map ready. Download available for 24 hours after completion.'
WHERE status='complete' AND expires_at>now();
