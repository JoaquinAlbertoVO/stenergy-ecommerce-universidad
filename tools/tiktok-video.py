"""Genera un video vertical (1080x1920, 30 fps, ~16 s, sin audio) para el TikTok de ST Store.

Uso:  python tools/tiktok-video.py [salida.mp4]
Requiere: Pillow e imageio-ffmpeg (pip install pillow imageio-ffmpeg).

Escenas: logo → 4 productos (foto, precio con IGV, stock) → llamado a la acción con el enlace corto.
Solo usa fotos con licencia libre (ver sample-data/imagenes/CREDITOS.md). La música se agrega en la app de TikTok.
"""
import math
import os
import subprocess
import sys

import imageio_ffmpeg
from PIL import Image, ImageDraw, ImageFilter, ImageFont

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = sys.argv[1] if len(sys.argv) > 1 else os.path.join(ROOT, 'docs', 'redes', 'tiktok-st-store-1.mp4')
W, H, FPS = 1080, 1920, 30

NAVY, NAVY_2, INK, YELLOW, WHITE, MUTED, OK = (0, 36, 126), (11, 59, 166), (10, 22, 64), (255, 196, 33), (255, 255, 255), (93, 103, 134), (21, 128, 61)
FONTS = 'C:/Windows/Fonts/'


def font(name, size):
    return ImageFont.truetype(FONTS + name, size)


F_TITLE = font('segoeuib.ttf', 84)
F_BIG = font('segoeuib.ttf', 112)
F_H = font('segoeuib.ttf', 60)
F_TXT = font('segoeui.ttf', 44)
F_SMALL = font('segoeui.ttf', 34)
F_PRICE = font('segoeuib.ttf', 96)

PRODUCTS = [  # (SKU, nombre corto, precio, stock, etiqueta)
    ('JSO-002', 'Panel solar\nmonocristalino 550 W', 'S/ 720.00', 40, 'Energía solar'),
    ('JSO-004', 'Inversor solar on-grid\ntrifásico 4 kW', 'S/ 3,890.00', 12, 'Energía solar'),
    ('JSO-003', 'UPS online doble\nconversión 10 kVA', 'S/ 8,950.00', 6, 'Respaldo eléctrico'),
    ('MAY-001', 'Multímetro digital\nTrue RMS Fluke 87V', 'S/ 1,850.00', 15, 'Medición'),
]
LINK = 'ststore.mrmendz.com.pe/tiktok'

INTRO, PER, OUTRO = 2.6, 2.6, 3.6
DURATION = INTRO + PER * len(PRODUCTS) + OUTRO


def ease(t):  # easeOutCubic, t en 0..1
    t = max(0.0, min(1.0, t))
    return 1 - (1 - t) ** 3


def fade(t, start, length=0.35):
    return ease((t - start) / length)


def background():
    bg = Image.new('RGB', (W, H), NAVY)
    d = ImageDraw.Draw(bg)
    for y in range(H):  # degradado vertical
        k = y / H
        d.line([(0, y), (W, y)], fill=tuple(int(INK[i] * (1 - k) + NAVY_2[i] * k) for i in range(3)))
    # trazos tipo circuito, discretos
    for i, y in enumerate((300, 340, 1700, 1740)):
        x0 = 0 if i % 2 == 0 else W
        x1 = 260 if i % 2 == 0 else W - 260
        d.line([(x0, y), (x1, y), (x1 + (60 if i % 2 == 0 else -60), y + 60)], fill=(255, 196, 33, 0), width=4)
        d.ellipse([x1 + (60 if i % 2 == 0 else -60) - 10, y + 50, x1 + (60 if i % 2 == 0 else -60) + 10, y + 70], outline=YELLOW, width=4)
    return bg


BG = background()
LOGO = Image.open(os.path.join(ROOT, 'docs', 'logo', 'st-store-icono.png')).convert('RGBA')
LOGO = LOGO.crop(LOGO.getbbox())
PHOTOS = {}
for sku, *_ in PRODUCTS:
    im = Image.open(os.path.join(ROOT, 'sample-data', 'imagenes', sku + '.jpg')).convert('RGB')
    im.thumbnail((760, 760), Image.LANCZOS)
    PHOTOS[sku] = im


def paste_alpha(base, img, xy, alpha):
    if alpha <= 0:
        return
    img = img.convert('RGBA')
    if alpha < 1:
        a = img.split()[3].point(lambda v: int(v * alpha))
        img.putalpha(a)
    base.paste(img, xy, img)


def text_layer(text, fnt, fill, anchor_xy, align='center', spacing=10):
    layer = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    d.multiline_text(anchor_xy, text, font=fnt, fill=fill, anchor='ma', align=align, spacing=spacing)
    return layer


def draw_text(frame, text, fnt, fill, xy, alpha=1.0, dy=0):
    if alpha <= 0:
        return
    layer = text_layer(text, fnt, fill + (255,), (xy[0], xy[1] + dy))
    if alpha < 1:
        layer.putalpha(layer.split()[3].point(lambda v: int(v * alpha)))
    frame.alpha_composite(layer)


def pill(frame, text, fnt, fg, bg, cx, y, alpha=1.0):
    if alpha <= 0:
        return
    d0 = ImageDraw.Draw(frame)
    tw = d0.textlength(text, font=fnt)
    pad_x, h = 34, fnt.size + 30
    layer = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    d.rounded_rectangle([cx - tw / 2 - pad_x, y, cx + tw / 2 + pad_x, y + h], radius=h / 2, fill=bg + (255,))
    d.text((cx, y + h / 2), text, font=fnt, fill=fg + (255,), anchor='mm')
    if alpha < 1:
        layer.putalpha(layer.split()[3].point(lambda v: int(v * alpha)))
    frame.alpha_composite(layer)


def scene_intro(t):
    f = BG.convert('RGBA')
    s = 0.6 + 0.4 * ease(t / 0.8)
    size = int(520 * s)
    logo = LOGO.resize((size, int(LOGO.height * size / LOGO.width)), Image.LANCZOS)
    paste_alpha(f, logo, ((W - logo.width) // 2, 560 - logo.height // 2 + 140), fade(t, 0, 0.6))
    draw_text(f, 'ST STORE', F_BIG, WHITE, (W // 2, 1000), fade(t, 0.5), dy=int(30 * (1 - fade(t, 0.5))))
    draw_text(f, 'Equipos de ingeniería eléctrica\ncon stock real', F_TXT, (201, 209, 234), (W // 2, 1150), fade(t, 0.9))
    return f


def scene_product(t, i):
    sku, name, price, stock, tag = PRODUCTS[i]
    f = BG.convert('RGBA')
    # tarjeta blanca que entra desde abajo
    k = fade(t, 0, 0.5)
    top = int(260 + 140 * (1 - k))
    card = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(card)
    d.rounded_rectangle([90, top, W - 90, top + 900], radius=48, fill=WHITE + (255,))
    shadow = card.filter(ImageFilter.GaussianBlur(24))
    shadow.putalpha(shadow.split()[3].point(lambda v: int(v * 0.35 * k)))
    f.alpha_composite(shadow, (0, 18))
    card.putalpha(card.split()[3].point(lambda v: int(v * k)))
    f.alpha_composite(card)
    # foto con un leve zoom (efecto Ken Burns)
    ph = PHOTOS[sku]
    z = 1.0 + 0.06 * (t / PER)
    ph2 = ph.resize((int(ph.width * z), int(ph.height * z)), Image.LANCZOS)
    box = (W - 2 * 130, 780)
    ph2 = ph2.crop(((ph2.width - min(ph2.width, box[0])) // 2, (ph2.height - min(ph2.height, box[1])) // 2,
                    (ph2.width + min(ph2.width, box[0])) // 2, (ph2.height + min(ph2.height, box[1])) // 2))
    paste_alpha(f, ph2, ((W - ph2.width) // 2, top + 60 + (780 - ph2.height) // 2), k)
    pill(f, tag.upper(), F_SMALL, NAVY, YELLOW, W // 2, 150, fade(t, 0.2))
    draw_text(f, name, F_H, WHITE, (W // 2, 1200), fade(t, 0.35), dy=int(24 * (1 - fade(t, 0.35))))
    draw_text(f, price, F_PRICE, YELLOW, (W // 2, 1370), fade(t, 0.6))
    draw_text(f, 'IGV incluido', F_SMALL, (201, 209, 234), (W // 2, 1500), fade(t, 0.6))
    pill(f, f'{stock} unidades en stock', F_SMALL, WHITE, OK, W // 2, 1575, fade(t, 0.8))
    return f


def scene_outro(t):
    f = BG.convert('RGBA')
    logo = LOGO.resize((300, int(LOGO.height * 300 / LOGO.width)), Image.LANCZOS)
    paste_alpha(f, logo, ((W - 300) // 2, 360), fade(t, 0))
    draw_text(f, 'Compra con\nstock real', F_TITLE, WHITE, (W // 2, 760), fade(t, 0.2), dy=int(30 * (1 - fade(t, 0.2))))
    draw_text(f, 'Boleta o factura · Envíos a todo el Perú', F_SMALL, (201, 209, 234), (W // 2, 1000), fade(t, 0.5))
    pulse = 1 + 0.04 * math.sin(max(0, t - 0.8) * 5)
    fnt = font('segoeuib.ttf', int(54 * pulse))
    pill(f, LINK, fnt, NAVY, YELLOW, W // 2, 1110, fade(t, 0.8))
    draw_text(f, 'Enlace en nuestro perfil', F_TXT, WHITE, (W // 2, 1240), fade(t, 1.1))
    draw_text(f, 'Proyecto universitario · tienda de demostración', F_SMALL, (150, 162, 200), (W // 2, 1420), fade(t, 1.3))
    return f


def frame_at(sec):
    if sec < INTRO:
        return scene_intro(sec)
    sec -= INTRO
    if sec < PER * len(PRODUCTS):
        return scene_product(sec % PER, int(sec // PER))
    return scene_outro(sec - PER * len(PRODUCTS))


def main():
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    cmd = [imageio_ffmpeg.get_ffmpeg_exe(), '-y', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(FPS), '-i', '-',
           '-c:v', 'libx264', '-preset', 'medium', '-crf', '20', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', OUT]
    proc = subprocess.Popen(cmd, stdin=subprocess.PIPE, stderr=subprocess.DEVNULL)
    total = int(DURATION * FPS)
    for n in range(total):
        proc.stdin.write(frame_at(n / FPS).convert('RGB').tobytes())
    proc.stdin.close()
    proc.wait()
    print(f'Listo: {OUT} ({total} cuadros, {DURATION:.1f} s, {os.path.getsize(OUT) / 1e6:.1f} MB)')


if __name__ == '__main__':
    if len(sys.argv) > 2 and sys.argv[2] == '--cuadros':  # vista previa de algunos cuadros (PNG) para revisar
        for s in (1.5, INTRO + 1.5, INTRO + PER * 2 + 1.5, DURATION - 0.5):
            frame_at(s).convert('RGB').save(OUT.replace('.mp4', f'-{s:.1f}s.png'))
    else:
        main()
