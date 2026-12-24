
from contextlib import asynccontextmanager
from pathlib import Path
from threading import Lock
import logging
import warnings

import numpy as np
from onnx_engine import WoundOnnx

from PIL import Image, ImageOps, UnidentifiedImageError
from io import BytesIO

from fastapi import (
    FastAPI,
    File,
    UploadFile,
    HTTPException
)

from starlette.concurrency import run_in_threadpool



# ==================================================
# GOPET AI SERVICE - CONFIGURATION
# ==================================================

BASE_DIR = Path(__file__).resolve().parent

MODEL_PATH = BASE_DIR / "models" / "best.onnx"

SERVICE_VERSION = "0.1.0"
MODEL_VERSION = "wound-yolov8n-v3-experimental-onnx"

MAX_FILE_SIZE = 5 * 1024 * 1024
MAX_IMAGE_PIXELS = 20_000_000

IMAGE_SIZE = 640
CONFIDENCE_THRESHOLD = 0.25

ALLOWED_TYPES = {
    "image/jpeg",
    "image/png",
    "image/webp"
}

ALLOWED_FORMATS = {
    "JPEG",
    "PNG",
    "WEBP"
}

Image.MAX_IMAGE_PIXELS = MAX_IMAGE_PIXELS

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s"
)

logger = logging.getLogger("gopet-ai")

model = None
model_lock = Lock()


# ==================================================
# MODEL INITIALIZATION
# ==================================================

@asynccontextmanager
async def lifespan(app: FastAPI):

    global model

    logger.info("Starting GoPet AI Service")


    if MODEL_PATH.is_file():

        try:

            candidate = WoundOnnx(MODEL_PATH)

            model = candidate

            logger.info(
                "Custom wound model loaded"
            )

        except Exception:

            model = None

            logger.exception(
                "Failed to load custom wound model"
            )

    else:

        logger.warning(
            "Custom model not available: %s",
            MODEL_PATH
        )

    yield

    model = None

    logger.info("GoPet AI Service stopped")


# ==================================================
# FASTAPI APPLICATION
# ==================================================

app = FastAPI(
    title="GoPet AI Service",
    description=(
        "Animal wound detection service "
        "for preliminary veterinary screening."
    ),
    version=SERVICE_VERSION,
    lifespan=lifespan,
    docs_url=None, redoc_url=None, openapi_url=None
)


# ==================================================
# IMAGE VALIDATION
# ==================================================

def decode_image(content: bytes):

    try:

        with warnings.catch_warnings():

            warnings.simplefilter(
                "error",
                Image.DecompressionBombWarning
            )

            with Image.open(BytesIO(content)) as image:

                if image.format not in ALLOWED_FORMATS:

                    raise HTTPException(
                        status_code=415,
                        detail="Unsupported image format"
                    )

                width, height = image.size

                if width * height > MAX_IMAGE_PIXELS:

                    raise HTTPException(
                        status_code=413,
                        detail="Image resolution too large"
                    )

                image = ImageOps.exif_transpose(image)

                image = image.convert("RGB")

                return np.array(image)

    except HTTPException:

        raise

    except (
        Image.DecompressionBombError,
        Image.DecompressionBombWarning
    ):

        raise HTTPException(
            status_code=413,
            detail="Image resolution too large"
        )

    except (
        UnidentifiedImageError,
        OSError,
        ValueError
    ):

        raise HTTPException(
            status_code=422,
            detail="Invalid or corrupted image"
        )


# ==================================================
# MODEL INFERENCE
# ==================================================

def run_prediction(image):

    with model_lock:
        return model.predict(image, CONFIDENCE_THRESHOLD)


# ==================================================
# ROOT ENDPOINT
# ==================================================

@app.get("/")
def root():

    return {
        "service": "GoPet AI Service",
        "version": SERVICE_VERSION,
        "framework": "FastAPI",
        "architecture": "YOLOv8n",
        "task": "animal_wound_detection",
        "documentation": "/docs"
    }


# ==================================================
# HEALTH CHECK
# ==================================================

@app.get("/health")
def health():

    return {
        "service": "gopet-ai",
        "status": "running",
        "version": SERVICE_VERSION,
        "model_ready": model is not None,
        "model_status": (
            "ready"
            if model is not None
            else "not_ready"
        ),
        "model_version": (
            MODEL_VERSION
            if model is not None
            else None
        ),
        "device": "cpu",
        "cuda_available": False,
        "runtime": "onnxruntime"
    }


# ==================================================
# PREDICTION ENDPOINT
# ==================================================

@app.post("/predict")
async def predict(
    file: UploadFile = File(...)
):

    try:

        if file.content_type not in ALLOWED_TYPES:

            raise HTTPException(
                status_code=415,
                detail="Only JPG, PNG and WEBP are allowed"
            )

        content = await file.read(
            MAX_FILE_SIZE + 1
        )

        if not content:

            raise HTTPException(
                status_code=400,
                detail="Empty image file"
            )

        if len(content) > MAX_FILE_SIZE:

            raise HTTPException(
                status_code=413,
                detail="Maximum file size is 5 MB"
            )

        image = await run_in_threadpool(
            decode_image,
            content
        )

        height, width = image.shape[:2]

        if model is None:

            raise HTTPException(
                status_code=503,
                detail={
                    "status": "model_not_ready",
                    "message": (
                        "Custom wound detection model "
                        "is not available yet."
                    ),
                    "model_ready": False
                }
            )

        detections = await run_in_threadpool(
            run_prediction,
            image
        )

        detected = len(detections) > 0

        return {
            "status": "success",
            "model_ready": True,
            "model_version": MODEL_VERSION,
            "is_simulation": False,
            "image": {
                "width": width,
                "height": height
            },
            "wound_detected": detected,
            "detection_count": len(detections),
            "max_confidence": (
                detections[0]["confidence"]
                if detected
                else None
            ),
            "detections": detections,
            "message": (
                "Potential wound detected."
                if detected
                else "No wound detected by the model."
            ),
            "disclaimer": (
                "AI screening is not a veterinary diagnosis. "
                "No detection does not guarantee "
                "the animal is healthy."
            )
        }

    except HTTPException:

        raise

    except Exception:

        logger.exception("Prediction failed")

        raise HTTPException(
            status_code=500,
            detail="Image analysis failed"
        )

    finally:

        await file.close()
