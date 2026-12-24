// Parcours complet : node tests/parcours.js (MySQL local ; base VIDE désignée par SILA_CONFIG). Données fictives.
const { chromium } = require('playwright');
const { spawn } = require('child_process');
const fs = require('fs'), path = require('path'), assert = require('assert'), crypto = require('crypto');
const racine = path.join(__dirname, '..'), BASE = 'http://127.0.0.1:8099/';
const captures = process.env.CAPTURES || '';

(async () => {
  const srv = spawn('php', ['-S', '127.0.0.1:8099', '-t', path.join(racine, 'public')], { env: process.env, stdio: process.env.LOGS ? ['ignore', 'ignore', 'inherit'] : 'ignore' });
  await new Promise(r => setTimeout(r, 800));
  const nav = await chromium.launch();
  const erreurs = [], chevauchements = [], debords = [];
  let pagesVues = 0;
  async function personne() {
    const ctx = await nav.newContext({ viewport: { width: 390, height: 844 } });
    const p = await ctx.newPage();
    p.on('pageerror', e => erreurs.push(p.url() + ' ' + e.message));
    p.on('console', m => { if (m.type() === 'error' && !/status of 40[34]/.test(m.text())) erreurs.push(p.url() + ' ' + m.text()); });
    p.on('response', r => { if (r.status() >= 500) erreurs.push(r.status() + ' ' + r.url()); });
    return p;
  }
  const aller = (p, q) => p.goto(BASE + 'index.php?' + q);
  const envoyer = (p, sel) => Promise.all([p.waitForNavigation(), p.click(sel)]);
  async function connexion(p, societe, ident, mdp) {
    await aller(p, 'p=login');
    await p.fill('[name=societe]', societe); await p.fill('[name=identifiant]', ident); await p.fill('[name=mdp]', mdp);
    await envoyer(p, 'main form button');
  }
  const texte = p => p.innerText('main');
  const MDP = 'motdepasse-test';

  try {
    // Installation et société
    const ed = await personne();
    await ed.goto(BASE + 'install.php');
    await ed.fill('[name=cle]', 'cle-de-test-0123456789'); await ed.fill('[name=identifiant]', 'editeur'); await ed.fill('[name=mdp]', MDP);
    await envoyer(ed, 'main button');
    assert.strictEqual((await ed.goto(BASE + 'install.php')).status(), 403, 'seconde installation refusée');
    await connexion(ed, '', 'editeur', MDP);
    for (const [code, nom, g] of [['demo-a', 'Grossiste exemple A', 'gerant-a'], ['demo-b', 'Grossiste exemple B', 'gerant-b']]) {
      await ed.fill('[name=nom]', nom); await ed.fill('[name=code]', code); await ed.fill('[name=identifiant]', g); await ed.fill('[name=mdp]', MDP);
      await envoyer(ed, 'main form.grille button');
    }

    // Gérant : utilisateurs, réglages, catalogue, tarif, détaillants
    const g = await personne();
    await connexion(g, 'demo-a', 'gerant-a', MDP);
    for (const [ident, nom, role] of [['com1', 'Commercial exemple 1', 'commercial'], ['com2', 'Commercial exemple 2', 'commercial'], ['dep', 'Dépôt exemple', 'depot'], ['cpt', 'Comptable exemple', 'comptable'], ['prp', 'Préparateur exemple', 'preparateur']]) {
      await aller(g, 'p=utilisateurs');
      await g.fill('[name=nom]', nom); await g.fill('[name=identifiant]', ident); await g.selectOption('[name=role]', role); await g.fill('[name=mdp]', MDP);
      await envoyer(g, 'main form.grille button');
    }
    await aller(g, 'p=reglages'); await g.fill('[name=remise_max]', '5'); await envoyer(g, 'main form button');
    for (const [ref, des] of [['ART-1', 'Article exemple 1'], ['ART-2', 'Article <b>exemple</b> 2'], ['ART-3', 'Article sans prix']]) {
      await aller(g, 'p=catalogue');
      await g.fill('[name=reference]', ref); await g.fill('[name=designation]', des); await g.fill('[name=unite]', 'carton'); await g.fill('[name=coefficient]', '12');
      await envoyer(g, 'main form.grille button');
    }
    await aller(g, 'p=tarifs'); await g.fill('[name=nom]', 'Détail'); await envoyer(g, 'main form.grille button');
    // Valeurs de test uniquement, pour vérifier le calcul exact (3 × 10,10 = 30,30).
    await g.fill('[name="prix[1]"]', '10,10'); await g.fill('[name="prix[2]"]', '0.20'); await envoyer(g, 'main form.bloc:not(.grille) button');
    for (const [nom, com] of [['Détaillant exemple A', 'Commercial exemple 1'], ['Détaillant exemple B', 'Commercial exemple 2']]) {
      await aller(g, 'p=detaillants'); await g.fill('[name=nom]', nom); await envoyer(g, 'main form.grille button');
      await g.selectOption('[name=tarif_id]', { label: 'Détail' }); await g.selectOption('[name=commercial_id]', { label: com }); await envoyer(g, 'main form.grille button');
    }
    await aller(g, 'p=detaillant&id=1'); await envoyer(g, 'button[value=lien]');
    const code = (await g.innerText('.flash strong')).trim();
    const lien = await g.innerText('#qr .lien');
    assert.match(code, /^\d{6}$/); assert.strictEqual(await g.locator('#qr svg').count(), 1, 'QR affiché');

    // Commercial : commande avec remise ; plafond ; détaillant d'un autre interdit
    const c = await personne();
    await connexion(c, 'demo-a', 'com1', MDP);
    await aller(c, 'p=nouvelle&d=2');
    assert.ok(!(await texte(c)).includes('Détaillant exemple B'), 'le commercial ne sert que ses détaillants');
    await aller(c, 'p=nouvelle&d=1');
    assert.ok(!(await texte(c)).includes('Article sans prix'));
    await c.fill('[name="q[1]"]', '3'); await c.fill('[name="r[1]"]', '6'); await envoyer(c, 'main form button');
    assert.ok((await c.locator('.flash.err').count()) === 1, 'remise au-dessus du plafond refusée');
    await c.fill('[name="r[1]"]', ''); await envoyer(c, 'main form button');
    assert.ok((await texte(c)).includes('30,30'), 'total exact');
    assert.strictEqual(await c.locator('button[value=validee]').count(), 0, 'le commercial ne valide pas');
    assert.strictEqual((await aller(c, 'p=catalogue')).status(), 403);

    // Détaillant : lien + code, mauvais code refusé, commande
    const d = await personne();
    await d.goto(lien);
    await d.fill('[name=code]', code === '000000' ? '111111' : '000000'); await envoyer(d, 'main button');
    assert.ok((await d.locator('.flash.err').count()) === 1);
    await d.fill('[name=code]', code); await envoyer(d, 'main button');
    await aller(d, 'p=nouvelle&d=2');   // le paramètre est ignoré pour un détaillant
    assert.ok((await texte(d)).includes('Détaillant exemple A'));
    assert.strictEqual(await d.locator('[name="r[1]"]').count(), 0, 'pas de remise côté détaillant');
    await d.fill('[name="q[2]"]', '5'); await envoyer(d, 'main form button');
    assert.ok((await texte(d)).includes('1,00'));
    assert.strictEqual((await aller(d, 'p=detaillants')).status(), 403);

    // Le prix reste figé après changement de tarif ; le gérant valide
    await aller(g, 'p=tarifs'); await g.fill('[name="prix[1]"]', '99'); await envoyer(g, 'main form.bloc:not(.grille) button');
    await aller(g, 'p=commande&id=1');
    assert.ok((await texte(g)).includes('30,30'), 'prix figé');
    await envoyer(g, 'button[value=validee]');
    await aller(c, 'p=commande&id=1'); assert.strictEqual(await c.locator('button[name=vers]').count(), 0);
    // Stock : réception, réservation, préparation, expédition, livraison partielle, casse, inventaire
    const depot = await personne(); await connexion(depot, 'demo-a', 'dep', MDP);
    const prp = await personne(); await connexion(prp, 'demo-a', 'prp', MDP);
    const etat = async () => { await aller(depot, 'p=stock'); return depot.locator('main .bloc').first().locator('.ligne', { hasText: 'Article exemple 1' }).innerText(); };
    assert.match(await etat(), /En stock 0 · Réservé 3 · Disponible -3/);
    await aller(depot, 'p=receptions'); await depot.fill('[name="q[1]"]', '2'); await envoyer(depot, 'main form.bloc button');
    await aller(prp, 'p=preparation&id=1');
    assert.ok(!(await texte(prp)).includes('DA'), 'le préparateur ne voit pas les prix');
    await prp.fill('input[name^="q["]', '4'); await envoyer(prp, 'button[value=preparer]');
    assert.strictEqual(await prp.locator('.flash.err').count(), 1, 'pas plus que commandé');
    await prp.fill('input[name^="q["]', '3'); await envoyer(prp, 'button[value=preparer]');
    await envoyer(prp, 'button[value=expedier]');
    assert.strictEqual(await prp.locator('.flash.err').count(), 1, 'stock insuffisant : pas d’expédition');
    await aller(depot, 'p=receptions'); await depot.fill('[name="q[1]"]', '8'); await envoyer(depot, 'main form.bloc button');
    await aller(prp, 'p=preparation&id=1'); await envoyer(prp, 'button[value=expedier]');
    assert.match(await etat(), /En stock 7 · Réservé 0 · Disponible 7/);
    assert.ok(!(await aller(prp, 'p=bon&id=1'), await texte(prp)).includes('DA'));
    assert.strictEqual(await prp.locator('input[name^="q["]').count(), 0, 'le préparateur ne confirme pas la livraison');
    assert.strictEqual((await aller(prp, 'p=commandes')).status(), 403);
    await aller(depot, 'p=bon&id=1'); await depot.fill('input[name^="q["]', '2'); await depot.fill('[name=receptionnaire]', 'Personne exemple'); await envoyer(depot, 'main form button');
    assert.match(await etat(), /En stock 8 ·/, 'le non-livré revient en stock');
    await aller(c, 'p=commande&id=1'); assert.ok((await texte(c)).includes('Livrée partiellement'));
    await aller(d, 'p=bon&id=1'); assert.ok((await texte(d)).includes('BL-0001'), 'le détaillant voit son bon');
    await aller(depot, 'p=stock'); await depot.fill('[name=quantite]', '999'); await depot.selectOption('[name=article]', '1'); await depot.fill('[name=motif]', 'test'); await envoyer(depot, 'main form.grille button');
    assert.strictEqual(await depot.locator('.flash.err').count(), 1, 'casse supérieure au stock refusée');
    await depot.selectOption('[name=article]', '1'); await depot.fill('[name=quantite]', '1'); await depot.fill('[name=motif]', 'carton abîmé'); await envoyer(depot, 'main form.grille button');
    await aller(depot, 'p=inventaire'); await depot.fill('[name="q[1]"]', '5,5'); await envoyer(depot, 'main form.bloc button');
    assert.match(await etat(), /En stock 5\.5 ·/);
    await aller(g, 'p=commande&id=2'); await envoyer(g, 'button[value=validee]');   // reste à préparer
    await aller(c, 'p=nouvelle&d=1'); await c.fill('[name="q[1]"]', '1'); await envoyer(c, 'main form button');
    await aller(g, 'p=commande&id=3'); await envoyer(g, 'button[value=validee]');
    await aller(prp, 'p=preparation&id=3'); await prp.fill('input[name^="q["]', '1'); await envoyer(prp, 'button[value=preparer]');
    await envoyer(prp, 'button[value=expedier]');
    assert.strictEqual((await aller(d, 'p=stock')).status(), 403);

    // Format Jard : l'export redonne le stock, l'import ne prend aucun prix
    const exp = await (await g.request.get(BASE + 'index.php?p=echanges&export=json')).json();
    assert.strictEqual(exp.format, 'jard.inventaire'); assert.strictEqual(exp.version, '1.0');
    assert.ok(!JSON.stringify(exp).includes('"prix'));
    const art1 = exp.articles.find(a => a.code === 'ART-1').id;
    const somme = exp.mouvements.filter(m => m.article === art1).reduce((s, m) => s + (m.vers ? 1 : -1) * Number(m.quantite), 0);
    assert.match(await etat(), new RegExp('En stock ' + String(somme).replace('.', '\\.') + ' ·'), 'stock recalculé depuis l’export');
    assert.ok(exp.mouvements.every(m => Number(m.quantite) > 0 && (m.de === null) !== (m.vers === null)));
    const csv = await (await g.request.get(BASE + 'index.php?p=echanges&export=articles')).text();
    assert.ok(csv.startsWith('\uFEFFid;code;designation_fr'));
    const importer = async (nom, contenu) => { await aller(g, 'p=echanges'); await g.setInputFiles('[name=fichier]', { name: nom, mimeType: 'text/plain', buffer: Buffer.from(contenu) }); await envoyer(g, 'main form button'); return g.innerText('.flash'); };
    assert.match(await importer('a.json', JSON.stringify(exp)), /\+0 · ~0 · =\d+ · ×0/, 'réimport sans doublon');
    assert.ok((await importer('a.csv', csv)).includes('+0 · ~0 · =3 · ×0'));
    assert.ok((await importer('b.json', JSON.stringify({ format: 'jard.inventaire', version: '1.0', articles: [{ id: 'art_x', code: 'IMP-1', designation: { fr: '=Article importé' }, unite: 'sac', suivi: 'quantite', actif: true, prix: '50' }] }))).includes('+1 ·'));
    assert.ok((await (await g.request.get(BASE + 'index.php?p=echanges&export=articles')).text()).includes("'=Article importé"), 'formule neutralisée');
    assert.ok((await importer('c.json', '{"format":"jard.inventaire","version":"2.0","articles":[]}')).includes('non reconnu'));

    // Crédit : débit à la livraison, plafond bloquant, règlement, contre-passation
    const cpt = await personne(); await connexion(cpt, 'demo-a', 'cpt', MDP);
    await aller(cpt, 'p=compte&id=1'); assert.ok((await texte(cpt)).includes('20,20'), 'débit des seules quantités livrées (2 × 10,10)');
    await aller(g, 'p=detaillant&id=1'); await g.fill('[name=plafond]', '25'); await g.fill('[name=delai]', '0'); await envoyer(g, 'input[name=action][value=credit] ~ button');
    await aller(c, 'p=nouvelle&d=1'); await c.fill('[name="q[1]"]', '1'); await envoyer(c, 'main form button');
    const bloquee = new URL(c.url()).searchParams.get('id');
    assert.ok((await texte(c)).includes('Plafond de crédit dépassé'));
    await aller(g, 'p=commande&id=' + bloquee); await envoyer(g, 'button[value=validee]');
    assert.strictEqual(await g.locator('.flash.err').first().isVisible(), true); assert.ok((await texte(g)).includes('À valider'), 'reste bloquée sans déblocage');
    await g.check('[name=debloquer]'); await envoyer(g, 'button[value=validee]'); assert.ok((await texte(g)).includes('Validée'));
    await aller(c, 'p=compte&id=1'); await c.fill('[name=montant]', '5,20'); await envoyer(c, 'input[value=regler] ~ button');
    assert.ok((await texte(c)).includes('5,20'), 'reçu');
    assert.strictEqual((await aller(c, 'p=compte&id=2'), c.url().includes('p=comptes')), true, 'compte d’un autre commercial refusé');
    await aller(cpt, 'p=compte&id=1'); assert.ok((await texte(cpt)).includes('15,00'));
    await envoyer(cpt, 'input[value=contrepasser] ~ button'); assert.ok((await texte(cpt)).includes('20,20'));
    assert.strictEqual(await cpt.locator('input[value=contrepasser]').count(), 0, 'une seule contre-passation');
    await cpt.fill('[name=note]', 'Appel de relance'); await envoyer(cpt, 'input[value=relance] ~ button');
    await aller(d, 'p=compte&id=2'); assert.ok((await texte(d)).includes('Détaillant exemple A') && !(await texte(d)).includes('Appel de relance'), 'le détaillant ne voit que son compte');
    assert.strictEqual((await aller(prp, 'p=comptes')).status(), 403);
    // Échéancier, journal des règlements, relevé
    assert.ok((await texte(cpt)).includes('Solde :'), 'solde après chaque ligne');
    await aller(cpt, 'p=echeancier'); const ech = await texte(cpt);
    assert.ok(ech.includes('Détaillant exemple A') && ech.includes('20,20') && ech.includes('R-0001') && ech.includes('R-0002'), 'reste à solder et journal');
    await aller(c, 'p=echeancier'); assert.ok((await texte(c)).includes('R-0001'));
    assert.strictEqual((await aller(d, 'p=echeancier')).status(), 403);

    // Terrain : visite, position sur geste seulement, objectifs, réassort
    const aujourdhui = new Date().toLocaleDateString('sv-SE', { timeZone: 'Africa/Algiers' });
    await aller(c, 'p=visites'); await envoyer(c, 'input[value=planifier] ~ button');
    await envoyer(c, 'button:text("Enregistrer")');   // résultat « commande », sans position
    await aller(c, 'p=visites'); assert.ok((await texte(c)).includes('Commande prise') && !(await c.locator('.carte-visites').count()), 'aucune position sans geste');
    await envoyer(c, 'input[value=planifier] ~ button');
    await c.context().grantPermissions(['geolocation']); await c.context().setGeolocation({ latitude: 36.75, longitude: 3.05, accuracy: 12 });
    await c.selectOption('[name=resultat]', 'sans_suite'); await envoyer(c, 'button:text("Enregistrer")'); assert.strictEqual(await c.locator('.flash.err').count(), 1, 'motif obligatoire');
    await c.selectOption('[name=resultat]', 'sans_suite'); await c.fill('[name=motif]', 'Magasin fermé'); await c.click('[data-position]');
    await c.waitForFunction(() => document.querySelector('[data-position]').textContent.includes('✓')); await envoyer(c, 'button:text("Enregistrer")');
    assert.ok((await texte(c)).includes('Magasin fermé')); assert.strictEqual(await c.locator('.carte-visites circle').count(), 1);
    await aller(g, 'p=visites&jour=' + aujourdhui); assert.ok((await texte(g)).includes('Magasin fermé'), 'le gérant voit les comptes rendus');
    await aller(g, 'p=objectifs'); await g.fill('[name=visites] >> nth=0', '10'); await envoyer(g, 'button:text("Enregistrer les objectifs") >> nth=0');
    await aller(c, 'p=objectifs'); assert.ok((await texte(c)).includes('2 / 10'), 'réalisé / objectif');
    assert.strictEqual(await c.locator('button:text("Enregistrer les objectifs")').count(), 0);
    assert.strictEqual((await aller(cpt, 'p=visites')).status(), 403);
    await aller(c, 'p=nouvelle&d=1'); await envoyer(c, 'a:text("Réassort suggéré")');
    assert.ok((await c.locator('main input[name^="q["]').evaluateAll(l => l.filter(i => i.value !== '').length)) > 0, 'quantités préremplies');

    // Excel : aller-retour sans rien créer
    await aller(g, 'p=echanges');
    const [xl] = await Promise.all([g.waitForEvent('download'), g.click('a:text("Excel")')]);
    const classeur = path.join(process.env.MAILS, '..', 'inv.xlsx'); await xl.saveAs(classeur);
    await g.setInputFiles('[name=fichier]', classeur); await envoyer(g, 'input[type=file] >> xpath=../../button');
    assert.ok((await texte(g)).includes('+0 · ~0'), 'Excel relu sans doublon : ' + await g.locator('.flash').first().innerText());
    assert.ok((await texte(g)).includes('×0'));

    // API signée entre applications
    await g.fill('[name=nom]', 'Application de test'); await envoyer(g, 'button[value=cle]');
    const [, kid, secret] = (await g.innerText('.cle')).match(/X-JD-Key: ([a-f0-9]{16})\s+([a-f0-9]{64})/);
    const inventaire = async (methode, chemin, corps = '', plus = {}, avec = secret) => {
      const heure = String(Math.floor(Date.now() / 1000)), nonce = plus.nonce || crypto.randomBytes(16).toString('hex');
      const sig = crypto.createHmac('sha256', avec).update([methode, chemin, heure, nonce, crypto.createHash('sha256').update(corps).digest('hex')].join('\n')).digest('hex');
      const r = await fetch(BASE + chemin.slice(1), { method: methode, body: corps || undefined, headers: { 'X-JD-Key': kid, 'X-JD-Time': heure, 'X-JD-Nonce': nonce, 'X-JD-Sig': sig, ...(methode === 'POST' ? { 'X-JD-Idem': plus.idem || crypto.randomBytes(16).toString('hex') } : {}) } });
      const t = await r.text(); return { code: r.status, j: t ? JSON.parse(t) : null };
    };
    let inv1 = await inventaire('GET', '/api/v1/inventaire'); assert.strictEqual(inv1.code, 200); assert.strictEqual(inv1.j.format, 'jard.inventaire');
    assert.strictEqual((await inventaire('GET', '/api/v1/inventaire?depuis=' + inv1.j.curseur)).j.mouvements.length, 0);
    assert.strictEqual((await inventaire('GET', '/api/v1/inventaire', '', {}, 'mauvaise-cle')).code, 401);
    const n1 = crypto.randomBytes(16).toString('hex'); assert.strictEqual((await inventaire('GET', '/api/v1/inventaire', '', { nonce: n1 })).code, 200); assert.strictEqual((await inventaire('GET', '/api/v1/inventaire', '', { nonce: n1 })).code, 401, 'rejeu');
    const emplacement = inv1.j.emplacements[0].id, art = inv1.j.articles[0].id;
    const mvt = (id, plus) => ({ id, date: '2026-12-24T08:00:00Z', type: 'entree', article: art, quantite: '3', de: null, vers: emplacement, ...plus });
    const envoi = (mouvements) => JSON.stringify({ format: 'jard.inventaire', version: '1.0', mouvements });
    const statuts = r => r.j.resultats.map(x => x.raison || x.statut);
    const corps = envoi([mvt('ext-1'), mvt('ext-2', { type: 'sortie', de: emplacement, vers: null, quantite: '999999' }), mvt('ext-3', { vers: 'camion-inconnu' }), inv1.j.mouvements[0]]);
    let env = await inventaire('POST', '/api/v1/inventaire', corps); assert.strictEqual(env.code, 200);
    assert.deepStrictEqual(statuts(env), ['cree', 'stock_insuffisant', 'emplacement_inconnu', 'deja_recu']);
    assert.strictEqual(statuts(await inventaire('POST', '/api/v1/inventaire', corps))[0], 'deja_recu');
    assert.deepStrictEqual(statuts(await inventaire('POST', '/api/v1/inventaire', envoi([mvt('ext-1', { quantite: '4' })]))), ['contenu_different']);
    const annul = mvt('ext-4', { type: 'annulation', de: emplacement, vers: null, annule: 'ext-1' });
    assert.deepStrictEqual(statuts(await inventaire('POST', '/api/v1/inventaire', envoi([annul, { ...annul, id: 'ext-5' }]))), ['cree', 'deja_annule']);
    await envoyer(g, 'button[value=revoquer]'); assert.strictEqual((await inventaire('GET', '/api/v1/inventaire')).code, 401, 'clé révoquée');

    // Sauvegarde puis restauration de son propre espace
    await aller(g, 'p=sauvegardes'); await envoyer(g, 'button[value=creer]');
    await aller(g, 'p=catalogue'); await g.fill('[name=reference]', 'APRES'); await g.fill('[name=designation]', 'Article ajouté après'); await g.fill('[name=unite]', 'pièce'); await envoyer(g, 'main form.grille button');
    await aller(g, 'p=sauvegardes'); await g.fill('[name=confirme]', 'mauvais'); await envoyer(g, 'input[value=restaurer] ~ button');
    assert.strictEqual(await g.locator('.flash.err').count(), 1);
    await g.fill('[name=confirme]', 'demo-a'); await envoyer(g, 'input[value=restaurer] ~ button');
    await aller(g, 'p=catalogue'); assert.ok(!(await texte(g)).includes('Article ajouté après') && (await texte(g)).includes('Article exemple 1'), 'restauré');
    await aller(g, 'p=sauvegardes');
    const [dl] = await Promise.all([g.waitForEvent('download'), g.click('button[value=telecharger] >> nth=0')]);
    assert.ok(fs.readFileSync(await dl.path()).slice(0, 4).toString() === 'SBK1', 'fichier chiffré');

    // Console JawlaDev : signature, clients, évaluation, licence, idempotence, sauvegardes
    const cle = 'cle-console-de-test-0123456789-abcdef';
    const api = async (methode, route, corps = null, plus = {}) => {
      const brut = corps ? JSON.stringify(corps) : '', chemin = '/jawla-admin/v1/' + route, heure = Math.floor(Date.now() / 1000), nonce = crypto.randomBytes(16).toString('hex');
      const sig = crypto.createHmac('sha256', cle).update([methode, chemin, heure, nonce, crypto.createHash('sha256').update(brut).digest('hex')].join('\n')).digest('hex');
      const r = await fetch(BASE + chemin.slice(1), { method: methode, body: brut || undefined, headers: { 'X-JD-Time': String(heure), 'X-JD-Nonce': nonce, 'X-JD-Sig': sig, ...plus } });
      const t = await r.text(); return { code: r.status, j: t ? JSON.parse(t) : null };
    };
    assert.strictEqual((await fetch(BASE + 'jawla-admin/v1/clients')).status, 401);
    let r = await api('GET', 'clients');
    assert.strictEqual(r.code, 200); assert.deepStrictEqual(r.j.clients.map(x => x.id), ['demo-a', 'demo-b']);
    assert.ok(!/mot_de_passe|\$2y\$/.test(JSON.stringify(r.j)));
    const idem = { 'X-JD-Idem': crypto.randomBytes(16).toString('hex') };
    const eva = { nom: 'Société Évaluation', contact_email: 'contact@exemple.test', jours: 14 };
    r = await api('POST', 'evaluation', eva, idem); assert.strictEqual(r.code, 200); assert.strictEqual(r.j.client.licence.statut, 'essai');
    const idEva = r.j.client.id;
    assert.strictEqual((await api('POST', 'evaluation', eva, idem)).j.client.id, idEva, 'même idem : rien de refait');
    assert.strictEqual((await api('GET', 'clients')).j.clients.length, 3);
    const mails = fs.readdirSync(process.env.MAILS).map(f => fs.readFileSync(path.join(process.env.MAILS, f), 'utf8'));
    assert.strictEqual(mails.length, 1);
    const inv = await personne();
    await inv.goto(BASE + 'index.php?' + mails[0].match(/index\.php\?(p=invitation&j=[a-f0-9]+)/)[1]);
    await inv.fill('[name=mdp]', MDP); await envoyer(inv, 'main form button');
    await connexion(inv, idEva, 'gerant', MDP); assert.ok(inv.url().includes('p=accueil'));
    const ids = () => ({ 'X-JD-Idem': crypto.randomBytes(16).toString('hex') });
    assert.strictEqual((await api('POST', 'licence', { id: idEva, action: 'fin', date: '2020-01-01' }, ids())).j.client.licence.statut, 'lecture_seule');
    await aller(inv, 'p=catalogue'); await inv.fill('[name=reference]', 'X'); await inv.fill('[name=designation]', 'X'); await inv.fill('[name=unite]', 'x'); await envoyer(inv, 'main form.grille button');
    assert.ok((await texte(inv)).includes('Rien pour'), 'lecture seule');
    assert.strictEqual((await api('POST', 'licence', { id: idEva, action: 'suspendre' }, ids())).j.client.licence.statut, 'suspendu');
    await aller(inv, 'p=accueil'); assert.ok(inv.url().includes('p=login'), 'suspendu : déconnecté');
    r = await api('POST', 'licence', { id: idEva, action: 'convertir', type: 'annuel', fin: '2030-01-01', limite_utilisateurs: 3 }, ids()); assert.strictEqual(r.code, 200);
    assert.strictEqual((await api('POST', 'licence', { id: idEva, action: 'convertir', type: 'annuel', fin: '2030-01-01' }, ids())).code, 409);
    assert.strictEqual((await api('POST', 'licence', { id: 'inconnu', action: 'suspendre' }, ids())).code, 404);
    r = await api('POST', 'sauvegarde', { espace: 'tous', type: 'auto' }, ids()); assert.strictEqual(r.code, 200); assert.strictEqual(r.j.echecs.length, 0);
    r = await api('GET', 'sauvegardes'); assert.ok(r.j.sauvegardes.length >= 4 && r.j.derniere_ok);
    const signe = await api('GET', 'sauvegardes/' + r.j.sauvegardes[0].id + '/fichier'); assert.strictEqual(signe.code, 200);
    const f1 = await fetch(signe.j.url); assert.strictEqual(f1.status, 200); assert.strictEqual((await fetch(signe.j.url)).status, 404, 'lien à usage unique');

    // Démonstration
    const v = await personne();
    await connexion(v, 'demo', 'demo', 'demo');
    assert.ok(v.url().includes('p=accueil'));
    await envoyer(v, 'button[value=preparateur]'); assert.ok((await v.innerText('.qui')).includes('Préparateur'));
    await envoyer(v, 'button[value=detaillant]'); assert.ok((await v.innerText('.qui')).includes('Détaillant'));
    await envoyer(v, 'button[value=gerant]');
    await aller(v, 'p=utilisateurs'); await v.fill('[name=nom]', 'Intrus'); await v.fill('[name=identifiant]', 'intrus'); await v.fill('[name=mdp]', MDP); await envoyer(v, 'main form.grille button');
    assert.ok((await texte(v)).includes('indisponible dans la démonstration') && !(await texte(v)).includes('Intrus'));
    assert.ok(!(await api('GET', 'clients')).j.clients.some(x => x.id === 'demo'), 'démo hors console');

    // Jeton CSRF absent : refusé
    assert.strictEqual((await g.request.post(BASE + 'index.php?p=reglages', { form: { remise_max: '100' } })).status(), 419);

    // Isolation entre sociétés
    const b = await personne();
    await connexion(b, 'demo-b', 'gerant-b', MDP);
    for (const q of ['p=commandes', 'p=catalogue', 'p=detaillants', 'p=tarifs', 'p=commande&id=1']) {
      await aller(b, q); assert.ok(!(await texte(b)).includes('exemple A') && !(await texte(b)).includes('Article exemple'), 'isolation ' + q);
    }
    const x = await personne();
    await connexion(x, 'demo-b', 'gerant-a', MDP);
    assert.ok((await x.locator('.flash.err').count()) === 1, 'compte d’une autre société refusé');
    for (let i = 0; i < 8; i++) await connexion(x, 'demo-b', 'gerant-b', 'faux-mot-de-passe');
    await connexion(x, 'demo-b', 'gerant-b', MDP);
    assert.ok(x.url().includes('p=login'), 'blocage après trop d’essais');

    // Tous les écrans de tous les profils : 3 langues, 2 thèmes, 390 px et ordinateur
    const anonyme = await personne();
    const ecrans = [
      [anonyme, ['p=login', 'p=acces&s=demo-a&j=' + 'a'.repeat(48), 'p=invitation&j=' + 'a'.repeat(48)], 'anonyme'],
      [v, ['p=accueil', 'p=commandes', 'p=comptes', 'p=stock', 'p=sauvegardes'], 'demo'],
      [ed, ['p=societes'], 'editeur'],
      [g, ['p=accueil', 'p=commandes', 'p=commande&id=2', 'p=nouvelle', 'p=nouvelle&d=1', 'p=preparations', 'p=preparation&id=2', 'p=bon&id=1', 'p=stock', 'p=receptions', 'p=inventaire', 'p=echanges', 'p=catalogue', 'p=tarifs', 'p=detaillants', 'p=detaillant&id=1', 'p=utilisateurs', 'p=reglages', 'p=sauvegardes', 'p=visites', 'p=objectifs'], 'gerant'],
      [c, ['p=accueil', 'p=visites', 'p=objectifs', 'p=nouvelle&d=1&reassort=1'], 'commercial'],
      [c, ['p=accueil', 'p=commandes', 'p=commande&id=2', 'p=nouvelle&d=1', 'p=detaillants'], 'commercial'],
      [depot, ['p=accueil', 'p=commandes', 'p=commande&id=1', 'p=preparations', 'p=bon&id=3', 'p=stock', 'p=receptions', 'p=inventaire', 'p=echanges'], 'depot'],
      [prp, ['p=accueil', 'p=preparations', 'p=preparation&id=2', 'p=bon&id=1'], 'preparateur'],
      [cpt, ['p=accueil', 'p=commandes', 'p=detaillants', 'p=comptes', 'p=echeancier', 'p=compte&id=1', 'p=recu&id=1'], 'comptable'],
      [d, ['p=accueil', 'p=commandes', 'p=commande&id=2', 'p=nouvelle', 'p=compte', 'p=recu&id=1'], 'detaillant'],
    ];
    for (const lg of ['fr', 'en', 'ar']) for (const theme of ['light', 'dark']) for (const taille of [[390, 844], [1280, 800]])
      for (const [p, pages, role] of ecrans) {
        await p.context().addCookies([{ name: 'lang', value: lg, url: BASE }]);
        await p.setViewportSize({ width: taille[0], height: taille[1] });
        await p.addInitScript(t => localStorage.setItem('sila-theme', t), theme);
        for (const q of pages) {
          const r = await aller(p, q); pagesVues++;
          assert.strictEqual(r.status(), 200, role + ' ' + q);
          await p.evaluate(t => document.documentElement.setAttribute('data-theme', t), theme);
          await p.waitForTimeout(60);
          const m = await p.evaluate(() => {
            const fixes = [...document.querySelectorAll('body *')].filter(el => {
              const s = getComputedStyle(el), r = el.getBoundingClientRect();
              return ['fixed', 'sticky'].includes(s.position) && s.display !== 'none' && s.visibility !== 'hidden' && s.pointerEvents !== 'none' && +s.opacity > 0 && r.width > 1 && r.height > 1;
            });
            const pris = [];
            for (let i = 0; i < fixes.length; i++) for (let j = i + 1; j < fixes.length; j++) {
              const a = fixes[i], b = fixes[j]; if (a.contains(b) || b.contains(a)) continue;
              const x = a.getBoundingClientRect(), y = b.getBoundingClientRect();
              if (x.left < y.right - 1 && y.left < x.right - 1 && x.top < y.bottom - 1 && y.top < x.bottom - 1) pris.push((a.id || a.className) + ' / ' + (b.id || b.className));
            }
            return { pris, large: document.documentElement.scrollWidth > innerWidth + 1, texte: document.querySelector('main').innerText };
          });
          const ou = [lg, theme, taille[0], role, q].join(' ');
          if (m.pris.length) chevauchements.push(ou + ' : ' + m.pris.join(', '));
          if (m.large) debords.push(ou);
          assert.ok(!/Warning:|Fatal error|Notice:|Deprecated:/.test(m.texte), 'erreur PHP ' + ou);
          if (captures && theme === 'light' && taille[0] === 390 && ((lg === 'fr' && role === 'commercial' && q === 'p=nouvelle&d=1') || (lg === 'ar' && role === 'gerant' && q === 'p=commande&id=2') || (lg === 'fr' && role === 'gerant' && q === 'p=accueil')))
            await p.screenshot({ path: `${captures}/${lg}-${role}-${q.replace(/\W+/g, '_')}.png` });
        }
      }
    const version = JSON.parse(fs.readFileSync(path.join(racine, 'public/version.json'))).version;
    assert.ok(fs.readFileSync(path.join(racine, 'src/bootstrap.php'), 'utf8').includes(`APP_VERSION = '${version}'`), 'version unique');
    for (const f of ['nouveautes.json', 'naim-kb.json']) assert.ok(fs.readFileSync(path.join(racine, 'public', f), 'utf8').includes(version), f);
  } finally {
    console.log({ pagesVues, erreurs: erreurs.slice(0, 8), chevauchements: [...new Set(chevauchements)].slice(0, 8), nbChevauchements: chevauchements.length, debords: debords.slice(0, 8) });
    await nav.close(); srv.kill();
  }
  assert.strictEqual(erreurs.length + chevauchements.length + debords.length, 0, 'défauts détectés');
  console.log('PARCOURS OK');
})().catch(e => { console.error(e.message); process.exit(1); });
