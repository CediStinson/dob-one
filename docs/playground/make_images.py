"""Erzeugt die zwei Demo-Bilder für den Klarbild-Test in WordPress Playground (B8).

- ki-demo.jpg: abstrakte Fläche mit KI-Hinweis (XMP, IPTC DigitalSourceType
  trainedAlgorithmicMedia), Paket identisch zu buildXmp() in packages/detect/src/embed.ts.
- foto-demo.jpg: gleiche Machart, ohne Metadaten (Gegenprobe: kein Label).

Beide Bilder sind selbst erzeugt und frei von Rechten. 1200x800, damit das Label erscheint
(Klarbild zeigt unter 96 px kein Label) und sich die Bilder für wordpress.org-Screenshots eignen.

Aufruf: python3 docs/playground/make_images.py
"""

import io
import math
import os

from PIL import Image, ImageDraw, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
W, H = 1200, 800

XMP = "\n".join(
    [
        '<?xpacket begin="﻿" id="W5M0MpCehiHzreSzNTczkc9d"?>',
        '<x:xmpmeta xmlns:x="adobe:ns:meta/">',
        '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">',
        '<rdf:Description rdf:about=""',
        ' xmlns:Iptc4xmpExt="http://iptc.org/std/Iptc4xmpExt/2008-02-29/"',
        ' Iptc4xmpExt:DigitalSourceType="http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia"/>',
        "</rdf:RDF>",
        "</x:xmpmeta>",
        '<?xpacket end="w"?>',
    ]
)


def lerp(a, b, t):
    return tuple(round(x + (y - x) * t) for x, y in zip(a, b))


def scene(top, bottom, hills, sun):
    """Weicher Verlauf mit Hügeln und Sonne, ohne Text."""
    img = Image.new("RGB", (W, H))
    px = img.load()
    for y in range(H):
        c = lerp(top, bottom, y / (H - 1))
        for x in range(W):
            px[x, y] = c
    draw = ImageDraw.Draw(img)
    cx, cy, r, col = sun
    draw.ellipse((cx - r, cy - r, cx + r, cy + r), fill=col)
    for i, (base, amp, freq, phase, col) in enumerate(hills):
        pts = [(0, H)]
        for x in range(0, W + 1, 8):
            pts.append((x, base + amp * math.sin(x / W * freq * math.pi + phase)))
        pts.append((W, H))
        draw.polygon(pts, fill=col)
    return img.filter(ImageFilter.GaussianBlur(1.2))


def jpeg(img):
    buf = io.BytesIO()
    img.save(buf, "JPEG", quality=82, optimize=True, progressive=False)
    return buf.getvalue()


def embed_xmp_jpeg(data: bytes, xmp: str) -> bytes:
    """Wie embedXmpJpeg(): APP1 direkt nach SOI bzw. nach APP0 (JFIF)."""
    assert data[:2] == b"\xff\xd8"
    payload = b"http://ns.adobe.com/xap/1.0/\x00" + xmp.encode("utf-8")
    seg = b"\xff\xe1" + (len(payload) + 2).to_bytes(2, "big") + payload
    at = 2
    if data[2:4] == b"\xff\xe0":
        at = 4 + int.from_bytes(data[4:6], "big")
    return data[:at] + seg + data[at:]


def main():
    ki = scene(
        (34, 48, 92),
        (236, 160, 120),
        [
            (560, 40, 2.2, 0.4, (88, 70, 120)),
            (620, 50, 3.1, 1.7, (60, 52, 96)),
            (700, 35, 4.0, 0.9, (36, 34, 66)),
        ],
        (820, 420, 110, (255, 214, 150)),
    )
    foto = scene(
        (178, 214, 232),
        (236, 244, 240),
        [
            (540, 45, 1.8, 2.1, (120, 168, 140)),
            (620, 40, 2.7, 0.3, (82, 140, 110)),
            (710, 30, 3.6, 1.2, (52, 108, 84)),
        ],
        (300, 230, 80, (255, 250, 225)),
    )
    with open(os.path.join(HERE, "ki-demo.jpg"), "wb") as f:
        f.write(embed_xmp_jpeg(jpeg(ki), XMP))
    with open(os.path.join(HERE, "foto-demo.jpg"), "wb") as f:
        f.write(jpeg(foto))


if __name__ == "__main__":
    main()
