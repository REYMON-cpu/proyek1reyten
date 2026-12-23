import os
import re
import html
import urllib.request
import urllib.parse
import http.cookiejar

BASE = "http://127.0.0.1:8002"
password = os.environ.get("GOPET_TEST_PASSWORD")

assert password, "Test password not configured"

accounts = [
    (
        "OWNER",
        "owner.selenium@example.test",
        "/cek-luka",
        'id="cek-anabul"'
    ),
    (
        "DOCTOR",
        "doctor.selenium@example.test",
        "/mitra/skrining-pasien",
        "Skrining Pasien"
    )
]

for role, email, endpoint, marker in accounts:

    cookies = http.cookiejar.CookieJar()

    opener = urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(cookies)
    )

    with opener.open(BASE + "/login", timeout=60) as response:
        page = response.read().decode("utf-8")

    token = None

    for tag in re.findall(r"<input\b[^>]*>", page, re.I):
        if re.search(r'name=["\']_token["\']', tag):
            match = re.search(r'value=["\']([^"\']+)["\']', tag)
            if match:
                token = html.unescape(match.group(1))
                break

    assert token, f"{role}: CSRF token missing"

    payload = urllib.parse.urlencode({
        "_token": token,
        "email": email,
        "password": password
    }).encode()

    request = urllib.request.Request(
        BASE + "/login",
        data=payload,
        headers={
            "Content-Type": "application/x-www-form-urlencoded",
            "Referer": BASE + "/"
        }
    )

    with opener.open(request, timeout=60) as response:
        login_url = response.geturl()
        login_status = response.status

    with opener.open(BASE + endpoint, timeout=60) as response:
        final_url = response.geturl()
        status = response.status
        content = response.read().decode("utf-8")

    assert status == 200
    assert urllib.parse.urlparse(final_url).path == endpoint
    assert marker in content, f"{role}: Protected page marker missing"

    print(f"\n=== {role} AUTHENTICATION ===")
    print("CSRF extraction: PASS")
    print("Login HTTP:", login_status)
    print("Login destination:", login_url)
    print("Protected endpoint:", final_url)
    print("Protected HTTP:", status)
    print("Page assertion: PASS")
    print("AUTHENTICATION PASS")

print("\nALL AUTHENTICATION PREFLIGHT TESTS PASS")
