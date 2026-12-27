#!/usr/bin/env python3
"""A héber szótár magyar szócikkeit készíti el a `claude -p` (headless Claude Code) segítségével,
tehát a Claude-előfizetés terhére, API-kulcs nélkül.

A szavakat és az előfordulásaikat a helyi adatbázisból olvassa (futó `database` konténer és lefuttatott
`szentiras:import-hebrew` kell hozzá), a szócikkeket a storage/app/private/translation/hebrew mappába írja,
a leggyakoribb szavakkal kezdve. A már elkészült szavakat kihagyja, így megszakítás után újraindítható.

Használat:
  scripts/generate-hebrew-dictionary.py --min-verses 10     a legalább 10 versben előforduló szavak
  scripts/generate-hebrew-dictionary.py --word 1254a,7965   csak ezek a szavak
  scripts/generate-hebrew-dictionary.py --dry-run --limit 3 kiírja a promptot, nem hív modellt
  scripts/generate-hebrew-dictionary.py --check             a kész szócikkekben idézett versek ellenőrzése

Betöltés a helyi adatbázisba:
  php artisan szentiras:generate-hebrew-word-translations --source=filesystem --model=claude-opus-5-6
Betöltés az éles adatbázisba: ./deploy-hebrew-dictionary.sh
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
PROMPTS = ROOT / "resources/prompts"
DEFAULT_OUTPUT = ROOT / "storage/app/private/translation/hebrew"
MAX_CONSECUTIVE_FAILURES = 4
ALL_OCCURRENCES_UP_TO = 25
SAMPLE_OCCURRENCES = 15

# A Szent István Társulati fordítás rövidítésein kívül használt alakok, az ellenőrzéshez.
EXTRA_ABBREVIATIONS = {"MTörv": "DEU", "Jo": "JOL", "Joel": "JOL", "Siral": "LAM", "Rút": "RUT", "Rut": "RUT", "Óz": "HOS"}

WORDS_SQL = """
select json_build_object(
    'strong', w.strong, 'language', w.language, 'lemma', w.lemma, 'transliteration', w.transliteration,
    'part_of_speech', coalesce(w.part_of_speech, '–'), 'gloss', coalesce(w.gloss, '–'),
    'homographs', coalesce((
        select string_agg('H' || h.strong || ' (' || coalesce(h.gloss, '') || ')', ', ' order by h.strong)
        from {p}hebrew_words h
        where h.lemma = w.lemma and h.language = w.language and h.id <> w.id and h.verse_count > 0
    ), 'nincs'),
    'occurrences', (
        select json_agg(json_build_array(v.usx_code, v.chapter, v.verse) order by v.id)
        from {p}hebrew_verse_hebrew_word o
        join {p}hebrew_verses v on v.id = o.hebrew_verse_id
        where o.hebrew_word_id = w.id
    ))
from {p}hebrew_words w
where w.verse_count > 0
order by w.verse_count desc, w.id
"""

BOOKS_SQL = """
select json_build_object('usx', b.usx_code, 'abbrev', b.abbrev, 'translation', t.abbrev)
from {p}books b join {p}translations t on t.id = b.translation_id
where t.abbrev in ('SZIT', 'KNB')
"""


def query(sql: str) -> list[dict]:
    env_file = ROOT / ".env"
    env = env_file.read_text(encoding="utf-8") if env_file.exists() else ""
    match = re.search(r"^DB_PREFIX=[\"']?(\w*)", env, re.MULTILINE)
    result = subprocess.run(
        ["docker", "compose", "exec", "-T", "database", "sh", "-c",
         'psql -v ON_ERROR_STOP=1 -At -U "$POSTGRES_USER" -d "$POSTGRES_DB"'],
        input=sql.format(p=match.group(1) if match else ""), capture_output=True, text=True, cwd=ROOT,
    )
    if result.returncode != 0:
        sys.exit(f"Hiba az adatbázis olvasásakor: {result.stderr.strip()}")
    return [json.loads(line) for line in result.stdout.splitlines() if line]


def occurrence_list(word: dict, abbreviations: dict[str, str]) -> str:
    verses = [f"{abbreviations.get(usx, usx)} {chapter},{verse}" for usx, chapter, verse in word["occurrences"]]
    if len(verses) <= ALL_OCCURRENCES_UP_TO:
        return f"{len(verses)} vers: " + "; ".join(verses)
    step = len(verses) / SAMPLE_OCCURRENCES
    return f"{len(verses)} vers, például: " + "; ".join(verses[int(i * step)] for i in range(SAMPLE_OCCURRENCES))


def user_prompt(word: dict, abbreviations: dict[str, str]) -> str:
    values = {
        "strong_number": word["strong"],
        "language": "bibliai arámi" if word["language"] == "arc" else "bibliai héber",
        "hebrew_word": word["lemma"],
        "transliteration": word["transliteration"],
        "part_of_speech": word["part_of_speech"],
        "gloss": word["gloss"],
        "homographs": word["homographs"],
    }
    template = (PROMPTS / "hebrew_word_translation_user.md").read_text(encoding="utf-8").strip()
    prompt = re.sub(r"\{(\w+)\}", lambda match: values[match.group(1)], template)
    return f"{prompt}\nElőfordulás a héber szövegben: {occurrence_list(word, abbreviations)}"


def system_prompt() -> str:
    parts = ["hebrew_word_translation_system.md", "hebrew_word_translation_batch_system.md"]
    return "\n\n".join((PROMPTS / part).read_text(encoding="utf-8").strip() for part in parts)


def response_schema() -> str:
    text = {"type": "string"}

    def record(properties: dict) -> dict:
        return {"type": "object", "additionalProperties": False, "properties": properties, "required": list(properties)}

    meanings = {"type": "array", "items": record({"meaning": text, "explanation": text})}
    entry = record({"strong": text, "word": text, "meanings": meanings, "etymology": text, "notes": text})
    return json.dumps(record({"entries": {"type": "array", "items": entry}}))


def entry_path(strong: str, options: argparse.Namespace) -> Path:
    return options.output / f"{strong}_{options.model}.json"


def generate(words: list[dict], abbreviations: dict[str, str], options: argparse.Namespace) -> bool:
    options.output.mkdir(parents=True, exist_ok=True)
    system, schema = system_prompt(), response_schema()
    # A hívások ne örököljék az esetleg körülöttük futó Claude Code-munkamenet beállításait.
    env = {k: v for k, v in os.environ.items() if k == "CLAUDE_CONFIG_DIR" or not k.startswith("CLAUDE")}
    batches = [words[i:i + options.batch] for i in range(0, len(words), options.batch)]
    failures: list[str] = []

    def run(batch: list[dict]) -> tuple[int, int]:
        if len(failures) >= MAX_CONSECUTIVE_FAILURES:
            return 0, 0
        started = time.time()
        try:
            result = subprocess.run(
                ["claude", "-p", "--model", options.model, "--effort", options.effort, "--system-prompt", system,
                 "--json-schema", schema, "--output-format", "json", "--tools", "", "--strict-mcp-config",
                 "--setting-sources", "", "--no-session-persistence"],
                input="\n\n".join(user_prompt(word, abbreviations) for word in batch),
                capture_output=True, text=True, cwd=empty_directory, env=env, timeout=600,
            )
            response = json.loads(result.stdout)
            if response.get("is_error") or not response.get("structured_output"):
                raise RuntimeError(str(response.get("result"))[:300])
        except Exception as error:
            failures.append(batch[0]["strong"])
            print(f"HIBA (H{batch[0]['strong']} kezdetű köteg): {str(error)[:400]}", file=sys.stderr, flush=True)
            return 0, 0
        failures.clear()

        missing = {word["strong"] for word in batch}
        for entry in response["structured_output"]["entries"]:
            strong = entry.pop("strong").removeprefix("H")
            if strong in missing and entry["meanings"]:
                entry_path(strong, options).write_text(
                    json.dumps(entry, ensure_ascii=False, indent=4), encoding="utf-8")
                missing.discard(strong)
        saved, tokens = len(batch) - len(missing), response["usage"]["output_tokens"]
        note = f", kimaradt: {', '.join(sorted(missing))}" if missing else ""
        print(f"{saved}/{len(batch)} szó, {tokens} kimeneti token, {time.time() - started:.0f} mp{note}", flush=True)
        return saved, tokens

    with tempfile.TemporaryDirectory() as empty_directory, ThreadPoolExecutor(options.jobs) as pool:
        results = list(pool.map(run, batches))
    saved = sum(result[0] for result in results)
    print(f"Elkészült {saved}/{len(words)} szó, {sum(result[1] for result in results)} kimeneti token.")
    if saved < len(words):
        print("A hiányzó szavakhoz indítsd újra a szkriptet.")
    return saved == len(words)


def check(words: list[dict], books: list[dict], options: argparse.Namespace) -> bool:
    """A jelentések magyarázatában idézett versekben szerepelnie kell a szónak."""
    usx_codes = {book["abbrev"]: book["usx"] for book in books} | EXTRA_ABBREVIATIONS
    citation = re.compile(r"(?:([12]?M?[A-ZÁÉÍÓÖŐÚÜŰ][a-záéíóöőúüű]+) )?(\d+),(\d+(?:[.–-]\d+)*)")
    entries = found = 0
    problems = []
    for word in words:
        path = entry_path(word["strong"], options)
        if not path.exists():
            continue
        entries += 1
        occurrences = {tuple(occurrence) for occurrence in word["occurrences"]}
        for meaning in json.loads(path.read_text(encoding="utf-8"))["meanings"]:
            usx = None
            for book, chapter, verses in citation.findall(meaning["explanation"]):
                usx = usx_codes.get(book) if book else usx
                for part in verses.split("."):
                    bounds = [int(number) for number in re.split("[–-]", part)]
                    if any((usx, int(chapter), verse) in occurrences for verse in range(bounds[0], bounds[-1] + 1)):
                        found += 1
                    else:
                        problems.append(f"H{word['strong']}: {book or usx} {chapter},{part}")
    print(f"{entries} szócikk, {found} idézett versben szerepel a szó, {len(problems)} helyen nem található.")
    print("\n".join(problems))
    return not problems


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--word", help="vesszővel elválasztott bővített Strong-számok")
    parser.add_argument("--min-verses", type=int, default=1, help="legalább ennyi versben előforduló szavak")
    parser.add_argument("--limit", type=int, help="legfeljebb ennyi új szó")
    parser.add_argument("--model", default="claude-opus-5-6", help="a teljes modellnév, a fájlnevek része")
    parser.add_argument("--effort", default="low")
    parser.add_argument("--batch", type=int, default=10, help="szavak száma hívásonként")
    parser.add_argument("--jobs", type=int, default=4, help="párhuzamos hívások száma")
    parser.add_argument("--output", type=Path, default=DEFAULT_OUTPUT, help="a szócikkek mappája")
    parser.add_argument("--dry-run", action="store_true")
    parser.add_argument("--check", action="store_true")
    options = parser.parse_args()

    books = query(BOOKS_SQL)
    abbreviations = {book["usx"]: book["abbrev"] for book in books if book["translation"] == "SZIT"}
    selected = {strong.strip() for strong in options.word.split(",")} if options.word else None
    words = [
        word for word in query(WORDS_SQL)
        if len(word["occurrences"]) >= options.min_verses and (selected is None or word["strong"] in selected)
    ]
    if options.check:
        return 0 if check(words, books, options) else 1

    words = [word for word in words if not entry_path(word["strong"], options).exists()][:options.limit]
    if options.dry_run:
        print(system_prompt(), *(user_prompt(word, abbreviations) for word in words), sep="\n\n")
        return 0
    print(f"{len(words)} szó vár generálásra.", flush=True)
    return 0 if generate(words, abbreviations, options) else 1


if __name__ == "__main__":
    sys.exit(main())
