# Présentations PowerPoint FR / EN / AR (arabe de droite à gauche). Usage : python3 -I kit/src/presentation.py (après generer.js).
import json, os
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN
from pptx.oxml.ns import qn

KIT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
T = json.load(open(os.path.join(KIT, 'src', 'textes.json'), encoding='utf-8'))
BLEU, BLANC, NOIR = RGBColor(0x0A, 0x5C, 0x8F), RGBColor(255, 255, 255), RGBColor(0x10, 0x22, 0x2E)

def texte(d, x, y, w, h, lignes, taille, l, couleur=NOIR, gras=False):
    tf = d.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h)).text_frame
    tf.word_wrap = True
    for i, s in enumerate(lignes):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.space_after = Pt(8)
        r = p.add_run(); r.text = s
        r.font.size = Pt(taille); r.font.color.rgb = couleur; r.font.bold = gras
        if l == 'ar':
            p.alignment = PP_ALIGN.RIGHT
            p._p.get_or_add_pPr().set('rtl', '1')
            rp = r._r.get_or_add_rPr(); rp.set('lang', 'ar-DZ')
            cs = rp.makeelement(qn('a:cs'), {'typeface': 'Cairo'}); rp.append(cs)

def diapo(pr, fond=None):
    d = pr.slides.add_slide(pr.slide_layouts[6])
    if fond:
        d.background.fill.solid(); d.background.fill.fore_color.rgb = fond
    return d

for l in ('fr', 'en', 'ar'):
    x, ar = T[l], l == 'ar'
    pr = Presentation(); pr.slide_width, pr.slide_height = Inches(13.333), Inches(7.5)
    nom = 'صلة' if ar else 'Sila'
    d = diapo(pr, BLEU)
    texte(d, 1, 1.8, 11.3, 1.2, [nom], 60, l, BLANC, True)
    texte(d, 1, 3.3, 11.3, 1, [x['accroche']], 32, l, BLANC)
    texte(d, 1, 4.7, 11.3, 1.6, [x['intro']], 18, l, BLANC)
    for cle, titre, points in x['themes']:
        d = diapo(pr)
        texte(d, 0.6, 0.4, 12.1, 0.9, [titre], 34, l, BLEU, True)
        texte(d, 8.4 if not ar else 0.6, 1.7, 4.3, 5.2, points, 18, l)
        d.shapes.add_picture(os.path.join(KIT, 'captures', f'{cle}-{l}.png'), Inches(0.6 if not ar else 5.2), Inches(1.7), width=Inches(7.5))
    d = diapo(pr)
    texte(d, 0.6, 0.4, 12.1, 0.9, [x['etapes_t']], 34, l, BLEU, True)
    texte(d, 0.6, 1.6, 12.1, 5.4, [f'{i + 1}. {t}' for i, (_, t, _) in enumerate(x['etapes'])], 22, l)
    d = diapo(pr, BLEU)
    texte(d, 1, 1.6, 11.3, 1, [x['eval']], 40, l, BLANC, True)
    texte(d, 1, 3.2, 11.3, 2.5, [T['essai'], T['adresse'], T['contact'], 'JawlaDev'], 22, l, BLANC)
    pr.save(os.path.join(KIT, 'docs', f'Sila-presentation-{l}.pptx'))
    print(f'Sila-presentation-{l}.pptx')
