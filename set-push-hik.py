import socket
import sys

import requests
from requests.auth import HTTPDigestAuth


def lan_ip() -> str:
    s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    try:
        s.connect(("192.168.100.10", 80))
        return s.getsockname()[0]
    except OSError:
        return "192.168.100.20"
    finally:
        s.close()


env = {}
with open(".env", encoding="utf-8") as f:
    for line in f:
        line = line.strip()
        if line and not line.startswith("#") and "=" in line:
            k, v = line.split("=", 1)
            env[k.strip()] = v.strip()
base = "http://" + env.get("HIK_HOST", "192.168.100.10")
auth = HTTPDigestAuth(env.get("HIK_USER", "admin"), env.get("HIK_PASS", ""))
ip = sys.argv[1] if len(sys.argv) > 1 else lan_ip()
xml = (
    '<HttpHostNotificationList version="2.0" xmlns="http://www.isapi.org/ver20/XMLSchema">'
    "<HttpHostNotification><id>1</id><url>/py/camera/hik-event</url>"
    "<protocolType>HTTP</protocolType><parameterFormatType>JSON</parameterFormatType>"
    "<addressingFormatType>ipaddress</addressingFormatType>"
    f"<ipAddress>{ip}</ipAddress><portNo>8001</portNo>"
    "<httpAuthenticationMethod>none</httpAuthenticationMethod></HttpHostNotification>"
    "</HttpHostNotificationList>"
)
r = requests.put(base + "/ISAPI/Event/notification/httpHosts", data=xml.encode(),
                 headers={"Content-Type": "application/xml"}, auth=auth, timeout=10)
print(r.status_code, r.text[:300])
v = requests.get(base + "/ISAPI/Event/notification/httpHosts", auth=auth, timeout=10)
ok = f"<ipAddress>{ip}</ipAddress>" in v.text and "/py/camera/hik-event" in v.text
print("VERIFY:", "OK" if ok else "MISMATCH", ip)
