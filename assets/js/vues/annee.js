// « Mon année » (#/annee, BL-072) : le bilan d'une année civile — jours
// d'activité en calendrier, mots acquis, plus longue suite de jours, chapitre
// le plus travaillé, kanji le plus raté — et une carte à partager.
//
// Tout est calculé par le serveur (action `annee`, Depot::monAnnee, filtre du
// compte). La carte est dessinée dans un <canvas> à la demande, puis partagée
// (navigator.share) ou téléchargée : rien n'est gardé dans le navigateur
// (règle 11 de CLAUDE.md) — l'adresse temporaire de l'image est rendue
// aussitôt. La carte ne porte ni nom ni adresse : seulement des chiffres.
//
// En janvier, l'année du bilan est celle qui vient de finir (le serveur le décide).

import { appeler } from '../api.js';
import { calendrierActivite, calendrierAuBout, niveauActivite } from '../composants.js';
import { echapper, libelleChapitre, pluriel } from '../utils.js';
import { icone } from '../icones.js';
import { toast } from '../ui.js';

export function afficher(racine) {
  racine.innerHTML = '<p class="chargement">Chargement de votre année…</p>';
  let vivant = true;
  appeler('annee')
    .then((a) => { if (vivant) rendre(racine, a); })
    .catch((e) => {
      if (!vivant) return;
      racine.innerHTML = `<div class="feuille panne"><h1>Bilan illisible</h1><p>${echapper(e.message)}</p></div>`;
    });
  return () => { vivant = false; };
}

function rendre(racine, a) {
  const { annee, bilan } = a;
  const finie = a.au > `${annee}-12-31`;
  const chiffres = [
    [bilan.jours_actifs, "jour d'étude", "jours d'étude"],
    [bilan.mots_acquis, 'mot acquis', 'mots acquis'],
    [bilan.plus_longue_serie, 'jour de suite, au plus', 'jours de suite, au plus'],
    [bilan.reponses, 'réponse', 'réponses'],
  ];
  racine.innerHTML = `
    <div class="page-compte page-annee">
      <header class="entete-vue">
        <h1>Mon année ${annee}</h1>
        <p class="sous-titre">${finie ? `Votre bilan de l'année qui vient de finir.` : `Votre année jusqu'ici, jour après jour.`} Calculé à partir de vos révisions de mots, sur le serveur.</p>
      </header>

      <section class="feuille section-compte" aria-label="Le bilan">
        <dl class="profil-chiffres annee-chiffres">
          ${chiffres.map(([n, un, plusieurs]) => `<div><dt>${n > 1 ? plusieurs : un}</dt><dd>${n.toLocaleString('fr-FR')}</dd></div>`).join('')}
        </dl>
        <ul class="annee-faits">
          <li>${icone('dossier')}<span>Chapitre le plus travaillé : ${bilan.chapitre
            ? `<strong>${echapper(libelleChapitre(bilan.chapitre.id))}</strong> <span class="discret">(${pluriel(bilan.chapitre.reponses, 'réponse')} sur ses mots)</span>`
            : '<span class="discret">aucun cette année</span>'}</span></li>
          <li>${icone('kanji')}<span>Kanji le plus raté : ${bilan.kanji
            ? `<strong class="annee-kanji" lang="ja">${echapper(bilan.kanji.kanji)}</strong> <span class="discret">(${pluriel(bilan.kanji.echecs, 'erreur')})</span>`
            : '<span class="discret">aucun cette année</span>'}</span></li>
          ${bilan.decouverts ? `<li>${icone('etincelle')}<span>${pluriel(bilan.decouverts, 'première rencontre', 'premières rencontres')} avec un mot nouveau</span></li>` : ''}
        </ul>
      </section>

      <section class="feuille section-compte">
        <h2>Vos jours d'étude en ${annee}</h2>
        ${calendrierActivite(a.jours, `${annee}-01-01`, `${annee}-12-31`, a.au)}
      </section>

      <section class="feuille section-compte">
        <h2>Partager mon année</h2>
        <p class="bloc-ajout-aide">Une image avec vos chiffres et votre calendrier, sans votre nom ni votre adresse. Elle n'est gardée nulle part : partagez-la ou enregistrez-la.</p>
        <canvas class="annee-carte" data-carte width="1080" height="1350" aria-label="Aperçu de la carte à partager"></canvas>
        <div class="profil-actions">
          <button type="button" class="bouton bouton-principal" data-partager hidden>${icone('envoyer')}Partager la carte</button>
          <button type="button" class="bouton bouton-secondaire" data-telecharger>${icone('telecharger')}Télécharger l'image</button>
          <a class="bouton bouton-discret" href="#/compte">${icone('retour')}Mon compte</a>
        </div>
      </section>
    </div>`;
  calendrierAuBout(racine);

  const toile = racine.querySelector('[data-carte]');
  const pret = dessinerCarte(toile, a);
  const nomFichier = `nihonjo_mon_annee_${annee}.png`;
  const enImage = () => pret.then(() => new Promise((ok, ko) => toile.toBlob((b) => (b ? ok(b) : ko(new Error("L'image n'a pas pu être créée."))), 'image/png')));

  // Partager : seulement si le navigateur sait partager un fichier (téléphone, surtout).
  const partager = racine.querySelector('[data-partager]');
  const essai = new File([''], nomFichier, { type: 'image/png' });
  if (navigator.canShare?.({ files: [essai] })) partager.hidden = false;
  partager.addEventListener('click', async () => {
    try {
      const fichier = new File([await enImage()], nomFichier, { type: 'image/png' });
      await navigator.share({ files: [fichier], title: `Mon année ${annee} sur Nihonjo` });
    } catch (e) {
      if (e?.name !== 'AbortError') toast(`Partage impossible : ${e.message}`, 'erreur');
    }
  });
  racine.querySelector('[data-telecharger]').addEventListener('click', async () => {
    try {
      const url = URL.createObjectURL(await enImage());
      const lien = document.createElement('a');
      lien.href = url;
      lien.download = nomFichier;
      document.body.appendChild(lien);
      lien.click();
      lien.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (e) {
      toast(`Téléchargement impossible : ${e.message}`, 'erreur');
    }
  });
}

// ---------------------------------------------------------------------
// La carte (1080 × 1350, le format portrait des réseaux), aux couleurs du
// thème affiché : les jetons sont relus dans le CSS, aucune couleur en dur.
// ---------------------------------------------------------------------

function jeton(nom) {
  return getComputedStyle(document.documentElement).getPropertyValue(nom).trim() || '#888';
}

async function dessinerCarte(toile, { annee, jours, bilan }) {
  try { await document.fonts?.ready; } catch { /* polices de repli */ }
  const ctx = toile.getContext('2d');
  const L = toile.width;
  const H = toile.height;
  const c = {
    fond: jeton('--feuille'), papier: jeton('--papier'), encre: jeton('--encre'), encre2: jeton('--encre-2'),
    nuit: jeton('--nuit'), surNuit: jeton('--sur-nuit'), ai: jeton('--ai'), acquis: jeton('--acquis'),
    trait: jeton('--trait'), vide: jeton('--nouveau-pale'), shu: jeton('--shu'),
  };
  const titre = '"Manrope", "DM Sans", "Segoe UI", system-ui, sans-serif';
  const texte = '"DM Sans", "Segoe UI", system-ui, sans-serif';
  const japonais = '"Noto Sans JP", "Hiragino Sans", "Yu Gothic", "Meiryo", sans-serif';

  ctx.fillStyle = c.fond;
  ctx.fillRect(0, 0, L, H);
  // Le bandeau
  ctx.fillStyle = c.nuit;
  ctx.fillRect(0, 0, L, 300);
  ctx.fillStyle = c.surNuit;
  ctx.font = `600 40px ${texte}`;
  ctx.fillText('Nihonjo', 80, 110);
  // Le titre rapetisse s'il le faut (police de repli plus large) : il ne touche jamais 年.
  let taille = 104;
  do {
    ctx.font = `800 ${taille}px ${titre}`;
    taille -= 4;
  } while (taille > 60 && ctx.measureText(`Mon année ${annee}`).width > L - 80 - 80 - 170);
  ctx.fillText(`Mon année ${annee}`, 80, 230);
  ctx.fillStyle = c.shu;
  ctx.font = `700 120px ${japonais}`;
  ctx.textAlign = 'right';
  ctx.fillText('年', L - 80, 220);
  ctx.textAlign = 'left';

  // Quatre chiffres
  const chiffres = [
    [bilan.jours_actifs, "jours d'étude"],
    [bilan.mots_acquis, 'mots acquis'],
    [bilan.plus_longue_serie, 'jours de suite'],
    [bilan.reponses, 'réponses'],
  ];
  const largeurTuile = (L - 160 - 40) / 2;
  chiffres.forEach(([n, libelle], i) => {
    const x = 80 + (i % 2) * (largeurTuile + 40);
    const y = 360 + Math.floor(i / 2) * 210;
    ctx.fillStyle = c.papier;
    arrondi(ctx, x, y, largeurTuile, 180, 24);
    ctx.fill();
    ctx.fillStyle = c.encre;
    ctx.font = `800 84px ${titre}`;
    ctx.fillText(n.toLocaleString('fr-FR'), x + 36, y + 100);
    ctx.fillStyle = c.encre2;
    ctx.font = `500 34px ${texte}`;
    ctx.fillText(libelle, x + 36, y + 150);
  });

  // Chapitre et kanji
  let y = 850;
  ctx.font = `500 36px ${texte}`;
  if (bilan.chapitre) {
    ctx.fillStyle = c.encre2;
    ctx.fillText('Chapitre le plus travaillé', 80, y);
    ctx.fillStyle = c.encre;
    ctx.font = `700 40px ${texte}`;
    ctx.fillText(couper(ctx, libelleChapitre(bilan.chapitre.id), L - 160 - 220), 80, y + 52);
    ctx.font = `500 36px ${texte}`;
  }
  if (bilan.kanji) {
    ctx.fillStyle = c.encre2;
    ctx.textAlign = 'right';
    ctx.fillText('Kanji le plus raté', L - 80, y);
    ctx.fillStyle = c.ai;
    ctx.font = `700 96px ${japonais}`;
    ctx.fillText(bilan.kanji.kanji, L - 80, y + 104);
    ctx.textAlign = 'left';
  }

  // Le calendrier de l'année : 53 colonnes × 7 lignes
  y = 1050;
  const debut = new Date(`${annee}-01-01T12:00:00Z`);
  const decalage = (debut.getUTCDay() + 6) % 7;
  const pas = Math.floor((L - 160) / 54);
  const cote = pas - 3;
  const couleurs = [c.vide, c.acquis, c.acquis, c.acquis, c.acquis];
  const opacites = [1, 0.35, 0.55, 0.78, 1];
  for (let d = new Date(debut), rang = decalage; d.getUTCFullYear() === annee; d.setUTCDate(d.getUTCDate() + 1), rang++) {
    const niveau = niveauActivite(jours[d.toISOString().slice(0, 10)] || 0);
    ctx.globalAlpha = opacites[niveau];
    ctx.fillStyle = couleurs[niveau];
    arrondi(ctx, 80 + Math.floor(rang / 7) * pas, y + (rang % 7) * pas, cote, cote, 3);
    ctx.fill();
  }
  ctx.globalAlpha = 1;

  ctx.fillStyle = c.encre2;
  ctx.font = `500 32px ${texte}`;
  ctx.fillText('nihonjo.odyvresse.com', 80, H - 70);
  ctx.textAlign = 'right';
  ctx.fillText('le vocabulaire japonais, chaque jour', L - 80, H - 70);
  ctx.textAlign = 'left';
}

function arrondi(ctx, x, y, l, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.arcTo(x + l, y, x + l, y + h, r);
  ctx.arcTo(x + l, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r);
  ctx.arcTo(x, y, x + l, y, r);
  ctx.closePath();
}

/** Raccourcit un texte trop long pour la largeur, avec « … ». */
function couper(ctx, texte, largeur) {
  if (ctx.measureText(texte).width <= largeur) return texte;
  let t = texte;
  while (t.length > 1 && ctx.measureText(`${t}…`).width > largeur) t = t.slice(0, -1);
  return `${t}…`;
}
