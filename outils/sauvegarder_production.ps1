<#
  Nihonjo — sauvegarde automatique de la base de production, hors d'OVH (BL-032).

  Télécharge une copie de la base (api/sauvegarde_auto.php, clé secrète),
  vérifie son empreinte, la range datée et garde les N dernières.
  Le détail : doc_pour_agents/sauvegarde.md. Lancé par sauvegarder_production.bat.

    .\sauvegarder_production.ps1 -NouvelleCle   crée la clé (une fois) et dit quoi mettre sur le serveur
    .\sauvegarder_production.ps1                une sauvegarde maintenant
    .\sauvegarder_production.ps1 -Installer     la tâche planifiée Windows, chaque jour
    .\sauvegarder_production.ps1 -Verifier      restauration d'essai de la dernière sauvegarde (Docker)
    .\sauvegarder_production.ps1 -Desinstaller  retire la tâche planifiée

  La clé : %USERPROFILE%\.nihonjo\cle_sauvegarde.txt (hors du dépôt, comme la
  clé d'envoi du Play Store). Les sauvegardes : OneDrive\Sauvegardes\nihonjo
  si OneDrive existe (une seconde copie hors du poste), sinon
  %USERPROFILE%\Sauvegardes\nihonjo. Jamais dans data\ (CLAUDE.md, règle 2).
  Code de retour : 0 si tout va bien, 1 sinon (la tâche planifiée le note).
#>
[CmdletBinding()]
param(
    [string]$Adresse = 'https://nihonjo.odyvresse.com',
    [string]$Dossier = '',
    [int]$Garder = 30,
    [string]$FichierCle = (Join-Path $env:USERPROFILE '.nihonjo\cle_sauvegarde.txt'),
    [string]$Heure = '12:30',
    [switch]$NouvelleCle,
    [switch]$Installer,
    [switch]$Desinstaller,
    [switch]$Verifier
)

$ErrorActionPreference = 'Stop'
$NomTache = 'Nihonjo - sauvegarde de la base'
$Projet = Split-Path -Parent $PSScriptRoot

if (-not $Dossier) {
    $racine = if ($env:OneDrive -and (Test-Path $env:OneDrive)) { $env:OneDrive } else { $env:USERPROFILE }
    $Dossier = Join-Path $racine 'Sauvegardes\nihonjo'
}
$Journal = Join-Path $Dossier 'journal.txt'

function Noter([string]$texte) {
    $ligne = '{0}  {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $texte
    Write-Host $ligne
    if (Test-Path $Dossier) { Add-Content -Path $Journal -Value $ligne -Encoding UTF8 }
}

# --- La clé, une fois ------------------------------------------------
if ($NouvelleCle) {
    if (Test-Path $FichierCle) {
        Write-Host "Une clé existe déjà : $FichierCle (la supprimer d'abord pour en changer)."
        exit 1
    }
    $octets = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($octets)
    $cle = -join ($octets | ForEach-Object { $_.ToString('x2') })
    New-Item -ItemType Directory -Force -Path (Split-Path $FichierCle) | Out-Null
    Set-Content -Path $FichierCle -Value $cle -Encoding ASCII -NoNewline
    Write-Host "Clé créée : $FichierCle"
    Write-Host ''
    Write-Host 'Sur le serveur, dans www/nihonjo/api/config.local.php, ajouter dans le tableau :'
    Write-Host "    'cle_sauvegarde' => '$cle',"
    Write-Host '(la clé lit TOUTE la base : ne la donner à personne, ne la mettre dans aucun dépôt)'
    exit 0
}

# --- La tâche planifiée ---------------------------------------------
if ($Desinstaller) {
    Unregister-ScheduledTask -TaskName $NomTache -Confirm:$false -ErrorAction SilentlyContinue
    Write-Host "Tâche « $NomTache » retirée."
    exit 0
}
if ($Installer) {
    $arguments = '-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "{0}" -Adresse "{1}" -Dossier "{2}" -Garder {3} -FichierCle "{4}"' -f `
        $PSCommandPath, $Adresse, $Dossier, $Garder, $FichierCle
    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $arguments
    $declencheur = New-ScheduledTaskTrigger -Daily -At $Heure
    # StartWhenAvailable : poste éteint à l'heure dite → la sauvegarde part
    # au prochain démarrage, pas le lendemain. Réessais si le réseau manque.
    $reglages = New-ScheduledTaskSettingsSet -StartWhenAvailable -RunOnlyIfNetworkAvailable `
        -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 30) -ExecutionTimeLimit (New-TimeSpan -Minutes 15)
    Register-ScheduledTask -TaskName $NomTache -Action $action -Trigger $declencheur -Settings $reglages `
        -Description 'Copie quotidienne de la base de production de Nihonjo hors d''OVH (BL-032).' -Force | Out-Null
    Write-Host "Tâche « $NomTache » installée : chaque jour à $Heure (ou au démarrage suivant)."
    Write-Host "Sauvegardes : $Dossier"
    exit 0
}

# --- Restauration d'essai -------------------------------------------
if ($Verifier) {
    $derniere = Get-ChildItem -Path $Dossier -Filter 'nihonjo_*.sqlite' -ErrorAction SilentlyContinue |
        Sort-Object Name | Select-Object -Last 1
    if (-not $derniere) { Noter "ÉCHEC vérification : aucune sauvegarde dans $Dossier"; exit 1 }
    # Le poste n'a pas PHP : l'image php:8.3-cli, la sauvegarde montée en
    # lecture seule. verifier_sauvegarde.php travaille sur une copie.
    $sortie = & docker run --rm `
        -v "${Projet}:/projet:ro" -v "$($derniere.DirectoryName):/sauvegardes:ro" `
        php:8.3-cli php /projet/outils/verifier_sauvegarde.php "/sauvegardes/$($derniere.Name)" 2>&1
    $code = $LASTEXITCODE
    $sortie | ForEach-Object { Write-Host $_ }
    if ($code -eq 0) { Noter "Restauration d'essai réussie : $($derniere.Name)" }
    else { Noter "ÉCHEC restauration d'essai : $($derniere.Name)" }
    exit $code
}

# --- La sauvegarde --------------------------------------------------
try {
    New-Item -ItemType Directory -Force -Path $Dossier | Out-Null
    if (-not (Test-Path $FichierCle)) {
        throw "Pas de clé ($FichierCle) : lancer d'abord avec -NouvelleCle."
    }
    $cle = (Get-Content -Path $FichierCle -Raw).Trim()
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

    $nom = 'nihonjo_{0}.sqlite' -f (Get-Date -Format 'yyyy-MM-dd_HHmm')
    $final = Join-Path $Dossier $nom
    $partiel = "$final.partiel"
    $reponse = Invoke-WebRequest -Uri ($Adresse.TrimEnd('/') + '/api/sauvegarde_auto.php') `
        -Headers @{ 'X-Nihonjo-Cle-Sauvegarde' = $cle } -UseBasicParsing -OutFile $partiel -PassThru -TimeoutSec 300

    $attendue = [string]$reponse.Headers['X-Nihonjo-Sha256']
    $obtenue = (Get-FileHash -Path $partiel -Algorithm SHA256).Hash.ToLower()
    if (-not $attendue) { throw 'Réponse sans empreinte (X-Nihonjo-Sha256) : ce n''est pas la sauvegarde.' }
    if ($attendue.ToLower() -ne $obtenue) { throw "Empreinte différente : fichier abîmé en route ($obtenue)." }
    $entete = [System.Text.Encoding]::ASCII.GetString([System.IO.File]::ReadAllBytes($partiel), 0, 15)
    if ($entete -ne 'SQLite format 3') { throw 'Le fichier reçu n''est pas une base SQLite.' }

    Move-Item -Path $partiel -Destination $final -Force
    $taille = [math]::Round((Get-Item $final).Length / 1KB)
    Noter "Sauvegarde OK : $nom ($taille Ko)"

    # Garder les $Garder plus récentes.
    Get-ChildItem -Path $Dossier -Filter 'nihonjo_*.sqlite' | Sort-Object Name -Descending |
        Select-Object -Skip $Garder | ForEach-Object { Remove-Item $_.FullName -Force; Noter "Ancienne retirée : $($_.Name)" }
    exit 0
}
catch {
    if ($partiel -and (Test-Path $partiel)) { Remove-Item $partiel -Force }
    Noter "ÉCHEC sauvegarde : $($_.Exception.Message)"
    exit 1
}
