// « Mes groupes » (#/groupes, menu du compte ; BL-017) : un professeur ou une
// association crée un groupe, donne son code à ses élèves et choisit les
// chapitres du groupe ; un élève entre le code et reçoit une COPIE de ces
// chapitres dans son compte (puis ceux ajoutés plus tard, au chargement).
//
// Le serveur décide de tout (Depot::creerGroupe, rejoindreGroupe,
// definirChapitresGroupe, synchroniserGroupes, listerGroupes) : le bilan du
// responsable n'est fait que de sommes par chapitre, sans aucun nom.

import { appeler } from '../api.js';
import { donnees, recharger } from '../etat.js';
import { echapper, pluriel, libelleChapitre, noteEnClair } from '../utils.js';
import { icone } from '../icones.js';
import { confirmer, dialogue, tenter, toast } from '../ui.js';
import { dateLisible } from '../session.js';

const LONGUEUR_NOM = 60; // Depot::LONGUEUR_PUBLICATION

export function afficher(racine) {
  racine.innerHTML = `
    <div class="page-compte page-groupes">
      <header class="entete-vue">
        <h1>Mes groupes</h1>
        <p class="sous-titre">Une classe, un club, une association : le responsable choisit des chapitres, chaque membre en reçoit une copie dans son compte et la révise à son rythme.</p>
      </header>

      <section class="feuille section-compte">
        <h2>Rejoindre un groupe</h2>
        <form class="form-pseudo" data-form-rejoindre>
          <label class="champ"><span class="champ-libelle">Code du groupe</span>
            <input type="text" name="code" maxlength="20" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABCD-2345" class="champ-code"></label>
          <button class="bouton bouton-principal" type="submit">Rejoindre le groupe</button>
        </form>
        <p class="bloc-ajout-aide">Le code vous est donné par votre professeur ou le responsable du groupe. Vous recevez aussitôt ses chapitres ; vous les gardez si vous quittez le groupe.</p>
      </section>

      <section class="feuille section-compte" data-section-suivis hidden>
        <h2>Les groupes que je suis</h2>
        <ul class="liste-groupes" data-suivis></ul>
      </section>

      <section class="feuille section-compte">
        <h2>Les groupes que je dirige</h2>
        <form class="form-pseudo" data-form-creer>
          <label class="champ"><span class="champ-libelle">Nom du groupe</span>
            <input type="text" name="nom" maxlength="${LONGUEUR_NOM}" autocomplete="off" placeholder="Japonais, 2nde B"></label>
          <button class="bouton bouton-secondaire" type="submit">${icone('plus')}Créer le groupe</button>
        </form>
        <ul class="liste-groupes" data-diriges><li class="chargement">Chargement des groupes…</li></ul>
      </section>
    </div>`;

  let vivant = true;
  let groupes = { diriges: [], suivis: [] };

  const charger = async () => {
    const r = await appeler('groupes');
    if (!vivant) return;
    groupes = r;
    rendreListes();
  };

  const rendreListes = () => {
    const suivis = racine.querySelector('[data-suivis]');
    racine.querySelector('[data-section-suivis]').hidden = !groupes.suivis.length;
    suivis.innerHTML = groupes.suivis.map(carteSuivi).join('');
    racine.querySelector('[data-diriges]').innerHTML = groupes.diriges.length
      ? groupes.diriges.map(carteDirige).join('')
      : '<li class="discret">Vous ne dirigez aucun groupe. Créez-en un pour donner des chapitres à vos élèves.</li>';
  };

  racine.querySelector('[data-form-rejoindre]').addEventListener('submit', async (e) => {
    e.preventDefault();
    const champ = e.target.elements.code;
    const code = champ.value.trim();
    if (!code) { toast('Tapez le code du groupe.', 'erreur'); return; }
    const r = await tenter(() => appeler('groupe.rejoindre', { code }));
    if (!r) return;
    champ.value = '';
    toast(`Vous avez rejoint « ${r.nom} » : ${pluriel(r.chapitres_recus.length, 'chapitre reçu', 'chapitres reçus')}.`, 'succes');
    // Les chapitres reçus sont dans la base : la copie en mémoire suit.
    await tenter(recharger);
    await tenter(charger);
  });

  racine.querySelector('[data-form-creer]').addEventListener('submit', async (e) => {
    e.preventDefault();
    const champ = e.target.elements.nom;
    const nom = champ.value.trim();
    if (!nom) { toast('Donnez un nom au groupe.', 'erreur'); return; }
    const g = await tenter(() => appeler('groupe.creer', { nom }));
    if (!g) return;
    champ.value = '';
    toast(`Groupe « ${g.nom} » créé. Choisissez maintenant ses chapitres.`, 'succes');
    await tenter(charger);
    choisirChapitres(groupes.diriges.find((x) => x.id === g.id));
  });

  const choisirChapitres = async (g) => {
    if (!g) return;
    const actuels = new Set(g.chapitres.map((c) => c.id));
    // Ses chapitres (sauf « Mes mots », qui ne se donne pas) puis ceux du cours.
    const tous = donnees().chapitres.filter((c) => !(c.nom === 'mes_mots' && c.origine === 'perso'));
    const ligne = (c) => `<label><input type="checkbox" value="${echapper(c.id)}"${actuels.has(c.id) ? ' checked' : ''}> ${echapper(libelleChapitre(c.id))} <span class="discret">${pluriel(c.nb_mots, 'mot')}</span></label>`;
    const miens = tous.filter((c) => c.origine === 'perso');
    const cours = tous.filter((c) => c.origine === 'cours');
    const corps = `
      <p class="dialogue-texte">Chaque membre reçoit une copie des chapitres cochés. Un chapitre ajouté plus tard arrive chez eux à leur prochaine visite ; un chapitre décoché reste chez ceux qui l'ont déjà.</p>
      <div class="choix-chapitres-groupe">
        ${miens.length ? `<h3>Mes chapitres</h3>${miens.map(ligne).join('')}` : ''}
        ${cours.length ? `<h3>Le cours</h3>${cours.map(ligne).join('')}` : ''}
      </div>`;
    const choisis = await dialogue({
      titre: `Chapitres de « ${g.nom} »`,
      corps,
      large: true,
      actions: [
        { libelle: 'Annuler', valeur: null, genre: 'discret' },
        {
          libelle: 'Enregistrer les chapitres',
          genre: 'principal',
          valider: (dlg) => [...dlg.querySelectorAll('.choix-chapitres-groupe input:checked')].map((i) => i.value),
        },
      ],
    });
    if (!Array.isArray(choisis)) return;
    const fait = await tenter(() => appeler('groupe.chapitres', { id: g.id, chapitres: choisis }),
      `${pluriel(choisis.length, 'chapitre')} dans « ${g.nom} ».`);
    if (fait) await tenter(charger);
  };

  racine.querySelector('.page-groupes').addEventListener('click', async (e) => {
    const bouton = e.target.closest('[data-action]');
    if (!bouton) return;
    const id = Number(bouton.dataset.id);
    const action = bouton.dataset.action;
    if (action === 'quitter') {
      const g = groupes.suivis.find((x) => x.id === id);
      if (!g) return;
      const ok = await confirmer(`Quitter « ${g.nom} » ?`,
        'Les chapitres déjà reçus restent dans votre compte, avec votre progression. Vous ne recevrez plus les nouveaux.',
        { libelleOk: 'Quitter le groupe' });
      if (ok && await tenter(() => appeler('groupe.quitter', { id }), `Vous avez quitté « ${g.nom} ».`)) await tenter(charger);
      return;
    }
    const g = groupes.diriges.find((x) => x.id === id);
    if (!g) return;
    if (action === 'chapitres') {
      choisirChapitres(g);
    } else if (action === 'copier-code') {
      try {
        await navigator.clipboard.writeText(g.code);
        toast('Code copié.', 'succes');
      } catch {
        toast(`Le code : ${g.code}`, 'info');
      }
    } else if (action === 'nouveau-code') {
      const ok = await confirmer(`Changer le code de « ${g.nom} » ?`,
        "L'ancien code ne marchera plus. Les membres actuels restent dans le groupe.", { libelleOk: 'Changer le code' });
      if (ok && await tenter(() => appeler('groupe.code', { id }), 'Nouveau code créé.')) await tenter(charger);
    } else if (action === 'supprimer') {
      const ok = await confirmer(`Supprimer le groupe « ${g.nom} » ?`,
        `${pluriel(g.nb_membres, 'membre')} ne recevront plus ses chapitres. Ceux qu'ils ont déjà reçus restent dans leur compte ; vos chapitres ne sont pas touchés.`,
        { libelleOk: 'Supprimer le groupe', danger: true });
      if (ok && await tenter(() => appeler('groupe.supprimer', { id }), `Groupe « ${g.nom} » supprimé.`)) await tenter(charger);
    }
  });

  tenter(charger);
  return () => { vivant = false; };
}

/** Le code en deux blocs de quatre, plus facile à dicter (le serveur accepte le tiret). */
function codeLisible(code) {
  return code.length === 8 ? `${code.slice(0, 4)}-${code.slice(4)}` : code;
}

function carteSuivi(g) {
  const chapitres = g.chapitres.length
    ? g.chapitres.map((c) => `<li>${echapper(c.copie ? libelleChapitre(c.copie) : c.nom.replace(/_/g, ' '))}${c.copie ? '' : ' <span class="discret">(retiré de vos chapitres)</span>'}</li>`).join('')
    : '<li class="discret">Pas encore de chapitre.</li>';
  return `
    <li class="groupe">
      <div class="groupe-tete">
        <div>
          <h3>${echapper(g.nom)}</h3>
          <p class="groupe-infos">par ${g.responsable ? echapper(g.responsable) : 'son responsable'} · rejoint le ${echapper(dateLisible(g.rejoint_le))}</p>
        </div>
        <button type="button" class="bouton bouton-discret bouton-petit" data-action="quitter" data-id="${g.id}">${icone('sortie')}Quitter le groupe</button>
      </div>
      <ul class="groupe-chapitres-suivis">${chapitres}</ul>
    </li>`;
}

function carteDirige(g) {
  const bilan = g.chapitres.length ? `
      <table class="bilan-groupe">
        <thead><tr><th scope="col">Chapitre</th><th scope="col">Reçu par</th><th scope="col">Mots acquis</th><th scope="col">Interro</th></tr></thead>
        <tbody>${g.chapitres.map((c) => {
          const taux = c.mots ? Math.round((100 * c.acquis) / c.mots) : 0;
          return `<tr>
            <th scope="row">${echapper(libelleChapitre(c.id))} <span class="discret">${pluriel(c.nb_mots, 'mot')}</span></th>
            <td>${pluriel(c.membres, 'membre')}</td>
            <td><span class="bilan-taux">${c.mots ? `${taux} %` : '—'}</span>
              <span class="barre-objectif" aria-hidden="true"><i style="width: ${taux}%"></i></span>
              <span class="discret">${c.acquis} sur ${c.mots}</span></td>
            <td>${c.interros?.length
    ? `<span class="bilan-taux">${noteEnClair(c.moyenne)}</span> <span class="discret">de moyenne, ${pluriel(c.interros.length, 'note')}</span>
              ${c.interros.length > 1 ? `<span class="discret bilan-notes">${c.interros.map(noteEnClair).join(' · ')}</span>` : ''}`
    : '<span class="discret">pas encore</span>'}</td>
          </tr>`;
        }).join('')}</tbody>
      </table>
      <p class="bloc-ajout-aide">Le total du groupe : les mots acquis par tous les membres, sur tous les mots qu'ils ont reçus. Interro : la dernière note de chaque membre qui l'a faite (écran Réviser, « Faire l'interro »). Aucun nom n'est montré.</p>`
    : '<p class="discret">Pas encore de chapitre : choisissez ceux que les membres recevront.</p>';
  return `
    <li class="groupe">
      <div class="groupe-tete">
        <div>
          <h3>${echapper(g.nom)}</h3>
          <p class="groupe-infos">${pluriel(g.nb_membres, 'membre')} · créé le ${echapper(dateLisible(g.cree_le))}</p>
        </div>
        <button type="button" class="bouton-icone bouton-icone-danger" data-action="supprimer" data-id="${g.id}" aria-label="Supprimer le groupe ${echapper(g.nom)}" title="Supprimer le groupe">${icone('corbeille')}</button>
      </div>
      <div class="groupe-code">
        <span class="discret">Code à donner aux membres</span>
        <strong class="code-groupe">${echapper(codeLisible(g.code))}</strong>
        <button type="button" class="bouton bouton-discret bouton-petit" data-action="copier-code" data-id="${g.id}">${icone('copier')}Copier le code</button>
        <button type="button" class="bouton bouton-discret bouton-petit" data-action="nouveau-code" data-id="${g.id}">${icone('rejouer')}Changer le code</button>
      </div>
      ${bilan}
      <div class="profil-actions">
        <button type="button" class="bouton bouton-secondaire" data-action="chapitres" data-id="${g.id}">${icone('dossier')}Choisir les chapitres</button>
      </div>
    </li>`;
}
