import psycopg
import pytest
from psycopg.types.json import Jsonb
from claim import claim_next

DSN = "postgresql://hookrelay:hookrelay@localhost:5432/hookrelay_worker_test"

@pytest.fixture
def conn():
    with psycopg.connect(DSN) as c:
        c.execute("TRUNCATE endpoints, events RESTART IDENTITY CASCADE")
        c.commit()
        yield c

def test_claim_takes_a_pending_event(conn):
    ep_id = conn.execute("INSERT INTO endpoints (url) VALUES (%s) RETURNING id", ("http://localhost:8001/hooks",)).fetchone()[0]
    conn.execute(
        "INSERT INTO events (endpoint_id, type, payload, status) VALUES (%s, %s, %s, %s)",
        (ep_id, 'payment.succeeded', Jsonb({'order_id': 42, 'amount': 1000}), 'pending'),
    )
    conn.commit()

    before = conn.execute("SELECT claimed_at FROM events").fetchone()[0]
    assert before is None
    
    event = claim_next(conn)

    status = conn.execute("SELECT status FROM events WHERE id = %s", (event["id"],)).fetchone()
    claimed_at = conn.execute("SELECT claimed_at FROM events WHERE id = %s", (event["id"],)).fetchone()

    assert status[0] == "processing"
    assert claimed_at[0] is not None