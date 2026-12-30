# Drives tools/worktable_client.py against a test application (see tests/cases/tools.php).
# Input: the CLIENT_TEST variable (JSON). Output: a line "RESULT <json>".

import json
import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "..", "tools"))
from worktable_client import WorkTableClient

params = json.loads(os.environ["CLIENT_TEST"])
client = WorkTableClient(base_url=params["base"])
client.login("admin1", params["password"])
result = {}

new_id = client.create("rubrica", {"nominativo": "From Client"})
result["read"] = client.read("rubrica", new_id)["nominativo"]
client.update("rubrica", new_id, {"titolo": "Dr"})
result["updated"] = [r["titolo"] for r in client.list("rubrica", query={"filters": [["id", "eq", new_id]]})["records"]]
result["distinct"] = "From Client".upper() in json.dumps(client.distinct("rubrica", "nominativo")).upper()
result["tables"] = "rubrica" in json.dumps(client.tables()).lower()
result["describe"] = "nominativo" in json.dumps(client.describe("rubrica")).lower()
for name in ("permissions", "sequence"):
    getattr(client, name)("rubrica")
client.remove("rubrica", new_id)
result["left"] = len(client.list("rubrica")["records"])

print("RESULT " + json.dumps(result))
