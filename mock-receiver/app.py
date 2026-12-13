from fastapi import FastAPI

app = FastAPI()
hooked = []

@app.post("/hooks")
def hook(event: dict):
    hooked.append(event)

@app.get("/received")
def list_received():
    return hooked