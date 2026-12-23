
from io import BytesIO
from pathlib import Path
from types import SimpleNamespace
from unittest.mock import Mock
import sys

import numpy as np
import pytest
import torch

from PIL import Image
from fastapi.testclient import TestClient


BASE_DIR = Path(__file__).resolve().parent.parent

sys.path.insert(0, str(BASE_DIR))

import main as service


# ==================================================
# TEST HELPERS
# ==================================================

def create_image():

    buffer = BytesIO()

    Image.new(
        "RGB",
        (100, 100),
        color="white"
    ).save(buffer, format="JPEG")

    return buffer.getvalue()


def create_box(
    coordinates,
    confidence=0.85,
    class_id=0
):

    return SimpleNamespace(
        cls=torch.tensor([class_id]),
        conf=torch.tensor([confidence]),
        xyxy=torch.tensor(
            [coordinates],
            dtype=torch.float32
        )
    )


def create_model(results):

    fake_model = Mock()

    fake_model.task = "detect"
    fake_model.names = {0: "wound"}

    fake_model.predict.return_value = results

    return fake_model


def upload_image(client):

    return client.post(
        "/predict",
        files={
            "file": (
                "test.jpg",
                create_image(),
                "image/jpeg"
            )
        }
    )


@pytest.fixture
def model_path(monkeypatch, tmp_path):

    path = tmp_path / "mock_best.pt"

    path.touch()

    monkeypatch.setattr(
        service,
        "MODEL_PATH",
        path
    )

    return path


# ==================================================
# MODEL-01: SUCCESSFUL MODEL LOADING
# ==================================================

def test_model_loaded(
    monkeypatch,
    model_path
):

    fake_model = create_model([])

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = client.get("/health")

        assert response.status_code == 200

        data = response.json()

        assert data["model_ready"] is True
        assert data["model_status"] == "ready"

        assert (
            data["model_version"]
            == service.MODEL_VERSION
        )

    assert service.model is None


# ==================================================
# MODEL-02: INVALID MODEL TASK
# ==================================================

def test_invalid_model_task(
    monkeypatch,
    model_path
):

    fake_model = create_model([])

    fake_model.task = "classify"

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = client.get("/health")

        assert response.json()["model_ready"] is False


# ==================================================
# MODEL-03: INVALID MODEL CLASS
# ==================================================

def test_invalid_model_class(
    monkeypatch,
    model_path
):

    fake_model = create_model([])

    fake_model.names = {0: "dog"}

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = client.get("/health")

        assert response.json()["model_ready"] is False


# ==================================================
# MODEL-04: MODEL LOADING FAILURE
# ==================================================

def test_model_loading_failure(
    monkeypatch,
    model_path
):

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(
            side_effect=RuntimeError(
                "Mock loading failure"
            )
        )
    )

    with TestClient(service.app) as client:

        response = client.get("/health")

        assert response.json()["model_ready"] is False


# ==================================================
# MODEL-05: CLASS NAMES AS LIST
# ==================================================

def test_model_names_as_list(
    monkeypatch,
    model_path
):

    fake_model = create_model([])

    fake_model.names = ["wound"]

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = client.get("/health")

        assert response.json()["model_ready"] is True


# ==================================================
# INFERENCE-01: WOUND DETECTED
# ==================================================

def test_wound_detected(
    monkeypatch,
    model_path
):

    box = create_box(
        [10, 20, 60, 80],
        confidence=0.85
    )

    fake_model = create_model([
        SimpleNamespace(boxes=[box])
    ])

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = upload_image(client)

        assert response.status_code == 200

        data = response.json()

        assert data["status"] == "success"
        assert data["wound_detected"] is True
        assert data["detection_count"] == 1

        assert data["max_confidence"] == pytest.approx(
            0.85
        )

        detection = data["detections"][0]

        assert detection["class_name"] == "wound"

        assert detection["bbox"] == {
            "x1": 10.0,
            "y1": 20.0,
            "x2": 60.0,
            "y2": 80.0
        }

        assert detection["bbox_normalized"] == {
            "x1": 0.1,
            "y1": 0.2,
            "x2": 0.6,
            "y2": 0.8
        }

        assert "disclaimer" in data

    fake_model.predict.assert_called_once()


# ==================================================
# INFERENCE-02: NO WOUND DETECTED
# ==================================================

def test_no_wound_detected(
    monkeypatch,
    model_path
):

    fake_model = create_model([
        SimpleNamespace(boxes=[])
    ])

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = upload_image(client)

        assert response.status_code == 200

        data = response.json()

        assert data["wound_detected"] is False
        assert data["detection_count"] == 0
        assert data["max_confidence"] is None
        assert data["detections"] == []

        assert "disclaimer" in data


# ==================================================
# INFERENCE-03: MULTIPLE DETECTIONS
# ==================================================

def test_multiple_detections(
    monkeypatch,
    model_path
):

    first = create_box(
        [10, 10, 30, 30],
        confidence=0.65
    )

    second = create_box(
        [40, 40, 80, 80],
        confidence=0.95
    )

    fake_model = create_model([
        SimpleNamespace(
            boxes=[first, second]
        )
    ])

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = upload_image(client)

        assert response.status_code == 200

        data = response.json()

        assert data["detection_count"] == 2

        assert data["max_confidence"] == pytest.approx(
            0.95
        )

        assert (
            data["detections"][0]["confidence"]
            > data["detections"][1]["confidence"]
        )


# ==================================================
# INFERENCE-04: INVALID BOUNDING BOX
# ==================================================

def test_invalid_bounding_box(
    monkeypatch
):

    invalid_box = create_box(
        [80, 80, 20, 20]
    )

    fake_model = create_model([
        SimpleNamespace(
            boxes=[invalid_box]
        )
    ])

    monkeypatch.setattr(
        service,
        "model",
        fake_model
    )

    image = np.zeros(
        (100, 100, 3),
        dtype=np.uint8
    )

    detections = service.run_prediction(image)

    assert detections == []


# ==================================================
# INFERENCE-05: BOUNDING BOX CLIPPING
# ==================================================

def test_bounding_box_clipping(
    monkeypatch
):

    box = create_box(
        [-10, -20, 120, 150]
    )

    fake_model = create_model([
        SimpleNamespace(boxes=[box])
    ])

    monkeypatch.setattr(
        service,
        "model",
        fake_model
    )

    image = np.zeros(
        (100, 100, 3),
        dtype=np.uint8
    )

    detections = service.run_prediction(image)

    assert len(detections) == 1

    assert detections[0]["bbox"] == {
        "x1": 0.0,
        "y1": 0.0,
        "x2": 100.0,
        "y2": 100.0
    }


# ==================================================
# INFERENCE-06: NONE BOXES
# ==================================================

def test_none_boxes(
    monkeypatch
):

    fake_model = create_model([
        SimpleNamespace(boxes=None)
    ])

    monkeypatch.setattr(
        service,
        "model",
        fake_model
    )

    image = np.zeros(
        (100, 100, 3),
        dtype=np.uint8
    )

    detections = service.run_prediction(image)

    assert detections == []


# ==================================================
# INFERENCE-07: PREDICTION FAILURE
# ==================================================

def test_prediction_failure(
    monkeypatch,
    model_path
):

    fake_model = create_model([])

    fake_model.predict.side_effect = RuntimeError(
        "Mock inference failure"
    )

    monkeypatch.setattr(
        service,
        "YOLO",
        Mock(return_value=fake_model)
    )

    with TestClient(service.app) as client:

        response = upload_image(client)

        assert response.status_code == 500

        assert (
            response.json()["detail"]
            == "Image analysis failed"
        )


# ==================================================
# IMAGE-01: DECOMPRESSION BOMB PROTECTION
# ==================================================

def test_decompression_bomb(
    monkeypatch
):

    monkeypatch.setattr(
        Image,
        "MAX_IMAGE_PIXELS",
        1000
    )

    from fastapi import HTTPException

    with pytest.raises(HTTPException) as error:

        service.decode_image(
            create_image()
        )

    assert error.value.status_code == 413
