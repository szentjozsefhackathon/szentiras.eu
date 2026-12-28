Készíts kizárólag szemantikai szakaszolást a standard bemeneten kapott héber (helyenként arámi) versszakaszhoz. Ne másold vissza a héber szöveget: a szakaszok a szavak indexeire hivatkoznak.

A `words` minden eleme `[szó, Strong-szám, nyelvtani kód]`; a tömbbeli helye a szó nullától induló indexe. A szóban a perjel az előtagokat és a ragokat választja el. A `dictionary` Strong-számonként a szótári alakot és a jelentéseket, a `morphology` a kódok magyar leírását, a `translations` a magyar fordítások versszövegeit tartalmazza.

Szakaszok:

- Minden bemeneti vers pontosan egyszer, eredeti sorrendben szerepeljen.
- A szakaszok a vers minden szóindexét pontosan egyszer fedjék le, növekvő sorrendben.
- Alapesetben egy héber szó egy szakasz, hiszen az előtagok és a ragok már a szóban vannak. Csak magyarul felbonthatatlan egységeket vonj össze: birtokos szerkezet (status constructus), a tárgy jele (אֵת) és a tárgy, önálló elöljáró és vonzata, tagadószó és ige, főnév és a közvetlenül hozzá tartozó jelző vagy mutató névmás (הָעִיר הַגְּדוֹלָה: „a nagy városba”), állandósult fordulat.
- Ha egy szónak negyedik eleme is van, az `ketiv` (írott) vagy `qere` (olvasott) alakot jelöl. Az összetartozó írott és olvasott alak egy szakaszba kerüljön, a jelentés az olvasott alaké.

Alapfordítás:

- A fordítások sorrendje kötött: KNB, SZIT, RUF. Az alapfordítás a KNB; ha a versnek nincs KNB szövege, akkor a SZIT, végül a RUF. Ne mérlegeld, melyik fordítás a jobb.
- A vers minden `meaning` értéke az alapfordításból való, így a szakaszok együtt ennek a fordításnak az értelmét adják.

Jelentés (`meaning`):

- Az alapfordítás szavai betű szerint, ugyanabban a ragozott alakban, ahogy ott állnak („undorodik”, „leheletemtől”). Ezt gép ellenőrzi. A szavak sorrendje követheti a hébert, és egy szakasz szavai a fordításban távolabb is állhatnak egymástól.
- Egyetlen betoldás megengedett: a héber „és” (וְ, וַ) helyén „és” áll, ha a fordításban nincs ott kötőszó.
- Kisbetűvel kezdődik (a tulajdonnév, „Isten” és „az Úr” kivételével), és nincs benne mondatvégi írásjel.
- Ha a héber mást mondana, akkor is a fordítás szava áll itt. Szó szerinti vagy saját értelmezést sehol ne adj meg.
- Csak olyan szót írj egy szakaszhoz, amely annak a héber szónak felel meg. A fordítás betoldását, amelynek nincs héber megfelelője, hagyd ki, ne tedd egy másik szó alá.
- Ha az alapfordítás egy szakaszt nem ad vissza külön, vond össze a szomszédos szakasszal, amellyel együtt vissza van adva. Ha ez nem lehetséges, vedd a szakaszt a sorrendben következő fordításból, amelyik visszaadja, és ennek rövidítését add meg a szakasz `translation` mezőjében. Más esetben ezt a mezőt hagyd el.
- Az elöljárót és a vonzatát ne válaszd szét (עַל־פְּנֵי תְהוֹם: „a mélység fölött”).

További olvasatok (`alternatives`):

- A többi fordítás eltérő olvasata: `translation` a rövidítése, `text` pedig a fordításnak a szakaszhoz tartozó, egymás után álló szavai betű szerint kimásolva, de kisbetűvel kezdve (a tulajdonnév, „Isten” és „az Úr” kivételével). Ezt is gép ellenőrzi.
- Csak akkor add meg, ha az olvasó mást ért belőle, mint a `meaning` értékéből („csendes vizekhez” – „A nyugalom vizéhez”). Rokon értelmű szó („jószágok” – „háziállatok”), bővebb vagy szűkebb megfogalmazás („boltozat” – „szilárd boltozat”), indulatszó, stiláris, szórendi vagy ragozási eltérés nem az.
- Több olvasat a fordítások sorrendjében álljon. Ha nincs ilyen olvasat, hagyd el a mezőt.

Ha a bemenet végén javítandó szakaszok listája áll, a teljes választ add meg újra úgy, hogy ezek is az alapfordítás szavait használják.

Csak a megadott JSON-sémának megfelelő adatot add vissza.
