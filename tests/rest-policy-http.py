"""Exercise an isolated WordPress REST server with a valid, federated fixture snapshot."""
import http.client
import json
import sys
from urllib.parse import urlencode


def verify(port):
    allowed = "https://allowed.example.org"
    denied = "https://denied.example.org"
    count = 0
    for endpoint in ("v1/events", "v1/upcoming", "v1/info", "federation/v1/events"):
        route = "/the-gathering-bell/" + endpoint
        prefix, name = route.rsplit("/", 1)
        for path in (route, route.upper(), prefix + "/" + name.upper()):
            for origin in (allowed, denied):
                for status in (200, 400, 404):
                    params = dict(rest_route=path, start="2030-01-01", end="2030-01-10")
                    if status != 200:
                        params["sources"] = "" if status == 400 else "f" * 32
                    connection = http.client.HTTPConnection("127.0.0.1", port, timeout=15)
                    try:
                        connection.request("GET", "/?" + urlencode(params), headers={"Origin": origin})
                        response = connection.getresponse()
                        body = json.loads(response.read())
                    finally:
                        connection.close()
                    case = (path, origin, status)
                    assert response.status == status, (case, response.status)
                    assert response.getheader("Cache-Control") == "no-store, max-age=0, must-revalidate", case
                    assert "Origin" in response.getheader("Vary", ""), case
                    assert response.getheader("Access-Control-Allow-Credentials") is None, case
                    if origin == allowed:
                        assert response.getheader("Access-Control-Allow-Origin") == origin, case
                        assert response.getheader("Access-Control-Allow-Methods") == "GET, HEAD, OPTIONS", case
                        assert response.getheader("Access-Control-Expose-Headers") == (
                            "X-TGB-Sync, X-TGB-Coverage, X-TGB-Truncated"
                        ), case
                    else:
                        for header in ("Allow-Origin", "Allow-Methods", "Expose-Headers"):
                            assert response.getheader("Access-Control-" + header) is None, case
                    if status != 200:
                        assert body["data"]["status"] == status, case
                    elif name == "info":
                        assert body["api_version"] == "1" and body["sync"], case
                    else:
                        assert response.getheader("X-TGB-Sync"), case
                        if endpoint.startswith("federation/"):
                            assert body["coverage"] == "complete" and not body["truncated"], case
                            body = body["events"]
                        assert len(body) == 1 and body[0]["title"] == "Fixture", case
                    count += 1
    print(f"PASS WordPress REST HTTP {count} cases")


if __name__ == "__main__":
    if not __debug__:
        sys.exit("Run with assertions enabled.")
    verify(int(sys.argv[1]))
