#!/usr/bin/env python3
"""Check the licences of a project's third-party libraries against the house rule (skill reuse-before-building).

The rule: a library must be usable for commercial work without owing anything. Allowed: permissive licences (MIT, BSD,
Apache-2.0, ISC…; their only duty is to keep the copyright notice). Refused: copyleft (GPL, AGPL, LGPL, MPL, EPL…),
« source available » (SSPL, BUSL, Elastic, Commons Clause), non-commercial or no-derivatives, proprietary, unknown.
Weak copyleft (LGPL, MPL, EPL, CDDL) is tolerated only when the package is used UNMODIFIED, as a separate library
(its duties then cost nothing: keep its notice, its source is the public upstream); it is listed as « weak-copyleft »,
never an error. Editing the code of such a package, or copying it into the project, is refused.
A licence that is free only under a revenue threshold is tolerated only when the threshold is HIGH and written in the
register (doc_for_agents/third-party-licenses.md) : it is listed as « threshold » for a human to judge.

Reads what is installed, without network:
  - npm: every package-lock.json (lockfile v2/v3 carries each package's licence and whether it is dev-only);
  - Python: every *.dist-info/METADATA under a virtual environment or site-packages folder found in the project;
  - PHP: vendor/composer/installed.json.
Dev-only packages (tests, build tools) do not ship with the product: a refused licence there is a warning, not an error.

Usage: python scripts/check_licenses.py [project folder] [--markdown FILE] [--quiet]
Exit code 1 when a SHIPPED package has a refused or unknown licence.
"""
import argparse
import json
import os
import re
import sys
from pathlib import Path

ALLOWED = {
    "MIT", "MIT-0", "ISC", "BSD-2-CLAUSE", "BSD-3-CLAUSE", "0BSD", "APACHE-2.0", "ZLIB", "UNLICENSE", "CC0-1.0",
    "WTFPL", "PYTHON-2.0", "PSF-2.0", "BLUEOAK-1.0.0", "CC-BY-3.0", "CC-BY-4.0", "BSL-1.0", "UPL-1.0", "X11", "HPND",
    "OFL-1.1", "UFL-1.0", "PUBLIC DOMAIN", "BSD", "APACHE", "APACHE 2.0", "APACHE LICENSE 2.0", "MIT LICENSE", "ISC LICENSE",
    "CNRI-PYTHON", "BSD LICENSE", "3-CLAUSE BSD LICENSE", "NEW BSD LICENSE", "SIMPLIFIED BSD LICENSE", "PSF", "ZPL-2.1",
}
WEAK_RE = re.compile(r"\b(LGPL|MPL|EPL|CDDL)", re.I)  # weak copyleft: tolerated only unmodified, as a separate package
REFUSED_RE = re.compile(r"\b(A?GPL|EUPL|OSL|SSPL|BUSL|BSL-1\.1|ELASTIC|COMMONS[ -]CLAUSE|CC-BY-NC|"
                        r"CC-BY-ND|CC-BY-SA|NONCOMMERCIAL|UNLICENSED|PROPRIETARY|SEE LICENSE IN)", re.I)
THRESHOLD_RE = re.compile(r"\b(POLYFORM|FSL-|FAIR SOURCE|REVENUE|SMALL[- ]BUSINESS)", re.I)
CLASSIFIERS = {  # Python « License :: … » classifiers
    "MIT License": "MIT", "BSD License": "BSD", "Apache Software License": "Apache-2.0", "ISC License (ISCL)": "ISC",
    "Python Software Foundation License": "PSF-2.0", "The Unlicense (Unlicense)": "Unlicense", "Public Domain": "Public Domain",
    "Mozilla Public License 2.0 (MPL 2.0)": "MPL-2.0", "GNU General Public License v3 (GPLv3)": "GPL-3.0",
    "GNU General Public License v2 (GPLv2)": "GPL-2.0", "GNU Lesser General Public License v3 (LGPLv3)": "LGPL-3.0",
    "GNU Lesser General Public License v2 or later (LGPLv2+)": "LGPL-2.0+", "GNU Affero General Public License v3": "AGPL-3.0",
    "Zope Public License": "ZPL-2.1", "zlib/libpng License": "Zlib", "Historical Permission Notice and Disclaimer (HPND)": "HPND",
}
SKIP_DIRS = {".git", "dist", "build", "__pycache__", ".cache"}


def verdict(expression: str) -> str:
    """allowed | weak-copyleft | threshold | refused | unknown, for an SPDX-like expression (« A OR B » = the best, « A AND B » = the worst)."""
    e = (expression or "").strip().strip("()")
    if not e:
        return "unknown"
    if re.search(r"\s+OR\s+", e, re.I):
        parts = [verdict(p) for p in re.split(r"\s+OR\s+", e, flags=re.I)]
        return next((v for v in ("allowed", "weak-copyleft", "threshold", "unknown", "refused") if v in parts), "unknown")
    if re.search(r"\s+AND\s+", e, re.I):
        parts = [verdict(p) for p in re.split(r"\s+AND\s+", e, flags=re.I)]
        return next((v for v in ("refused", "unknown", "threshold", "weak-copyleft", "allowed") if v in parts), "unknown")
    if THRESHOLD_RE.search(e):
        return "threshold"
    if WEAK_RE.search(e) and not re.search(r"\bGPL", re.sub(r"LGPL", "", e, flags=re.I), re.I):
        return "weak-copyleft"
    if REFUSED_RE.search(e):
        return "refused"
    cle = re.sub(r"\s+WITH\s+.*$", "", e, flags=re.I).strip().upper()
    if cle in ALLOWED or cle.replace(" ", "-") in ALLOWED:
        return "allowed"
    if re.fullmatch(r"(THE )?(MIT|BSD|APACHE|ISC)\b.*", cle) and len(cle) < 60:
        return "allowed"
    return "unknown"


def _walk(root: Path, name: str):
    """Files called `name` under root; skips SKIP_DIRS and the inside of node_modules (package-lock.json lists it)."""
    for dossier, sous, fichiers in os.walk(root):
        sous[:] = [d for d in sous if d not in SKIP_DIRS and d != "node_modules"]
        if name in fichiers:
            yield Path(dossier) / name


TEXT_HINTS = [  # licence named only in a LICENSE / README file: well-known opening words
    (re.compile(r"MIT License|Permission is hereby granted, free of charge", re.I), "MIT"),
    (re.compile(r"Apache License,?\s+Version 2\.0", re.I), "Apache-2.0"),
    (re.compile(r"ISC License|Permission to use, copy, modify, and/or distribute", re.I), "ISC"),
    (re.compile(r"Redistribution and use in source and binary forms", re.I), "BSD"),
]


def _license_from_text(folder: Path) -> str:
    for f in sorted(folder.glob("*")):
        if not f.is_file() or not re.match(r"(licen[cs]e|copying|readme)", f.name, re.I):
            continue
        try:
            texte = f.read_text(encoding="utf-8", errors="replace")
        except OSError:
            continue
        if f.name.lower().startswith("readme"):  # only its « License » section
            m = re.search(r"#+\s*licen[cs]e[^\n]*\n(.{0,600})", texte, re.I | re.S)
            texte = m.group(1) if m else ""
        if re.search(r"\bA?GPL|General Public License", texte[:600], re.I):
            return ""
        for motif, nom in TEXT_HINTS:
            if motif.search(texte[:2000]):
                return nom
    return ""


def _installed_license(package_json: Path):
    try:
        data = json.loads(package_json.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return ""
    lic = data.get("license") or data.get("licenses") or _license_from_text(package_json.parent)
    if isinstance(lic, list):  # old form: [{"type": "MIT"}, …] = a choice
        lic = " OR ".join(x.get("type", "") if isinstance(x, dict) else str(x) for x in lic)
    return lic


def npm(root: Path) -> list[dict]:
    out = []
    for lock in _walk(root, "package-lock.json"):
        if "node_modules" in lock.parts:
            continue
        try:
            data = json.loads(lock.read_text(encoding="utf-8"))
        except (OSError, ValueError):
            continue
        for chemin, p in (data.get("packages") or {}).items():
            if not chemin or "node_modules/" not in chemin:
                continue
            nom = chemin.rsplit("node_modules/", 1)[1]
            lic = p.get("license") or ""
            if not lic:  # older lockfiles omit it: read the installed package.json
                lic = _installed_license(lock.parent / chemin / "package.json")
            if isinstance(lic, dict):
                lic = lic.get("type", "")
            out.append({"source": f"npm ({lock.parent.relative_to(root).as_posix() or '.'})", "name": nom, "version": p.get("version", ""),
                        "license": str(lic), "dev": bool(p.get("dev") or p.get("devOptional"))})
    return out


def python(root: Path) -> list[dict]:
    out, vus = [], set()
    for meta in _walk(root, "METADATA"):
        if not meta.parent.name.endswith(".dist-info") or "site-packages" not in meta.parts:
            continue
        try:
            texte = meta.read_text(encoding="utf-8", errors="replace").split("\n\n", 1)[0]
        except OSError:
            continue
        champs = {}
        for ligne in texte.splitlines():
            if ": " in ligne:
                k, v = ligne.split(": ", 1)
                champs.setdefault(k, []).append(v)
        nom, version = (champs.get("Name") or ["?"])[0], (champs.get("Version") or [""])[0]
        if (nom.lower(), version) in vus:
            continue
        vus.add((nom.lower(), version))
        lic = (champs.get("License-Expression") or [""])[0]
        if not lic:
            classes = [CLASSIFIERS.get(c.split(" :: ")[-1], c.split(" :: ")[-1]) for c in champs.get("Classifier", []) if c.startswith("License ::")]
            classes = [c for c in classes if c not in ("OSI Approved",)]
            lic = " OR ".join(dict.fromkeys(classes)) if classes else (champs.get("License") or [""])[0]
        if len(lic) > 80:  # the whole licence text pasted in « License: »: keep its first words
            lic = lic[:80]
        out.append({"source": "python", "name": nom, "version": version, "license": lic, "dev": False})
    return out


def php(root: Path) -> list[dict]:
    out = []
    for f in _walk(root, "installed.json"):
        if f.parent.name != "composer":
            continue
        try:
            data = json.loads(f.read_text(encoding="utf-8"))
        except (OSError, ValueError):
            continue
        paquets = data.get("packages", data) if isinstance(data, dict) else data
        dev = set(data.get("dev-package-names", [])) if isinstance(data, dict) else set()
        for p in paquets:
            out.append({"source": "composer", "name": p.get("name", "?"), "version": p.get("version", ""),
                        "license": " OR ".join(p.get("license") or []), "dev": p.get("name") in dev})
    return out


def scan(root: Path) -> list[dict]:
    paquets = npm(root) + python(root) + php(root)
    for p in paquets:
        p["verdict"] = verdict(p["license"])
    return sorted(paquets, key=lambda p: (p["verdict"] == "allowed", p["dev"], p["source"], p["name"].lower()))


def markdown(paquets: list[dict]) -> str:
    compte = {}
    for p in paquets:
        compte[p["verdict"]] = compte.get(p["verdict"], 0) + 1
    lignes = ["| Verdict | Count |", "| --- | --- |"] + [f"| {k} | {v} |" for k, v in sorted(compte.items())]
    a_voir = [p for p in paquets if p["verdict"] != "allowed"]
    if a_voir:
        lignes += ["", "| Package | Version | Source | Licence | Shipped? | Verdict |", "| --- | --- | --- | --- | --- | --- |"]
        lignes += [f"| {p['name']} | {p['version']} | {p['source']} | {p['license'] or '(none)'} | {'no (dev)' if p['dev'] else 'yes'} | {p['verdict']} |" for p in a_voir]
    return "\n".join(lignes) + "\n"


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    ap.add_argument("projet", nargs="?", default=".")
    ap.add_argument("--markdown", help="write the summary table to this file")
    ap.add_argument("--quiet", action="store_true")
    a = ap.parse_args()
    paquets = scan(Path(a.projet).resolve())
    texte = markdown(paquets)
    if a.markdown:
        Path(a.markdown).write_text(texte, encoding="utf-8")
    if not a.quiet:
        sys.stdout.write(texte)
    bloquants = [p for p in paquets if not p["dev"] and p["verdict"] in ("refused", "unknown")]
    if not a.quiet:
        print(f"\n{len(paquets)} package(s); {len(bloquants)} shipped with a refused or unknown licence.")
    return 1 if bloquants else 0


if __name__ == "__main__":
    sys.exit(main())
