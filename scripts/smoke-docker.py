"""Exercise the built image over HTTP using a simulated trusted TLS proxy."""

import http.cookiejar
import io
import os
import re
import struct
import sys
import urllib.error
import urllib.parse
import urllib.request
import zipfile
import zlib
from pathlib import Path

ORIGIN = "https://emprendelink.test"


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class Browser:
    def __init__(self):
        # The CI bridge is the simulated TLS terminator. Verify cookie flags separately.
        policy = http.cookiejar.DefaultCookiePolicy(secure_protocols=("http",))
        self.client = urllib.request.build_opener(
            urllib.request.ProxyHandler({}),
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar(policy)),
            NoRedirect(),
        )

    def request(self, path, expected, data=None, *, headers=None, forwarded=True):
        request_headers = {"Host": urllib.parse.urlsplit(ORIGIN).netloc}
        if forwarded:
            request_headers["X-Forwarded-Proto"] = "https"
            request_headers["X-Forwarded-Host"] = "ignored.example.test"
        request_headers.update(headers or {})
        if isinstance(data, dict):
            data = urllib.parse.urlencode(data).encode()
        request = urllib.request.Request(os.environ["SMOKE_BASE"] + path, data, request_headers)
        try:
            response = self.client.open(request, timeout=20)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            assert response.code in expected, f"{request.method} {path}: HTTP {response.code}, esperado {expected}"
            return response.headers, response.read()

    def form_token(self, path):
        _, page = self.request(path, {200})
        token = re.search(rb'name="_token"\s+value="([^"]+)"', page)
        assert token, f"Falta el token CSRF en {path}"
        return token[1].decode()

    def login(self, email, password, destination):
        headers, _ = self.request("/login", {302}, {
            "_token": self.form_token("/login"),
            "email": email,
            "password": password,
        })
        assert headers["Location"] == ORIGIN + destination, f"Destino de login distinto de {destination}"
        self.request(destination, {200})


def png():
    def chunk(kind, data):
        return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data))

    return (
        b"\x89PNG\r\n\x1a\n"
        + chunk(b"IHDR", struct.pack(">IIBBBBB", 1, 1, 8, 2, 0, 0, 0))
        + chunk(b"IDAT", zlib.compress(b"\x00\x00\x77\xff"))
        + chunk(b"IEND", b"")
    )


def upload_image(owner):
    boundary = "EmprendeLinkDockerSmokeBoundary"
    fields = {
        "_token": owner.form_token("/emprendedor/productos/create"),
        "nombre": "Producto Docker Smoke",
        "descripcion": "Datos sintéticos de CI",
        "precio": "12.50",
        "estado": "1",
    }
    parts = [
        f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()
        for key, value in fields.items()
    ]
    parts += [
        f'--{boundary}\r\nContent-Disposition: form-data; name="imagen"; filename="smoke.png"\r\n'
        "Content-Type: image/png\r\n\r\n".encode(),
        png(),
        f"\r\n--{boundary}--\r\n".encode(),
    ]
    owner.request("/emprendedor/productos", {302}, b"".join(parts), headers={
        "Content-Type": f"multipart/form-data; boundary={boundary}",
    })
    _, catalog = Browser().request("/catalogo", {200})
    assert b"Producto Docker Smoke" in catalog
    image = re.search(rb"/storage/productos/[A-Za-z0-9_-]+\.png", catalog)
    assert image, "La imagen cargada no figura en el catálogo"
    return image[0].decode()


def check_exports(browser, prefix):
    headers, pdf = browser.request(f"{prefix}/reportes/exportar/pdf", {200})
    assert headers.get_content_type() == "application/pdf" and pdf.startswith(b"%PDF-")
    headers, excel = browser.request(f"{prefix}/reportes/exportar/excel", {200})
    assert headers.get_content_type() == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
    with zipfile.ZipFile(io.BytesIO(excel)) as workbook:
        assert "xl/workbook.xml" in workbook.namelist() and workbook.testzip() is None


def first_run(state_file):
    visitor = Browser()
    headers, page = visitor.request("/login", {200})
    assert headers.get("Strict-Transport-Security", "").startswith("max-age=")
    assert "Strict-Transport-Security" not in visitor.request("/login", {200}, forwarded=False)[0]
    cookies = headers.get_all("Set-Cookie") or []
    assert any("; secure;" in cookie.lower() and "; httponly" in cookie.lower() for cookie in cookies)
    asset = re.search(rb'/build/assets/[^"\s]+\.css', page)
    assert asset, "Falta el CSS compilado por Vite"
    visitor.request(asset[0].decode(), {200})
    visitor.request("/login", {419}, {"email": "csrf@example.test", "password": "synthetic-only"})
    for path in ("/.env", "/composer.lock", "/storage/app/private/secret.txt", "/vendor/autoload.php"):
        visitor.request(path, {403, 404})

    customer = Browser()
    customer.request("/registro", {302}, {
        "_token": customer.form_token("/registro"),
        "name": "Cliente Docker Smoke",
        "email": "docker-smoke@example.test",
        "password": "synthetic-only",
        "password_confirmation": "synthetic-only",
    })
    customer.request("/pedidos", {200})
    customer.request("/admin", {403})
    customer.request("/logout", {302}, {"_token": customer.form_token("/pedidos")})
    customer.request("/pedidos", {302})

    admin = Browser()
    admin.login("evaluacion.admin@example.test", os.environ["EVALUATION_ADMIN_PASSWORD"], "/admin")
    owner = Browser()
    owner.login("evaluacion.emprendedor@example.test", os.environ["EVALUATION_ENTREPRENEUR_PASSWORD"], "/emprendedor")
    buyer = Browser()
    buyer.login("evaluacion.cliente@example.test", os.environ["EVALUATION_CUSTOMER_PASSWORD"], "/catalogo")
    buyer.request("/pedidos", {200})

    image_url = upload_image(owner)
    assert Browser().request(image_url, {200})[1] == png()
    state_file.write_text(image_url, encoding="utf-8")
    check_exports(admin, "/admin")
    check_exports(owner, "/emprendedor")
    print("HTTP: CSRF, HTTPS, registro, roles, imagen, Vite, PDF/XLSX y rutas internas verificados.")


def recreated_run(state_file):
    visitor = Browser()
    _, catalog = visitor.request("/catalogo", {200})
    assert b"Producto Docker Smoke" in catalog
    assert visitor.request(state_file.read_text(encoding="utf-8"), {200})[1] == png()
    Browser().login("docker-smoke@example.test", "synthetic-only", "/catalogo")
    print("Recreación: producto, cuenta e imagen persistentes.")


if __name__ == "__main__":
    (first_run if sys.argv[1] == "first" else recreated_run)(Path(sys.argv[2]))
