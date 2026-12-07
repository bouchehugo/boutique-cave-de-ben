# Version PNG (fond transparent) du logo et de l'icône, pour WordPress qui refuse le SVG par défaut.
# Usage : python charte/png.py
import os
from PIL import Image, ImageDraw, ImageFont

ICI = os.path.dirname(os.path.abspath(__file__))
BORDEAUX = (107, 30, 46, 255)
DORE = (176, 141, 87, 255)
CREME = (246, 241, 233, 255)
F = "C:/Windows/Fonts/"


def grappe(d, ox, oy, r, couleur):
    for cx, cy in [(0, 0), (2.1, 0), (4.2, 0), (1.05, 1.85), (3.15, 1.85), (2.1, 3.7)]:
        x, y = ox + cx * r, oy + cy * r
        d.ellipse([x - r, y - r, x + r, y + r], fill=couleur)


def feuille(d, ox, oy, s):
    d.polygon([(ox, oy), (ox + 0.9 * s, oy - 1.0 * s), (ox + 2.0 * s, oy - 0.7 * s), (ox + 1.1 * s, oy + 0.1 * s)], fill=DORE)


# logo horizontal 1200 x 340
logo = Image.new("RGBA", (1200, 340), (0, 0, 0, 0))
d = ImageDraw.Draw(logo)
grappe(d, 70, 110, 27, BORDEAUX)
d.line([(127, 85), (150, 45)], fill=DORE, width=8)
feuille(d, 150, 60, 40)
d.text((250, 70), "La Cave de Ben", font=ImageFont.truetype(F + "georgiab.ttf", 112), fill=BORDEAUX)
d.text((258, 225), "CAVISTE  ·  PARIS", font=ImageFont.truetype(F + "georgia.ttf", 44), fill=DORE)
logo.save(os.path.join(ICI, "logo.png"))

# icône carrée 512 x 512
ic = Image.new("RGBA", (512, 512), (0, 0, 0, 0))
d = ImageDraw.Draw(ic)
d.rounded_rectangle([0, 0, 511, 511], radius=90, fill=BORDEAUX)
grappe(d, 150, 190, 46, CREME)
feuille(d, 290, 130, 70)
ic.save(os.path.join(ICI, "icone.png"))
print("ok")
