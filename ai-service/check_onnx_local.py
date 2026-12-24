"""Compare actual lightweight engine against the original PyTorch implementation."""
from pathlib import Path
import sys
import numpy as np
from PIL import Image, ImageOps
from ultralytics import YOLO
from onnx_engine import WoundOnnx

root=Path(__file__).resolve().parent
folder=Path(sys.argv[1])
pt=YOLO(str(root/"models/best.pt"),task="detect")
engine=WoundOnnx(root/"models/best.onnx")

def iou(a,b):
    lo=np.maximum(a[:2],b[:2]); hi=np.minimum(a[2:],b[2:])
    inter=np.prod(np.maximum(hi-lo,0))
    return inter/max(np.prod(a[2:]-a[:2])+np.prod(b[2:]-b[:2])-inter,1e-9)

def match(a,b):
    if len(a)!=len(b): return False
    other=list(b)
    for box,score in a:
        k=max(range(len(other)),key=lambda i:iou(box,other[i][0]))
        ob,os=other.pop(k)
        if iou(box,ob)<0.95 or abs(score-os)>0.02: return False
    return True
n=ok_orig=ok_fixed=positive=0
for p in sorted(folder.iterdir()):
    if p.suffix.lower() not in {".jpg",".jpeg",".png",".webp"} or p.stat().st_size>5*1024*1024: continue
    try:
        with Image.open(p) as im:
            if im.width*im.height>20_000_000: continue
            image=np.array(ImageOps.exif_transpose(im).convert("RGB"))
    except Exception: continue
    def ref(rect):
        pred=pt.predict(source=image[:,:,::-1].copy(),imgsz=640,conf=0.25,iou=0.7,rect=rect,device="cpu",verbose=False)[0]
        return list(zip(pred.boxes.xyxy.cpu().numpy(),pred.boxes.conf.cpu().numpy()))
    a,b=ref(True),ref(False)
    ds=engine.predict(image)
    c=[(np.array([d["bbox"][k] for k in ("x1","y1","x2","y2")]),d["confidence"]) for d in ds]
    orig,fixed=match(a,c),match(b,c)
    n+=1;ok_orig+=orig;ok_fixed+=fixed;positive+=bool(c)
    print(p.name,"original/fixed/raw:",len(a),len(b),len(c),"orig parity:",orig,"fixed parity:",fixed)
    print("RAW DETECTIONS:",ds)
print(f"RAW ENGINE PARITY: original={ok_orig}/{n}, fixed={ok_fixed}/{n}, positive={positive}")
if not n or not positive or ok_orig!=n or ok_fixed!=n:
    raise SystemExit("REVIEW REQUIRED")
print("RAW ENGINE PASS")
