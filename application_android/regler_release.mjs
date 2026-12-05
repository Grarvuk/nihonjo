// Prépare la version « release » de l'application (BL-026, 30/11/2026) :
// le .aab que demande le Play Store. Appelé par creer_application_android.bat,
// après la création du projet Android et à chaque construction :
//
//     node regler_release.mjs android\app\build.gradle <versionCode> <versionName> <sortie_empreintes.txt>
//
// Trois choses :
//
// 1. LA CLÉ D'ENVOI (upload key), HORS DU DÉPÔT. Elle vit dans
//    %USERPROFILE%\.nihonjo\ (ou le dossier NIHONJO_CLE_DOSSIER) :
//    cle_envoi_nihonjo.jks et cle_envoi_nihonjo.properties (ses mots de
//    passe). Absente, elle est créée ici (keytool du Java d'Android Studio,
//    mot de passe tiré au hasard). ⚠️ La perdre oblige à demander à Google
//    une réinitialisation de la clé d'envoi : la sauvegarder (les DEUX
//    fichiers) hors du poste.
// 2. LA SIGNATURE dans android\app\build.gradle : un bloc signingConfigs
//    qui lit le fichier .properties (chemin dans la variable d'environnement
//    NIHONJO_CLE_PROPRIETES, posée par le .bat). Seule la variante release
//    est signée avec : l'APK de debug garde la clé de debug du poste, dont
//    le SHA-1 est déjà déclaré dans Firebase.
// 3. LE versionCode, que le Play Store veut croissant à chaque envoi : le
//    .bat le calcule (minutes écoulées depuis le 01/01/2026, en UTC), le
//    script le réécrit dans build.gradle avec versionName.
//
// Le dossier android\ est créé une fois par Capacitor puis gardé : on corrige
// build.gradle en place, sans rien dupliquer (relancer ne change rien de
// plus). Enfin, le script écrit les empreintes SHA-1 (debug et clé d'envoi)
// dans un fichier texte, à déclarer dans la console Firebase.

import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { randomBytes } from 'node:crypto';
import { spawnSync } from 'node:child_process';
import { homedir } from 'node:os';
import { join } from 'node:path';

const [, , chemin, versionCode, versionName, sortieEmpreintes] = process.argv;
if (!chemin || !/^\d+$/.test(versionCode || '') || !versionName || !sortieEmpreintes) {
  console.error('Usage : node regler_release.mjs <build.gradle> <versionCode> <versionName> <empreintes.txt>');
  process.exit(1);
}
if (Number(versionCode) < 1 || Number(versionCode) > 2100000000) {
  console.error(`versionCode hors limites (1 à 2 100 000 000) : ${versionCode}`);
  process.exit(1);
}

const javaHome = process.env.JAVA_HOME;
const keytool = javaHome ? join(javaHome, 'bin', process.platform === 'win32' ? 'keytool.exe' : 'keytool') : 'keytool';

// --- 1. La clé d'envoi --------------------------------------------------
const dossierCle = process.env.NIHONJO_CLE_DOSSIER || join(homedir(), '.nihonjo');
const fichierCle = join(dossierCle, 'cle_envoi_nihonjo.jks');
const fichierProprietes = join(dossierCle, 'cle_envoi_nihonjo.properties');
const ALIAS = 'nihonjo';

/** Lit un fichier .properties simple (clé=valeur, une par ligne). */
function lireProprietes(texte) {
  const valeurs = {};
  for (const ligne of texte.split(/\r?\n/)) {
    const m = /^\s*([^#!=\s][^=]*?)\s*=\s*(.*)$/.exec(ligne);
    if (m) valeurs[m[1]] = m[2].replace(/\\\\/g, '\\');
  }
  return valeurs;
}

if (!existsSync(fichierCle)) {
  if (existsSync(fichierProprietes)) {
    console.error(`${fichierProprietes} existe mais pas ${fichierCle} : clé d'envoi perdue ? Remettre la sauvegarde (les deux fichiers).`);
    process.exit(1);
  }
  mkdirSync(dossierCle, { recursive: true });
  // PKCS12 (le format par défaut de keytool) : le mot de passe de la clé est
  // celui du magasin.
  const motDePasse = randomBytes(24).toString('base64url');
  const r = spawnSync(keytool, [
    '-genkeypair', '-v', '-keystore', fichierCle, '-storetype', 'PKCS12',
    '-alias', ALIAS, '-keyalg', 'RSA', '-keysize', '4096', '-validity', '10000',
    '-storepass', motDePasse, '-keypass', motDePasse,
    '-dname', 'CN=Nihonjo, O=Odyvresse, C=FR',
  ], { stdio: ['ignore', 'ignore', 'inherit'] });
  if (r.status !== 0) {
    console.error(`keytool a échoué (${r.error ? r.error.message : 'code ' + r.status}).`);
    process.exit(1);
  }
  // Barres obliques : un « \ » serait un échappement dans un .properties.
  writeFileSync(fichierProprietes, [
    '# Cle d\'envoi (upload key) de Nihonjo pour le Play Store (creee par regler_release.mjs).',
    '# A SAUVEGARDER hors du poste avec cle_envoi_nihonjo.jks. Jamais dans git.',
    `storeFile=${fichierCle.replace(/\\/g, '/')}`,
    `storePassword=${motDePasse}`,
    `keyAlias=${ALIAS}`,
    `keyPassword=${motDePasse}`,
    '',
  ].join('\n'), 'utf8');
  console.log(`[OK] Cle d'envoi creee : ${fichierCle}`);
  console.log('     A SAUVEGARDER hors du poste (avec le .properties a cote).');
} else if (!existsSync(fichierProprietes)) {
  console.error(`${fichierCle} existe mais pas ${fichierProprietes} (ses mots de passe).`);
  process.exit(1);
}
const proprietes = lireProprietes(readFileSync(fichierProprietes, 'utf8'));
for (const cle of ['storeFile', 'storePassword', 'keyAlias', 'keyPassword']) {
  if (!proprietes[cle]) {
    console.error(`${fichierProprietes} : « ${cle} » manque.`);
    process.exit(1);
  }
}

// --- 2 et 3. build.gradle -----------------------------------------------
const texte = readFileSync(chemin, 'utf8');
const fin = texte.includes('\r\n') ? '\r\n' : '\n';
let nouveau = texte;

if (!/versionCode\s+\d+/.test(nouveau) || !/versionName\s+"[^"]*"/.test(nouveau)) {
  console.error(`${chemin} : versionCode ou versionName introuvable, build.gradle inattendu.`);
  process.exit(1);
}
nouveau = nouveau.replace(/versionCode\s+\d+/, `versionCode ${versionCode}`);
nouveau = nouveau.replace(/versionName\s+"[^"]*"/, `versionName "${versionName.replace(/"/g, '')}"`);

const DEBUT = '// nihonjo:signature-debut (regler_release.mjs, ne pas modifier a la main)';
const FIN = '// nihonjo:signature-fin';
const bloc = [
  `    ${DEBUT}`,
  '    signingConfigs {',
  '        release {',
  "            def cheminCle = System.getenv('NIHONJO_CLE_PROPRIETES')",
  '            if (cheminCle && file(cheminCle).exists()) {',
  '                def p = new Properties()',
  '                file(cheminCle).withInputStream { p.load(it) }',
  "                storeFile file(p['storeFile'])",
  "                storePassword p['storePassword']",
  "                keyAlias p['keyAlias']",
  "                keyPassword p['keyPassword']",
  '            }',
  '        }',
  '    }',
  `    ${FIN}`,
].join(fin);

const existant = new RegExp(`[ \\t]*${DEBUT.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[\\s\\S]*?${FIN}`);
if (existant.test(nouveau)) {
  nouveau = nouveau.replace(existant, bloc);
} else {
  const ancre = /(\n[ \t]*buildTypes\s*\{)/;
  if (!ancre.test(nouveau)) {
    console.error(`${chemin} : pas de bloc buildTypes, build.gradle inattendu.`);
    process.exit(1);
  }
  nouveau = nouveau.replace(ancre, `${fin}${bloc}$1`);
}

// La variante release signée avec la clé d'envoi (une seule fois).
if (!/signingConfig\s+signingConfigs\.release/.test(nouveau)) {
  const release = /(buildTypes\s*\{\s*release\s*\{)/;
  if (!release.test(nouveau)) {
    console.error(`${chemin} : pas de buildTypes.release, build.gradle inattendu.`);
    process.exit(1);
  }
  nouveau = nouveau.replace(release, `$1${fin}            signingConfig signingConfigs.release`);
}

if (nouveau !== texte) writeFileSync(chemin, nouveau, 'utf8');
console.log(`[OK] Release : versionCode ${versionCode}, versionName ${versionName}, signee par la cle d'envoi`);

// --- Les empreintes à déclarer dans Firebase ----------------------------
function sha1(keystore, motDePasse, alias) {
  const args = ['-list', '-v', '-keystore', keystore, '-storepass', motDePasse];
  if (alias) args.push('-alias', alias);
  const r = spawnSync(keytool, args, { encoding: 'utf8' });
  // « SHA1: » en anglais, « SHA 1: » dans le keytool français du poste.
  const m = /SHA[\s-]?1\s*:\s*([0-9A-F:]{59})/i.exec(r.stdout || '');
  return m ? m[1].toUpperCase() : null;
}

const debug = join(homedir(), '.android', 'debug.keystore');
const empreinteDebug = existsSync(debug) ? sha1(debug, 'android', 'androiddebugkey') : null;
const empreinteEnvoi = sha1(proprietes.storeFile, proprietes.storePassword, proprietes.keyAlias);
if (!empreinteEnvoi) {
  console.error(`Impossible de lire l'empreinte de la cle d'envoi (${proprietes.storeFile}) : mot de passe faux ?`);
  process.exit(1);
}
writeFileSync(sortieEmpreintes, [
  'Nihonjo - empreintes SHA-1 a declarer dans la console Firebase',
  '(projet "odyvresse" > Parametres du projet > application Android com.odyvresse.nihonjo',
  ' > "Ajouter une empreinte"). Sans elles : "[16] Account reauth failed".',
  '',
  `Cle de debug du poste (APK installe a la main) : ${empreinteDebug || 'introuvable'}`,
  `Cle d'envoi (upload key, .aab envoye au Play Store) : ${empreinteEnvoi}`,
  'Cle de signature Play (app signing key) : a recopier depuis la Play Console,',
  '  "Tester et publier" > "Configuration" > "Integrite de l\'application" > "Signature".',
  '',
].join('\r\n'), 'utf8');
console.log(`[OK] Empreinte SHA-1 de la cle d'envoi : ${empreinteEnvoi}`);
