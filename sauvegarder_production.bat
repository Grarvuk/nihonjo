@echo off
setlocal EnableExtensions
:: ===================================================================
::  Nihonjo - sauvegarde de la base de PRODUCTION hors d'OVH (BL-032)
::
::  Telecharge une copie de la base en ligne (tous les comptes) dans
::  OneDrive\Sauvegardes\nihonjo (ou %USERPROFILE%\Sauvegardes\nihonjo),
::  garde les 30 dernieres. Le travail est fait par
::  outils\sauvegarder_production.ps1 ; le detail :
::  doc_pour_agents\sauvegarde.md.
::
::    sauvegarder_production.bat               une sauvegarde maintenant
::    sauvegarder_production.bat cle           cree la cle (une fois)
::    sauvegarder_production.bat installer     tache planifiee quotidienne
::    sauvegarder_production.bat verifier      restauration d'essai (Docker)
::    sauvegarder_production.bat desinstaller  retire la tache planifiee
::
::  Texte sans accents : la console Windows les affiche mal.
:: ===================================================================
cd /d "%~dp0"
set "ComSpec=%SystemRoot%\System32\cmd.exe"
set "PS=powershell -NoProfile -ExecutionPolicy Bypass -File outils\sauvegarder_production.ps1"

if /i "%~1"=="cle" goto cle
if /i "%~1"=="installer" goto installer
if /i "%~1"=="verifier" goto verifier
if /i "%~1"=="desinstaller" goto desinstaller
%PS%
goto fin
:cle
%PS% -NouvelleCle
goto fin
:installer
%PS% -Installer
goto fin
:verifier
%PS% -Verifier
goto fin
:desinstaller
%PS% -Desinstaller
:fin
set "CODE=%ERRORLEVEL%"
pause
exit /b %CODE%
