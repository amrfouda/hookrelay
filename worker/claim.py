def claim_next(conn):
  event = conn.execute(
    """
    UPDATE events
    SET status = 'processing', claimed_at = now()
    WHERE id = (
        SELECT id FROM events
        WHERE status = 'pending'
        ORDER BY id
        LIMIT 1
        FOR UPDATE SKIP LOCKED
    )
    RETURNING id, endpoint_id, type, payload, status
    """
  ).fetchone()
  conn.commit()

  if event is None: return None
  eid, ep_id, type, payload, status = event

  row = conn.execute("SELECT url FROM endpoints WHERE id = %s", (ep_id,)).fetchone()
  url = row[0]

  return {
    "id": eid,
    "endpoint_id": ep_id,
    "url": url,
    "type": type,
    "payload": payload,
    "status": status,
  }