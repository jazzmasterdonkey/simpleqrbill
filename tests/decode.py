#!/usr/bin/env python3
"""Check that the QR code of each rendered PDF decodes to the exact payload (needs pymupdf + opencv-python)."""
import sys, glob, os, pymupdf as fitz, cv2, numpy as np
out = sys.argv[1]
bad = 0
for pdf in sorted(glob.glob(os.path.join(out, 'v*.pdf'))):
    doc = fitz.open(pdf)
    if doc.page_count != 3:
        print('FAIL', os.path.basename(pdf), 'pages =', doc.page_count); bad += 1; continue
    pix = doc[2].get_pixmap(dpi=300)
    img = np.frombuffer(pix.samples, np.uint8).reshape(pix.h, pix.w, pix.n)[:, :, :3]
    data, _, _ = cv2.QRCodeDetector().detectAndDecode(cv2.cvtColor(img, cv2.COLOR_RGB2BGR))
    exp = open(pdf[:-4] + '.payload', encoding='utf-8').read()
    good = data.replace('\r', '') == exp
    print('PASS' if good else 'FAIL', os.path.basename(pdf), 'QR decodes to payload')
    bad += 0 if good else 1
sys.exit(1 if bad else 0)
