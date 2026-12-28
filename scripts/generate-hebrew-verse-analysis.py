#!/usr/bin/env python3
"""A héber versek szakaszonkénti magyar elemzését készíti el a `claude -p` (headless Claude Code)
segítségével, a Claude-előfizetés terhére: az esetleges API-kulcsot a hívások nem kapják meg.

Futó `app` és `database` konténer kell hozzá. A kész fejezeteket kihagyja, így újraindítható.
Kimenet: storage/app/private/hebrew/verse-analysis/WLC/hu/v1/{USX}_{fejezet}.json

Használat:
  scripts/generate-hebrew-verse-analysis.py GEN_1 PSA_23 JON_1
  scripts/generate-hebrew-verse-analysis.py --force GEN_1     a kész fejezetet is újra elkészíti
  scripts/generate-hebrew-verse-analysis.py --trial /tmp/proba --model claude-sonnet-5-6 GEN_1
                                                              próba: az oldalt nem érinti
"""

import argparse
import json
import os
import re
import subprocess
import sys
import tempfile
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PROMPT = ROOT / "resources/prompts/hebrew_verse_analysis_semantic.md"
SCHEMA = ROOT / "resources/prompts/hebrew_verse_analysis_semantic_schema.json"
OUTPUT = ROOT / "storage/app/private/hebrew/verse-analysis/WLC/hu/v1"
ATTEMPTS = 3
# A fő jelentés az első olyan fordításból való, amelyikben megvan a vers.
TRANSLATIONS = ["KNB", "SZIT", "RUF"]


def artisan(*arguments: str, stdin: str = "") -> str:
    result = subprocess.run(["docker", "compose", "exec", "-T", "app", "php", "artisan", *arguments],
                            input=stdin, capture_output=True, text=True, cwd=ROOT)
    if result.returncode != 0:
        raise RuntimeError((result.stdout + result.stderr).strip()[:600])
    return result.stdout


def problem(source: dict, verses: list[dict]) -> str | None:
    """A leggyakoribb hibák, hogy csak a hibás részt kelljen újrakérni; a teljes ellenőrzés a mentéskor fut."""
    if [verse["verse"] for verse in verses] != [verse["verse"] for verse in source["verses"]]:
        return "eltérő versszámok"
    for expected, verse in zip(source["verses"], verses):
        indexes = sorted(index for segment in verse["segments"] for index in segment["wordIndexes"])
        if indexes != list(range(len(expected["words"]))):
            return f"a {verse['verse']}. vers szavai nincsenek pontosan lefedve"
    return None


def words_of(text: str) -> list[str]:
    return re.findall(r"\w+", text.lower())


def is_supported(alternative: dict, translations: dict[str, str]) -> bool:
    """Az olvasat szavai (az elejére tett „és” nélkül) egymás után, betű szerint a megadott fordításban állnak."""
    text = " ".join(words_of(alternative["text"]))
    translation = f" {' '.join(words_of(translations.get(alternative['translation'], '')))} "
    return bool(text) and any(f" {form} " in translation for form in (text, text.removeprefix("és ")))


def missing_words(meaning: str, translation: str) -> list[str]:
    """A jelentésnek azok a szavai, amelyek ebben az alakban nem szerepelnek a fordításban."""
    known = {"és", *words_of(translation)}
    return [word for word in words_of(meaning) if word not in known]


def unsupported_meanings(source: dict, verses: list[dict]) -> list[str]:
    lines = []
    for expected, verse in zip(source["verses"], verses):
        base = next((name for name in TRANSLATIONS if name in expected["translations"]), "")
        for segment in verse["segments"]:
            translation = segment.get("translation", base)
            if missing := missing_words(segment["meaning"], expected["translations"].get(translation, "")):
                lines.append(f"{verse['verse']}. vers, {segment['wordIndexes']}, {translation}: „{segment['meaning']}” ({', '.join(missing)})")
    return lines


def keep_supported_alternatives(source: dict, verses: list[dict]) -> list[str]:
    """Kiveszi azokat az olvasatokat, amelyek nem a megadott fordításokból valók, és felsorolja őket."""
    dropped = []
    for expected, verse in zip(source["verses"], verses):
        for segment in verse["segments"]:
            kept = []
            for alternative in segment.pop("alternatives", []):
                if not is_supported(alternative, expected["translations"]):
                    dropped.append(f"{verse['verse']}. vers: {alternative['text']} ({alternative['translation']})")
                elif alternative["text"] not in [segment["meaning"], *kept]:
                    kept.append(alternative["text"])
            if kept:
                segment["alternatives"] = kept
    return dropped


def without_sources(verses: list[dict]) -> list[dict]:
    """A mentett fájlba nem kerül be, melyik fordításból való a jelentés."""
    return [
        {"verse": verse["verse"],
         "segments": [{k: v for k, v in segment.items() if k != "translation"} for segment in verse["segments"]]}
        for verse in verses
    ]


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("chapters", nargs="+", help="fejezetek, pl. GEN_1")
    parser.add_argument("--model", default="claude-opus-5-6")
    parser.add_argument("--effort", default="medium")
    parser.add_argument("--words", type=int, default=180, help="szavak száma hívásonként")
    parser.add_argument("--jobs", type=int, default=4, help="párhuzamos hívások száma")
    parser.add_argument("--force", action="store_true")
    parser.add_argument("--trial", type=Path, help="ebbe a mappába írja az eredményt, az oldalon nem jelenik meg")
    options = parser.parse_args()

    system = PROMPT.read_text(encoding="utf-8").strip()
    schema = json.dumps(json.loads(SCHEMA.read_text(encoding="utf-8")))
    env = {k: v for k, v in os.environ.items()
           if k == "CLAUDE_CONFIG_DIR" or not k.startswith(("CLAUDE", "ANTHROPIC"))}

    def analyse(source: dict) -> tuple[list[dict], list[str], int, float]:
        """A versek, a fordításokban nem található jelentések, a kimeneti tokenek száma és az API-n számolt ár dollárban."""
        error = ""
        tokens = 0
        cost = 0.0
        best = None
        prompt = json.dumps(source, ensure_ascii=False)
        for _ in range(ATTEMPTS):
            corrections = "\n\nJavítandó szakaszok, zárójelben a fordításokból hiányzó szavakkal:\n" + "\n".join(best[1]) if best else ""
            result = subprocess.run(
                ["claude", "-p", "--model", options.model, "--effort", options.effort, "--system-prompt", system,
                 "--json-schema", schema, "--output-format", "json", "--tools", "", "--strict-mcp-config",
                 "--setting-sources", "", "--no-session-persistence"],
                input=prompt + corrections, capture_output=True, text=True,
                cwd=empty_directory, env=env, timeout=900,
            )
            try:
                response = json.loads(result.stdout)
            except json.JSONDecodeError:
                error = (result.stderr or result.stdout)[:400]
                continue
            tokens += response.get("usage", {}).get("output_tokens", 0)
            cost += response.get("total_cost_usd", 0)
            if response.get("is_error") or not response.get("structured_output"):
                error = str(response.get("result"))[:400]
                continue
            verses = response["structured_output"]["verses"]
            error = problem(source, verses)
            if error is not None:
                continue
            unsupported = unsupported_meanings(source, verses)
            is_improved = best is None or len(unsupported) < len(best[1])
            if is_improved:
                best = (verses, unsupported)
            if not unsupported or not is_improved:
                break
        if best is None:
            raise RuntimeError(error)
        return *best, tokens, cost

    def process(key: str) -> bool:
        if (OUTPUT / f"{key}.json").exists() and not options.force and not options.trial:
            print(f"{key}: már kész", flush=True)
            return True
        usx, chapter = key.split("_")
        started = time.time()
        try:
            sources = json.loads(artisan(
                "szentiras:export-hebrew-verse-analysis-context", usx, chapter, f"--words={options.words}",
                f"--translations={','.join(TRANSLATIONS)}"))
            results = list(calls.map(analyse, sources))
            dropped = [line for source, (verses, *_) in zip(sources, results)
                       for line in keep_supported_alternatives(source, verses)]
            semantic = {"verses": [verse for verses, *_ in results for verse in verses]}
            if options.trial:
                options.trial.mkdir(parents=True, exist_ok=True)
                (options.trial / f"{key}.json").write_text(json.dumps(semantic, ensure_ascii=False, indent=1), encoding="utf-8")
            else:
                artisan("szentiras:store-hebrew-verse-analysis", usx, chapter, "-",
                        f"--created-by={options.model}", stdin=json.dumps({"verses": without_sources(semantic["verses"])}, ensure_ascii=False))
        except Exception as error:
            print(f"{key}: HIBA: {error}", file=sys.stderr, flush=True)
            return False
        words = sum(len(verse["words"]) for source in sources for verse in source["verses"])
        lines = [f"{key}: {len(semantic['verses'])} vers, {words} szó, {len(sources)} rész, "
                 f"{sum(result[2] for result in results)} kimeneti token, "
                 f"API-áron {sum(result[3] for result in results):.2f} $, {time.time() - started:.0f} mp"]
        lines += [f"  kihagyott olvasat, {line}" for line in dropped]
        lines += [f"  nincs a fordításokban, {line}" for _, unsupported, *_ in results for line in unsupported]
        print("\n".join(lines), flush=True)
        return True

    with (tempfile.TemporaryDirectory() as empty_directory, ThreadPoolExecutor(options.jobs) as calls,
          ThreadPoolExecutor(options.jobs) as chapters):
        failed = not all(list(chapters.map(process, options.chapters)))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
