# Káldi 1626 aloldal – terv

Készült: 2027-01-01. Állapot: az 1. ütem (Újszövetség, szöveg) elkészült, a honlapra még nem került ki.

## Cél

Önálló aloldal (`/kaldi-1626`), ahol az 1626-os első kiadás betűhű szövege (Junicode betűvel) egymás mellett olvasható

- az eredeti nyomtatvány oldalképével, és
- egy választható fordítással: Káldi–Tárkányi (KAL), KNB vagy SZIT.

Kuriózum, nem olvasásra szánt fordítás. Ezért nem kerül be a fordításválasztóba, a keresőbe, az API-ba és az MCP-be.

## Amit a források ellenőrzése mutatott

### Szöveg: használható, de csak az Újszövetség van meg

Forrás: [nytud/parallelbible](https://github.com/nytud/parallelbible), `Kaldi_b.tsv` (betűhű) és `Kaldi_n.tsv` (normalizált).

- **Licenc: CC BY-SA 4.0.** A Káldi nincs a jogi okból kihagyott három szöveg között. (A README linkje tévesen a CC BY-ra mutat, a `LICENSE` fájl és a felirat BY-SA.)
- **Terjedelem:** 9286 vers. A teljes Újszövetség (7950), továbbá Manassze imája, 3. és 4. Ezdrás (1336). **A többi ószövetségi könyv nincs benne.**
- **Jelölések:** `@@` = sorvégen elválasztott szó (a szavak közti sortöréseket a korpusz nem jelöli, ezért soronkénti nézet nem készíthető belőle), `==` = a nyomtatványban egybeírt szavak . Az írásjelek előtt szóköz áll. Oldalszám vagy oldaltörés **nincs** benne.
- **Kettőzött m, n:** a korpusz egyenes vonalat ír (m̄, n̄), a nyomtatványban hullámos; betöltéskor m̃, ñ lesz belőle. A magánhangzók fölött egyenes marad.
- **Betűkészlet:** ſ, oͤ/uͤ (U+0364), rövidítésjelek (ē, ō, n̄), æ. A `ˊ` (U+02CA) az oͤˊ/uͤˊ, vagyis a hosszú ő/ű jele. A nyomtatványban a kis e és a vessző egymás mellett áll a betű fölött. Betöltéskor U+0301-re cseréljük, a két jelet pedig a betűfájl rajzolja egymás mellé (`scripts/build-kaldi1626-font.py`).

### Oldalkép: van, közölhető

Forrás: [REAL-R 736](https://real-r.mtak.hu/736/), az MTA könyvtárának Ráth 122 jelzetű példánya, RMNy 1352. Egyetlen PDF, 200 dpi, 1,0 GB.

A [REAL-R szabályzata](https://real-r.mtak.hu/policies.html) szerint engedély nélkül reprodukálható és megjeleníthető oktatási vagy nonprofit célra, ha

- szerepelnek a teljes könyvészeti adatok és a REAL-R rekord linkje,
- a tartalom változatlan marad,
- nem robot gyűjti be (*„Full items must not be harvested by robots”*).

A feltételek teljesíthetők, részletek lent, „Az oldalképek feltételei” alatt.

### Betű

A Junicode 2.226 SIL Open Font License alatt van. Minden szükséges jel megvan benne. A teljes webfont 1,0 MB, próbaszűkítéssel 125 KB.

### Versszámozás

Az 1626-os szöveg számozása majdnem azonos a mai fordításokéval:

| Összevetve | Csak 1626-ban | Csak a másikban | Érintett fejezet |
|---|---|---|---|
| KNB, SZIT | 1 | 8 | 9 |
| KAL (1865) | 16 | 10 | 22 |

- Az eltérések kézzel felvehetők egy kis táblázatba. Ahol Káldi két verset egybevont (pl. Jak 1,18), ott a párhuzamos sor is összevonandó.
- Azonos versszám mögött is lehet eltérő beosztás. Az érintett fejezeteket ezért el kell olvasni, nem elég számolni.
- `Mt 16,39` a korpusz hibája: valójában a „XVI. Rész” fejezetcím.

### A szentiras.hu állása

A [`kaldi1626`](https://szentiras.hu/biblia/kaldi1626) már kint van, jelenleg a négy evangéliummal. A szövegük részletekben eltér a nytud-étól (ö áll oͤ helyett, több a feloldatlan rövidítés), ezért valószínűleg saját átírás. Nem vesszük át.

Amiben mi többet adnánk: teljes Újszövetség, oldalkép, korhű betűkép.

## A felület

Egy fejezet egy oldal: `/kaldi-1626/Mt 2`.

**Asztali gépen két hasáb.** Balra mindig az 1626-os szöveg. A jobb hasáb tartalma választható: *Oldalkép*, *Káldi–Tárkányi*, *KNB* vagy *SZIT*. Három hasáb csak széles képernyőn, külön bekapcsolva.

- **Fordítással:** versenként egymás mellé igazított sorok.
- **Oldalképpel:** oldalanként egymás mellett az ott kezdődő versek és az oldal képe. Egy méret van (1100 képpont széles), a képre kattintva ez nyílik meg önállóan.

**Telefonon egy hasáb:** a fordítás a vers alatt, az oldalkép az oldal szövege alatt.

**Szövegkapcsoló** (az alapnézet betűhű):

- *Betűhű / mai helyesírás* – a mai a `Kaldi_n` szövege. Ez segít a legtöbbet annak, aki nem szokott hozzá a régi betűkhöz.

**Nyitóoldal:** rövid, tényszerű bevezető, könyvlista, a jelek magyarázata (ſ, oͤ, ē), források és licencek.

**Honnan érhető el:** a KAL nyitóoldaláról és a fordítások listájából egy-egy linkkel. A menüben külön pont, a főoldalon külön kártya.

## Megvalósítás

A héber oldal (`/WLC`) mintáját követi: külön tábla, külön vezérlő, a fordítás `?compare=` paraméterrel.

1. **Adatok:** `kaldi1626_verses` tábla (`usx_code`, `chapter`, `verse`, `original`, `normalized`). A jeleket betöltéskor oldjuk fel. Az oldalszám a 2. ütemben kerül hozzá.
2. **Betöltés:** `szentiras:import-kaldi-1626`. Könyvnevek átváltása USX-re, a `Mt 16,39` kihagyása, ellenőrzött versszám.
3. **Megjelenítés:** egy szolgáltatás alakítja a jelölt szöveget olvashatóvá (`@@`, `==`, szóközök, `ˊ`), egységtesztekkel.
4. **Versek párosítása:** a `HebrewVersification` mintájára, eltéréslistával a `config/kaldi1626.php`-ban.
5. **Oldalképek:** a PDF egyszeri kézi letöltése, csak a szükséges oldalak kibontása, egy méretben a privát tárolóba. Az adatbázisba nem kerül kép.
6. **Oldalszámok hozzárendelése:** ez a legtöbb munka, mert a korpuszban nincs oldaltörés. Gépi felismerés keresi meg minden oldal első versét, a korpusz szövegével egyeztetve. A bizonytalan oldalakat szemmel ellenőrizzük.
7. **Keresők:** az aloldal saját canonical címmel a sitemapbe kerül.

## Licencek feltüntetése

- **Szöveg:** „Párhuzamos Bibliakorpusz, Nyelvtudományi Kutatóközpont, CC BY-SA 4.0”, linkkel és a kért hivatkozással (Simon Eszter – Kalivoda Ágnes, 2020), jelezve, hogy a megjelenítéshez átalakítottuk.
- **BY-SA:** az általunk javított vagy átalakított 1626-os szöveget ugyanezzel a licenccel kell közzétenni. A mellette álló KNB-re és SZIT-re ez várhatóan nem terjed ki, mert önálló művek egymás mellett. Ezért a szövegeket nem keverjük egy fájlba.
- **Oldalkép:** könyvészeti adatok, jelzet, REAL-R link.
- **Junicode:** az OFL szövege a betűfájl mellé kerül.

## Ütemek

| Ütem | Tartalom | Mi kell hozzá |
|---|---|---|
| 1 | Újszövetség: betűhű és mai helyesírású szöveg, mellette KAL, KNB vagy SZIT | semmi, indulhat |
| 2 | Oldalképek Mátéhoz, próbaként | kész, helyben |
| 3 | Oldalképek a teljes Újszövetséghez (901–1142. oldal) | kész, helyben |
| 4 | Függelék: Manassze imája, 3–4. Ezdrás, fordítás nélkül | – |
| Később | Ószövetség | külön döntés |

**Az Ószövetséghez** nincs kész, szabad licencű szöveg. Lehetőségek: csak oldalkép szöveg nélkül, megkérdezni a nyelvtudományi intézetet, vagy saját gépi átírás ellenőrzéssel. Az utolsó nagy munka, és a pontossága előre nem ismert.

## Az oldalképek feltételei

Döntés (2027-01-01): külön engedélyt nem kérünk. A REAL-R szabályzata nonprofit célra előzetes engedély nélkül megengedi a közlést, a honlapon pedig nincs hirdetés (csak a RUF hírei). A „must not be harvested by robots” a szerverükről való gépi begyűjtést tiltja, a letöltött fájl helyi, gépi feldolgozását nem.

1. **Letöltés:** a PDF-et ember tölti le böngészőből, egyszer. Program nem tölt le a REAL-R-ről.
2. **Feldolgozás:** helyben, géppel: oldalakra bontás és méretezés. Retusálás, színezés és tartalmi vágás nincs, mert a tartalom nem változhat.
3. **Minden oldalkép mellett:** könyvészeti adatok, az MTA könyvtára, a példány jelzete és a REAL-R rekord linkje.
4. **Nálunk:** a képek útvonala tiltva a `robots.txt`-ben, `noindex` fejléccel.

## Élesítés

Éles 2027-01-01 óta (fd6804a).

1. Migráció.
2. `php artisan szentiras:import-kaldi-1626` (megismételhető).
3. Az oldalképek (`901.jpg` …) helyben: `php artisan szentiras:import-kaldi-1626-pages`, majd az elkészült `storage/app/private/kaldi1626/page-images` mappa átmásolása az éles app konténerbe (www-data-ként). A képek a PDF beágyazott JPEG-jei, `mutool show -b -e` paranccsal kinyerve; PDF-oldal = oldalszám + 28. A 946–947. oldal a PDF-ben JPEG2000, ezeket `mutool draw` alakítja át.
4. Ellenőrzés a `/kaldi-1626` címen, majd `KALDI1626_ENABLED=true`. Addig az oldal `noindex`, és sehonnan nem mutat rá link.
