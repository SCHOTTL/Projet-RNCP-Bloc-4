"""
Génère un diagramme ERD (PNG) à partir des entités Doctrine du projet.
Usage : py -3 scripts/generate_erd.py
"""
from PIL import Image, ImageDraw, ImageFont
import os

# ── Configuration ─────────────────────────────────────────────────────────────
BOX_W    = 300
HEADER_H = 34
ROW_H    = 22
PAD      = 10
COL_GAP  = 60
ROW_GAP  = 80
MARGIN   = 50
OUTPUT   = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "erd_schema.png")

# Couleurs
C_CANVAS     = (240, 243, 248)
C_BORDER     = (90, 100, 120)
C_HEADER_BG  = (41, 98, 163)
C_HEADER_TXT = (255, 255, 255)
C_PK_BG      = (255, 248, 210)
C_FK_BG      = (220, 244, 220)
C_NORM_BG    = (255, 255, 255)
C_TEXT       = (30, 30, 50)
C_PK_BADGE   = (160, 110, 0)
C_FK_BADGE   = (0, 120, 60)
C_ARROW      = (60, 90, 190)
C_ARROW_NN   = (190, 60, 60)

# ── Entités (type, nom, type_sql) ─────────────────────────────────────────────
entities = {
    'User': [
        ('PK', 'id',                  'int'),
        ('',   'email',               'string(180)'),
        ('',   'roles',               'json'),
        ('',   'password',            'string'),
        ('',   'resetToken',          'string?'),
        ('',   'resetTokenExpiresAt', 'datetime?'),
        ('',   'createdAt',           'datetime'),
        ('',   'updatedAt',           'datetime'),
    ],
    'JwtBlocklist': [
        ('PK', 'id',        'int'),
        ('',   'token',     'string(64) UNIQUE'),
        ('',   'createdAt', 'datetime'),
    ],
    'Client': [
        ('PK', 'id',             'int'),
        ('',   'name',           'string'),
        ('',   'type',           'string'),
        ('',   'SIREN_SIRET',    'string?'),
        ('',   'representative', 'string'),
        ('',   'job',            'string'),
        ('',   'email',          'string'),
        ('',   'phone',          'string'),
        ('',   'address',        'string'),
        ('',   'postal_code',    'int'),
        ('',   'city',           'string'),
    ],
    'Formateur': [
        ('PK', 'id',          'int'),
        ('',   'firstname',   'string'),
        ('',   'lastname',    'string'),
        ('',   'email',       'string'),
        ('',   'phone',       'string'),
        ('',   'type',        'string'),
        ('',   'SIREN_SIRET', 'string'),
        ('',   'CV',          'string?'),
        ('',   'insurance',   'string?'),
        ('',   'legal_infos', 'string'),
        ('',   'nda',         'string'),
    ],
    'Formation': [
        ('PK', 'id',                    'int'),
        ('',   'name',                  'string'),
        ('',   'global_objective',      'string'),
        ('',   'educational_objective', 'text'),
        ('',   'program',               'text'),
        ('',   'duration',              'int'),
        ('',   'prerequisites',         'string'),
        ('',   'participants',          'int'),
        ('FK', 'trainer_id',            'Formateur'),
        ('',   'status',                'boolean'),
        ('',   'public_vise',           'string'),
        ('',   'rythm',                 'string'),
        ('',   'place',                 'string'),
        ('',   'price',                 'int'),
        ('',   'horaires',              'string'),
        ('',   'min_participants',      'int'),
        ('',   'contact',               'string'),
        ('',   'training_program_file', 'string'),
        ('',   'createdAt',             'datetime'),
        ('',   'updatedAt',             'datetime'),
    ],
    'Convention': [
        ('PK', 'id',              'int'),
        ('FK', 'client_id',       'Client'),
        ('FK', 'formation_id',    'Formation'),
        ('',   'rythm',           'string'),
        ('',   'participants',    'int'),
        ('',   'sessions',        'int'),
        ('',   'convention_file', 'string?'),
        ('',   'createdAt',       'datetime'),
        ('',   'updatedAt',       'datetime'),
    ],
    'Participant': [
        ('PK', 'id',    'int'),
        ('',   'name',  'string'),
        ('',   'email', 'string'),
        ('',   'job',   'string'),
    ],
    'Seance': [
        ('PK', 'id',            'int'),
        ('FK', 'convention_id', 'Convention'),
        ('',   'date',          'date'),
    ],
}

# ── Disposition (colonne, ligne) ──────────────────────────────────────────────
layout = {
    'Formateur':    (0, 0),
    'Formation':    (1, 0),
    'Convention':   (2, 0),
    'Seance':       (3, 0),
    'User':         (0, 1),
    'Client':       (1, 1),
    'Participant':  (2, 1),
    'JwtBlocklist': (3, 1),
}

# Relations (source, cible, cardinalité, label)
relationships = [
    ('Formation',   'Formateur',  'N:1', 'trainer'),
    ('Convention',  'Client',     'N:1', 'client'),
    ('Convention',  'Formation',  'N:1', 'formation'),
    ('Seance',      'Convention', 'N:1', 'contract'),
    ('Participant', 'Convention', 'N:N', 'conventions'),
]

# ── Géométrie ─────────────────────────────────────────────────────────────────
def box_height(name):
    return HEADER_H + len(entities[name]) * ROW_H + PAD

COLS  = max(c for c, _ in layout.values()) + 1
ROWS  = max(r for _, r in layout.values()) + 1

col_x = [MARGIN + c * (BOX_W + COL_GAP) for c in range(COLS)]
row_h = [max(box_height(n) for n, (c, r) in layout.items() if r == row) for row in range(ROWS)]
row_y = [MARGIN + 30]
for i in range(1, ROWS):
    row_y.append(row_y[-1] + row_h[i - 1] + ROW_GAP)

canvas_w = MARGIN + COLS * BOX_W + (COLS - 1) * COL_GAP + MARGIN
canvas_h = row_y[-1] + row_h[-1] + MARGIN + 80  # +80 pour la légende

def entity_rect(name):
    col, row = layout[name]
    x = col_x[col]
    y = row_y[row]
    return (x, y, x + BOX_W, y + box_height(name))

# ── Police ────────────────────────────────────────────────────────────────────
def load_font(size, bold=False):
    candidates = (
        ["C:/Windows/Fonts/arialbd.ttf", "C:/Windows/Fonts/calibrib.ttf"]
        if bold else
        ["C:/Windows/Fonts/arial.ttf", "C:/Windows/Fonts/calibri.ttf", "C:/Windows/Fonts/verdana.ttf"]
    )
    for p in candidates:
        if os.path.exists(p):
            return ImageFont.truetype(p, size)
    return ImageFont.load_default()

font_title  = load_font(16, bold=True)
font_header = load_font(13, bold=True)
font_field  = load_font(11)
font_badge  = load_font(10, bold=True)
font_small  = load_font(10)

# ── Dessin ────────────────────────────────────────────────────────────────────
img  = Image.new("RGB", (canvas_w, canvas_h), C_CANVAS)
draw = ImageDraw.Draw(img)

# Titre
draw.text((canvas_w // 2, 28), "Schéma de données — Projet RNCP",
          fill=(30, 30, 80), font=font_title, anchor="mm")

# ── Dessin des entités ────────────────────────────────────────────────────────
def draw_entity(name):
    x0, y0, x1, _ = entity_rect(name)
    fields  = entities[name]
    total_h = box_height(name)

    # Ombre portée
    draw.rectangle([x0 + 5, y0 + 5, x1 + 5, y0 + total_h + 5], fill=(190, 196, 215))

    # Header
    draw.rectangle([x0, y0, x1, y0 + HEADER_H], fill=C_HEADER_BG)
    draw.text(((x0 + x1) // 2, y0 + HEADER_H // 2), name,
              fill=C_HEADER_TXT, font=font_header, anchor="mm")

    # Champs
    for i, (ftype, fname, fsql) in enumerate(fields):
        fy  = y0 + HEADER_H + i * ROW_H
        bg  = C_PK_BG if ftype == 'PK' else (C_FK_BG if ftype == 'FK' else C_NORM_BG)
        draw.rectangle([x0, fy, x1, fy + ROW_H], fill=bg, outline=C_BORDER, width=1)

        if ftype in ('PK', 'FK'):
            badge_col = C_PK_BADGE if ftype == 'PK' else C_FK_BADGE
            draw.text((x0 + 5, fy + ROW_H // 2), ftype, fill=badge_col,
                      font=font_badge, anchor="lm")
            field_x = x0 + 32
        else:
            field_x = x0 + 10

        draw.text((field_x, fy + ROW_H // 2), fname,
                  fill=C_TEXT, font=font_field, anchor="lm")
        draw.text((x1 - 6, fy + ROW_H // 2), fsql,
                  fill=(110, 110, 140), font=font_small, anchor="rm")

    # Bordure
    draw.rectangle([x0, y0, x1, y0 + total_h], outline=C_BORDER, width=2)

for name in entities:
    draw_entity(name)

# ── Dessin des relations ──────────────────────────────────────────────────────
def get_col(n): return layout[n][0]
def get_row(n): return layout[n][1]

def center(name):
    x0, y0, x1, y1 = entity_rect(name)
    return ((x0 + x1) // 2, (y0 + y1) // 2)

def edge(name, side):
    x0, y0, x1, y1 = entity_rect(name)
    cx = (x0 + x1) // 2
    cy = (y0 + y1) // 2
    return {'left': (x0, cy), 'right': (x1, cy),
            'top': (cx, y0), 'bottom': (cx, y1)}[side]

def draw_arrow(p1, p2, color, label=""):
    draw.line([p1, p2], fill=color, width=2)
    dx, dy = p2[0] - p1[0], p2[1] - p1[1]
    length = (dx**2 + dy**2) ** 0.5 or 1
    ux, uy = dx / length, dy / length
    px, py = -uy, ux
    tip = p2
    b1 = (int(tip[0] - ux * 12 + px * 5), int(tip[1] - uy * 12 + py * 5))
    b2 = (int(tip[0] - ux * 12 - px * 5), int(tip[1] - uy * 12 - py * 5))
    draw.polygon([tip, b1, b2], fill=color)
    if label:
        mx = (p1[0] + p2[0]) // 2
        my = (p1[1] + p2[1]) // 2 - 10
        draw.text((mx, my), label, fill=color, font=font_badge, anchor="mm")

for src, dst, card, lbl in relationships:
    sc, sr = get_col(src), get_row(src)
    dc, dr = get_col(dst), get_row(dst)
    color  = C_ARROW_NN if card == 'N:N' else C_ARROW

    if sr == dr:  # même ligne
        p1 = edge(src, 'left' if sc > dc else 'right')
        p2 = edge(dst, 'right' if sc > dc else 'left')
    elif sc == dc:  # même colonne
        p1 = edge(src, 'top' if sr > dr else 'bottom')
        p2 = edge(dst, 'bottom' if sr > dr else 'top')
    else:  # diagonale → coude
        if sc > dc:
            p1 = edge(src, 'left')
            p2 = edge(dst, 'right')
        else:
            p1 = edge(src, 'right')
            p2 = edge(dst, 'left')

    draw_arrow(p1, p2, color, f"{card} {lbl}")

# ── Légende ───────────────────────────────────────────────────────────────────
lx = MARGIN
ly = row_y[-1] + row_h[-1] + 20
draw.rectangle([lx, ly, lx + 240, ly + 60], fill=(255, 255, 255), outline=C_BORDER, width=1)
draw.text((lx + 8, ly + 8), "Légende", fill=C_TEXT, font=font_badge)
draw.rectangle([lx + 8,  ly + 22, lx + 30, ly + 34], fill=C_PK_BG, outline=C_BORDER, width=1)
draw.text((lx + 36, ly + 28), "PK — Clé primaire",  fill=C_TEXT, font=font_field, anchor="lm")
draw.rectangle([lx + 8,  ly + 38, lx + 30, ly + 50], fill=C_FK_BG, outline=C_BORDER, width=1)
draw.text((lx + 36, ly + 44), "FK — Clé étrangère", fill=C_TEXT, font=font_field, anchor="lm")
draw.line([(lx + 140, ly + 28), (lx + 165, ly + 28)], fill=C_ARROW,    width=2)
draw.text((lx + 170, ly + 28), "N:1", fill=C_ARROW,    font=font_field, anchor="lm")
draw.line([(lx + 140, ly + 44), (lx + 165, ly + 44)], fill=C_ARROW_NN, width=2)
draw.text((lx + 170, ly + 44), "N:N", fill=C_ARROW_NN, font=font_field, anchor="lm")

# ── Sauvegarde ────────────────────────────────────────────────────────────────
out = os.path.abspath(OUTPUT)
img.save(out, "PNG", dpi=(150, 150))
print(f"[OK] Diagramme généré : {out}")
print(f"     Dimensions : {canvas_w} x {canvas_h} px")
