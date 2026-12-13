from fastapi.testclient import TestClient
from app import app

client = TestClient(app)

import pytest
import app as app_module

@pytest.fixture(autouse=True)
def clean_state():
    app_module.hooked.clear()

def test_hooks_is_remembered():
    event = {"type": "payment.succeeded", "payload": {"order_id": 42, "amount": 1000}}
    assert client.post("/hooks", json=event).status_code == 200
    assert client.get("/received").json() == [event]

def test_hooks_is_remembered_2():
    event = {"type": "payment.succeeded", "payload": {"order_id": 42, "amount": 1000}}
    assert client.post("/hooks", json=event).status_code == 200
    assert client.get("/received").json() == [event]