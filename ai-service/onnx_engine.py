"""Fixed-shape YOLOv8 detection, single wound class; no torch or ultralytics."""
import ast
import hashlib
from pathlib import Path
import numpy as np

SIZE = 640
IOU = 0.7
MAX_DET = 300


def nms(boxes, scores, threshold=IOU):
    order = np.argsort(-scores, kind="stable")[:30000]
    kept = []
    areas = np.maximum(boxes[:, 2]-boxes[:, 0], 0) * np.maximum(boxes[:, 3]-boxes[:, 1], 0)
    while order.size and len(kept) < MAX_DET:
        i = order[0]
        kept.append(int(i))
        rest = order[1:]
        if not rest.size:
            break
        lo = np.maximum(boxes[i, :2], boxes[rest, :2])
        hi = np.minimum(boxes[i, 2:], boxes[rest, 2:])
        wh = np.maximum(hi-lo, 0)
        inter = wh[:, 0]*wh[:, 1]
        union = areas[i]+areas[rest]-inter
        order = rest[inter/np.maximum(union, 1e-9) <= threshold]
    return kept


def letterbox(image):
    import cv2
    h, w = image.shape[:2]
    ratio = min(SIZE/h, SIZE/w)
    nw, nh = round(w*ratio), round(h*ratio)
    if not nw or not nh:
        raise ValueError("Invalid image aspect ratio")
    dw, dh = (SIZE-nw)/2, (SIZE-nh)/2
    left, top = round(dw-0.1), round(dh-0.1)
    right, bottom = round(dw+0.1), round(dh+0.1)
    resized = cv2.resize(image, (nw, nh), interpolation=cv2.INTER_LINEAR) if (nw,nh)!=(w,h) else image
    padded = cv2.copyMakeBorder(resized, top,bottom,left,right,cv2.BORDER_CONSTANT,value=(114,114,114))
    tensor = np.ascontiguousarray(padded.transpose(2,0,1)[None],dtype=np.float32)/255.0
    return tensor, ratio, left, top


def decode(raw, width, height, ratio, left, top, conf=0.25):
    if raw.shape != (1,5,8400) or not np.isfinite(raw).all():
        raise ValueError("Invalid ONNX output")
    values = raw[0].T
    valid = (values[:,4] > conf) & (values[:,4] <= 1) & (values[:,2] > 0) & (values[:,3] > 0)
    values = values[valid]
    if not len(values):
        return []
    scores = values[:,4]
    boxes = np.empty((len(values),4),dtype=np.float32)
    boxes[:,:2] = values[:,:2]-values[:,2:4]/2
    boxes[:,2:] = values[:,:2]+values[:,2:4]/2
    result = []
    for i in nms(boxes,scores):
        b = boxes[i].astype(float)
        b[[0,2]] = np.clip((b[[0,2]]-left)/ratio,0,width)
        b[[1,3]] = np.clip((b[[1,3]]-top)/ratio,0,height)
        pixel = [round(float(v),2) for v in b]
        norm = [round(float(v)/d,6) for v,d in zip(b,(width,height,width,height))]
        if any(v[2]<=v[0] or v[3]<=v[1] for v in (pixel,norm)):
            continue
        result.append({"class_id":0,"class_name":"wound","confidence":round(float(scores[i]),4),
                       "bbox":dict(zip(("x1","y1","x2","y2"),pixel)),
                       "bbox_normalized":dict(zip(("x1","y1","x2","y2"),norm))})
    return result


class WoundOnnx:
    def __init__(self,path):
        import onnxruntime as ort
        path=Path(path)
        expected=path.with_suffix(".onnx.sha256").read_text().strip().lower()
        if len(expected)!=64 or hashlib.sha256(path.read_bytes()).hexdigest()!=expected:
            raise ValueError("ONNX checksum mismatch")
        options=ort.SessionOptions()
        options.intra_op_num_threads=2
        options.inter_op_num_threads=1
        options.execution_mode=ort.ExecutionMode.ORT_SEQUENTIAL
        self.session=ort.InferenceSession(str(path), sess_options=options, providers=["CPUExecutionProvider"])
        inputs=self.session.get_inputs()
        outputs=self.session.get_outputs()
        if len(inputs)!=1 or inputs[0].shape!=[1,3,640,640] or inputs[0].type!="tensor(float)" or len(outputs)!=1 or outputs[0].shape!=[1,5,8400]:
            raise ValueError("Unexpected model tensor contract")
        names=ast.literal_eval(self.session.get_modelmeta().custom_metadata_map.get("names","{}"))
        if names not in ({0:"wound"},{"0":"wound"},["wound"]):
            raise ValueError("Expected a single wound class")
        self.input=inputs[0].name

    def predict(self,image,confidence=0.25):
        h,w=image.shape[:2]
        tensor,ratio,left,top=letterbox(image)
        raw=self.session.run(None,{self.input:tensor})[0]
        return decode(raw,w,h,ratio,left,top,confidence)
