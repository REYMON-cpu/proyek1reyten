
from io import BytesIO
from pathlib import Path
import sys

import pytest

from PIL import Image
from fastapi.testclient import TestClient


BASE_DIR = Path(__file__).resolve().parent.parent

sys.path.insert(0, str(BASE_DIR))

import main as service


# ==================================================
# TEST FIXTURES
# ==================================================

@pytest.fixture
def client(monkeypatch, tmp_path):

    # Isolasi pengujian dari custom model asli.
    monkeypatch.setattr(
        service,
        "MODEL_PATH",
        tmp_path / "missing_model.pt"
    )

    with TestClient(service.app) as test_client:
        yield test_client


def create_image(image_format="JPEG"):

    buffer = BytesIO()

    image = Image.new(
        "RGB",
        (100, 100),
        color="white"
    )

    image.save(
        buffer,
        format=image_format
    )

    return buffer.getvalue()


# ==================================================
# API-01: ROOT ENDPOINT
# ==================================================

def test_root_endpoint(client):

    response = client.get("/")

    assert response.status_code == 200

    data = response.json()

    assert data["service"] == "GoPet AI Service"
    assert data["framework"] == "FastAPI"
    assert data["architecture"] == "YOLOv8n"


# ==================================================
# API-02: HEALTH CHECK
# ==================================================

def test_health_endpoint(client):

    response = client.get("/health")

    assert response.status_code == 200

    data = response.json()

    assert data["status"] == "running"
    assert data["model_ready"] is False
    assert data["model_status"] == "not_ready"
    assert data["model_version"] is None


# ==================================================
# API-03: VALID IMAGE WITHOUT MODEL
# ==================================================

@pytest.mark.parametrize(
    "filename,image_format,content_type",
    [
        ("sample.jpg", "JPEG", "image/jpeg"),
        ("sample.png", "PNG", "image/png"),
        ("sample.webp", "WEBP", "image/webp")
    ]
)
def test_valid_image_without_model(
    client,
    filename,
    image_format,
    content_type
):

    response = client.post(
        "/predict",
        files={
            "file": (
                filename,
                create_image(image_format),
                content_type
            )
        }
    )

    assert response.status_code == 503

    detail = response.json()["detail"]

    assert detail["status"] == "model_not_ready"
    assert detail["model_ready"] is False


# ==================================================
# API-04: UNSUPPORTED FILE TYPE
# ==================================================

def test_invalid_file_type(client):

    response = client.post(
        "/predict",
        files={
            "file": (
                "sample.txt",
                b"This is not an image",
                "text/plain"
            )
        }
    )

    assert response.status_code == 415


# ==================================================
# API-05: CORRUPTED IMAGE
# ==================================================

def test_corrupted_image(client):

    response = client.post(
        "/predict",
        files={
            "file": (
                "corrupted.jpg",
                b"invalid image content",
                "image/jpeg"
            )
        }
    )

    assert response.status_code == 422


# ==================================================
# API-06: OVERSIZED FILE
# ==================================================

def test_oversized_file(client):

    oversized = b"x" * (
        service.MAX_FILE_SIZE + 1
    )

    response = client.post(
        "/predict",
        files={
            "file": (
                "large.jpg",
                oversized,
                "image/jpeg"
            )
        }
    )

    assert response.status_code == 413


# ==================================================
# API-07: MISSING FILE
# ==================================================

def test_missing_file(client):

    response = client.post("/predict")

    assert response.status_code == 422


# ==================================================
# API-08: EMPTY FILE
# ==================================================

def test_empty_file(client):

    response = client.post(
        "/predict",
        files={
            "file": (
                "empty.jpg",
                b"",
                "image/jpeg"
            )
        }
    )

    assert response.status_code == 400


# ==================================================
# API-09: UNSUPPORTED IMAGE FORMAT
# ==================================================

def test_disguised_image_format(client):

    response = client.post(
        "/predict",
        files={
            "file": (
                "fake.jpg",
                create_image("BMP"),
                "image/jpeg"
            )
        }
    )

    assert response.status_code == 415


# ==================================================
# API-10: EXCESSIVE IMAGE RESOLUTION
# ==================================================

def test_excessive_resolution(
    client,
    monkeypatch
):

    monkeypatch.setattr(
        service,
        "MAX_IMAGE_PIXELS",
        5000
    )

    response = client.post(
        "/predict",
        files={
            "file": (
                "sample.jpg",
                create_image(),
                "image/jpeg"
            )
        }
    )

    assert response.status_code == 413


# ==================================================
# API-11: SWAGGER DOCUMENTATION
# ==================================================

def test_swagger_documentation(client):

    response = client.get("/docs")

    assert response.status_code == 200

    assert "Swagger UI" in response.text


# ==================================================
# API-12: OPENAPI SCHEMA
# ==================================================

def test_openapi_schema(client):

    response = client.get("/openapi.json")

    assert response.status_code == 200

    paths = response.json()["paths"]

    assert "/" in paths
    assert "/health" in paths
    assert "/predict" in paths
    assert "post" in paths["/predict"]
