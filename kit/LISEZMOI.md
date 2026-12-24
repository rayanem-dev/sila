# Kit commercial Sila pour la vitrine JawlaDev

Tout est généré depuis la **démonstration fictive** (aucun client réel, montants d'exemple). Adresse : `https://sila.jawladev.com/`, contact `sila@jawladev.com` (boîte à créer par le propriétaire). Aucun prix, aucun numéro de téléphone.

| Dossier | Contenu |
| --- | --- |
| `docs/` | manuel PDF, présentation PowerPoint, flyer A5 recto verso, dépliant A4 à deux plis, en FR / EN / AR |
| `emails/` | premier contact, direction, relance (HTML) et message court (texte), FR / EN / AR |
| `captures/` | captures de la démonstration (FR, EN, AR) et QR de l'adresse |
| `pitch.json` | accroche et thèmes pour la fiche |
| `src/` | textes (`textes.json`) et scripts |

Régénérer : application en local avec une base jetable installée, puis `node kit/src/generer.js http://127.0.0.1:8099/` et `python3 -I kit/src/presentation.py`.

À savoir : les textes arabes sont auto-relus, une relecture par un arabophone reste conseillée ; le kit ne présente que ce qui existe (pas de liaison Madar pour l'instant) ; les `.pptx` désignent la police Cairo (`fonts/`, licence OFL) sans l'embarquer.
