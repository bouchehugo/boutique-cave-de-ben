# Génère les visuels des produits (1000x1000, fond crème, couleurs de la charte).
# Usage : python catalogue/images.py
import os
from PIL import Image, ImageDraw, ImageFont, ImageFilter

ICI = os.path.dirname(os.path.abspath(__file__))
SORTIE = os.path.join(ICI, "images")
os.makedirs(SORTIE, exist_ok=True)

CREME = (246, 241, 233)
BORDEAUX = (107, 30, 46)
DORE = (176, 141, 87)
NOIR = (43, 37, 35)
FONTS = "C:/Windows/Fonts/"


def police(nom, taille):
    try:
        return ImageFont.truetype(FONTS + nom, taille)
    except OSError:
        return ImageFont.load_default()


# couleur du verre et du vin selon le type
VERRES = {
    "rouge": (52, 22, 28),
    "blanc": (196, 186, 120),
    "rose": (226, 150, 140),
    "bulles": (38, 56, 40),
}

# silhouettes : largeur du corps, hauteur du corps, hauteur de l'épaule, largeur du col
FORMES = {
    "bordeaux": (230, 470, 70, 70),
    "bourgogne": (250, 430, 150, 72),
    "flute": (190, 520, 190, 62),
    "champagne": (260, 440, 140, 80),
}


def fond(draw):
    draw.rectangle([0, 0, 1000, 1000], fill=CREME)
    draw.rectangle([0, 820, 1000, 1000], fill=(236, 228, 216))


def ombre(img, box):
    calque = Image.new("RGBA", img.size, (0, 0, 0, 0))
    d = ImageDraw.Draw(calque)
    d.ellipse(box, fill=(0, 0, 0, 70))
    calque = calque.filter(ImageFilter.GaussianBlur(18))
    img.alpha_composite(calque)


def bouteille(img, cx, bas, forme, verre, etiquette, millesime, echelle=1.0):
    larg, haut, epaule, col = [int(v * echelle) for v in FORMES[forme]]
    ombre(img, [cx - larg // 2 - 20, bas - 25, cx + larg // 2 + 20, bas + 25])
    d = ImageDraw.Draw(img)
    haut_corps = bas - haut
    haut_col = haut_corps - epaule - int(170 * echelle)
    # corps
    d.rounded_rectangle([cx - larg // 2, haut_corps, cx + larg // 2, bas], radius=int(28 * echelle), fill=verre)
    # épaule
    d.polygon([(cx - larg // 2, haut_corps + 2), (cx - col // 2, haut_corps - epaule),
               (cx + col // 2, haut_corps - epaule), (cx + larg // 2, haut_corps + 2)], fill=verre)
    if forme == "bordeaux":
        d.ellipse([cx - larg // 2, haut_corps - epaule // 2 - 10, cx + larg // 2, haut_corps + epaule], fill=verre)
    # col
    d.rectangle([cx - col // 2, haut_col, cx + col // 2, haut_corps - epaule + 4], fill=verre)
    # capsule
    capsule = DORE if forme in ("champagne", "flute") else BORDEAUX
    d.rounded_rectangle([cx - col // 2 - 4, haut_col - 6, cx + col // 2 + 4, haut_col + int(110 * echelle)],
                        radius=8, fill=capsule)
    # reflet
    d.rounded_rectangle([cx - larg // 2 + int(22 * echelle), haut_corps + 30, cx - larg // 2 + int(42 * echelle),
                         bas - 40], radius=10, fill=tuple(min(255, c + 45) for c in verre))
    # étiquette
    eh = int(190 * echelle)
    et = haut_corps + int(haut * 0.38)
    d.rectangle([cx - larg // 2 + 14, et, cx + larg // 2 - 14, et + eh], fill=CREME, outline=DORE, width=3)
    lignes = etiquette.split("\n")
    y = et + int(26 * echelle)
    f1 = police("georgiab.ttf", int(30 * echelle))
    f2 = police("georgia.ttf", int(22 * echelle))
    for i, ligne in enumerate(lignes):
        f = f1 if i == 0 else f2
        w = d.textlength(ligne, font=f)
        while w > larg - 44 and f.size > 12:
            f = police("georgiab.ttf" if i == 0 else "georgia.ttf", f.size - 2)
            w = d.textlength(ligne, font=f)
        d.text((cx - w / 2, y), ligne, font=f, fill=BORDEAUX if i == 0 else NOIR)
        y += f.size + int(14 * echelle)
    if millesime:
        f = police("georgiai.ttf", int(24 * echelle))
        w = d.textlength(millesime, font=f)
        d.text((cx - w / 2, et + eh - int(40 * echelle)), millesime, font=f, fill=DORE)


def verre_vin(img, cx, bas, couleur):
    d = ImageDraw.Draw(img)
    ombre(img, [cx - 80, bas - 14, cx + 80, bas + 14])
    d = ImageDraw.Draw(img)
    d.ellipse([cx - 75, bas - 14, cx + 75, bas + 8], outline=(200, 195, 188), width=4)
    d.line([cx, bas - 4, cx, bas - 170], fill=(200, 195, 188), width=6)
    d.chord([cx - 95, bas - 400, cx + 95, bas - 150], 0, 180, fill=couleur)
    d.arc([cx - 95, bas - 400, cx + 95, bas - 150], 180, 360, fill=(200, 195, 188), width=4)
    d.line([cx - 95, bas - 275, cx - 95, bas - 330], fill=(200, 195, 188), width=4)
    d.line([cx + 95, bas - 275, cx + 95, bas - 330], fill=(200, 195, 188), width=4)


def signature(img):
    d = ImageDraw.Draw(img)
    f = police("georgia.ttf", 26)
    t = "La Cave de Ben"
    d.text((1000 - d.textlength(t, font=f) - 40, 950), t, font=f, fill=DORE)


def visuel(nom, forme, type_vin, etiquette, millesime, vue="face"):
    img = Image.new("RGBA", (1000, 1000), CREME + (255,))
    fond(ImageDraw.Draw(img))
    verre = VERRES[type_vin]
    if vue == "face":
        bouteille(img, 500, 860, forme, verre, etiquette, millesime)
    elif vue == "verre":
        bouteille(img, 400, 860, forme, verre, etiquette, millesime, 0.9)
        vin = {"rouge": (120, 20, 40), "blanc": (230, 210, 130), "rose": (240, 160, 150), "bulles": (238, 218, 150)}
        verre_vin(img, 700, 860, vin[type_vin])
    elif vue == "etiquette":
        bouteille(img, 500, 840, forme, verre, etiquette, millesime, 1.9)
    signature(img)
    img.convert("RGB").save(os.path.join(SORTIE, nom + ".jpg"), quality=88)


def coffret(nom, nb):
    img = Image.new("RGBA", (1000, 1000), CREME + (255,))
    fond(ImageDraw.Draw(img))
    ombre(img, [170, 830, 830, 890])
    d = ImageDraw.Draw(img)
    d.rectangle([180, 430, 820, 860], fill=(150, 110, 70))
    d.rectangle([180, 430, 820, 470], fill=(125, 90, 55))
    for i in range(3):
        x = 270 + i * 230
        bouteille(img, x, 520, ["bordeaux", "bourgogne", "flute"][i],
                  [VERRES["rouge"], VERRES["blanc"], VERRES["rose"]][i], "", "", 0.55)
    d = ImageDraw.Draw(img)
    d.rectangle([180, 520, 820, 860], fill=(160, 120, 78))
    d.rectangle([330, 600, 670, 780], fill=CREME, outline=DORE, width=4)
    f = police("georgiab.ttf", 40)
    for j, t in enumerate(["Coffret", "découverte"]):
        w = d.textlength(t, font=f)
        d.text((500 - w / 2, 620 + j * 50), t, font=f, fill=BORDEAUX)
    f = police("georgiai.ttf", 30)
    t = nb
    d.text((500 - d.textlength(t, font=f) / 2, 730), t, font=f, fill=DORE)
    signature(img)
    img.convert("RGB").save(os.path.join(SORTIE, nom + ".jpg"), quality=88)


PRODUITS = [
    ("cotes-du-rhone", "bourgogne", "rouge", "Les Galets\nCôtes-du-Rhône", "2022"),
    ("bourgogne-pinot", "bourgogne", "rouge", "Clos des Marnes\nBourgogne", "2021"),
    ("bordeaux-sup", "bordeaux", "rouge", "Ch. Lestrade\nBordeaux Sup.", "2020"),
    ("saint-chinian", "bordeaux", "rouge", "Terre de Schiste\nSaint-Chinian", "2021"),
    ("morgon", "bourgogne", "rouge", "Côte du Py\nMorgon", "2022"),
    ("chablis", "bourgogne", "blanc", "Les Vaudésir\nChablis", "2022"),
    ("riesling", "flute", "blanc", "Rosenberg\nAlsace Riesling", "2022"),
    ("sancerre", "bourgogne", "blanc", "Les Caillottes\nSancerre", "2023"),
    ("provence-rose", "flute", "rose", "Sainte-Baume\nCôtes-de-Provence", "2023"),
    ("muscadet", "bourgogne", "blanc", "Sur Lie\nMuscadet", "2023"),
    ("champagne", "champagne", "bulles", "Delorme\nChampagne Brut", ""),
    ("cremant", "champagne", "bulles", "Fines Bulles\nCrémant de Loire", ""),
]

if __name__ == "__main__":
    for nom, forme, t, etiq, mill in PRODUITS:
        visuel(nom, forme, t, etiq, mill)
    # galeries
    for nom in ("bourgogne-pinot", "chablis", "champagne"):
        p = next(x for x in PRODUITS if x[0] == nom)
        visuel(nom + "-verre", p[1], p[2], p[3], p[4], "verre")
        visuel(nom + "-etiquette", p[1], p[2], p[3], p[4], "etiquette")
    coffret("coffret", "3, 6 ou 12 bouteilles")
    print("ok", len(os.listdir(SORTIE)), "images")
