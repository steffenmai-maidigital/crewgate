#!/usr/bin/env python3
"""
Prüft lang/*.json: gültiges JSON, keine doppelten Schlüssel, in jeder Sprache dieselben
Schlüssel und in jeder Übersetzung dieselben Platzhalter (:name) wie im deutschen Text.

Checks lang/*.json: valid JSON, no duplicate keys, the same keys in every language and
the same placeholders (:name) in every translation as in the German text.
"""
import json
import pathlib
import re
import sys

PLACEHOLDER = re.compile(r"(?<![\w:]):([a-z][a-z_]*)")
errors = []


def unique(pairs):
    seen = set()
    for key, _ in pairs:
        if key in seen:
            errors.append(f"doppelter Schlüssel / duplicate key: {key[:80]}")
        seen.add(key)
    return dict(pairs)


files = sorted(pathlib.Path("lang").glob("*.json"))
if not files:
    errors.append("keine Sprachdateien gefunden, bitte im Hauptordner starten / no language files found, please run in the main folder")
data = {}
for f in files:
    try:
        data[f.name] = json.loads(f.read_text(encoding="utf-8"), object_pairs_hook=unique)
    except ValueError as e:
        errors.append(f"{f}: kein gültiges JSON / invalid JSON: {e}")

everything = set().union(*data.values()) if data else set()
for name, texts in data.items():
    for key in sorted(everything - set(texts)):
        errors.append(f"{name}: fehlt / missing: {key[:80]}")
    for key, text in texts.items():
        if str(text) and set(PLACEHOLDER.findall(key)) != set(PLACEHOLDER.findall(str(text))):
            errors.append(f"{name}: andere Platzhalter / different placeholders: {key[:80]}")

print(f"{len(files)} Sprachdateien, {len(everything)} Texte / language files, texts")
for e in errors:
    print("  " + e)
sys.exit(1 if errors else 0)
