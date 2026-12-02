# Exmount Síiskola

Nyilvános weboldal, edzésnyilvántartás és online jelentkezési rendszer. A felület magyar nyelvű. A forráskód angol elnevezéseket használ.

A rendszer közös tárhelyen, FTP-feltöltéssel és phpMyAdmin-importtal telepíthető. Nem kell hozzá Node.js, Docker, SSH vagy háttérfolyamat.

## GitHub és Vercel

Töltse fel a projektet a GitHub-tárolóba úgy, hogy a `vercel.json`, az `api/` és a `scripts/` a projekt gyökerébe kerüljön. A helyi `config/config.php` fájlt hagyja ki. A Vercelben az új commitból indítson telepítést. A Node.js verziója a projektben 22.x. A Vercel Settings → Build and Deployment → Node.js Version mezőben is ezt válassza. Külső adatbázis nélkül a nyilvános oldalak a mellékelt `database/public-preview.sqlite` fájlból olvasnak. A jelentkezés, a kapcsolatfelvételi űrlap és a munkatársi felület a MySQL beállítása után érhető el.

### A teljes oldal egyszeri beállítása

1. Készítsen elő Vercelről elérhető MySQL- vagy MariaDB-adatbázist. **Kizárólag új, üres adatbázisba** importálja a `database/install.sql` fájlt, mert az meglévő táblákat töröl. Már működő Exmount-adatbázisnál ezt a lépést hagyja ki. Mindkét esetben importálja a `database/vercel.sql` fájlt is.
2. A Vercel projekt **Settings → Environment Variables** részében a Production környezethez adja meg a `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` adatokat. Eltérő portnál állítsa be a `DB_PORT` értékét is. TLS-kapcsolathoz a `DB_SSL_CA` a szolgáltató CA-tanúsítványának fájlútvonala a futtatókörnyezetben.
3. Az `APP_URL` legyen az oldal teljes HTTPS-címe. Az `APP_KEY` friss telepítésnél hosszú véletlen titok, meglévő adatbázisnál a korábbi `app_key`. Első adminfiók létrehozásához állítson be egy külön véletlen `SETUP_TOKEN` értéket.
4. Indítson új deployt. Friss adatbázisnál nyissa meg a `/telepites.php` oldalt, adja meg a telepítési kulcsot, és hozza létre az első adminfiókot. Meglévő adminfiókkal a `/belepes.php` oldalon léphet be.

A Vercelen a munkamenetek és az új képfeltöltések a MySQL-adatbázisba kerülnek. Az e-mailes visszaigazolásokhoz az adminisztráció Beállítások oldalán adja meg az SMTP-szolgáltató adatait.

## Technikai követelmények

- PHP 8.0 vagy újabb, javasolt a 8.1–8.3
- PDO MySQL, mbstring, openssl, fileinfo, session
- MySQL 8 vagy MariaDB 10.4+
- Apache, `mod_rewrite` és `.htaccess` (`AllowOverride`)
- InnoDB, `utf8mb4`

A Rackhost általános PHP-s tárhelyén ezek a bővítmények jellemzően elérhetők. A telepítő oldal kiírja, ha valamelyik hiányzik. Ütemezett feladat és parancssor nem szükséges: az e-mailek és az értesítések a művelet pillanatában mennek ki. A lejárt személyes adatok anonimizálását az adminisztrátor indítja a Beállítások oldalon.

## Feltöltés FTP-n

1. Hozzon létre egy üres adatbázist a Rackhost felületén, és jegyezze fel a kiszolgálót, az adatbázis nevét, a felhasználót és a jelszót.
2. Töltse fel a projekt teljes tartalmát a webgyökérbe (`public_html` vagy a domain könyvtára). A `config/config.php` fájlt még ne hozza létre kézzel, ha a telepítőt használja.
3. A `uploads/` és a `storage/` könyvtárnak írhatónak kell lennie (általában 755, ha a PHP a tulajdonos; ha a feltöltés hibát jelez, 775).
4. Nyissa meg a `https://exmount.hu/telepites.php` címet.

Ha a webhely alkönyvtárban fut, a telepítőben töltse ki az alkönyvtár mezőt, és a `.htaccess` `ErrorDocument 404` sorát igazítsa ehhez az útvonalhoz.

## Adatbázis phpMyAdminből

A telepítő maga is lefuttatja a `database/install.sql` fájlt. Kézi import esetén:

1. phpMyAdminben válassza ki az üres adatbázist.
2. Importálás, fájl: `database/install.sql`, karakterkészlet: `utf8mb4`.
3. Másolja a `config/config.example.php` fájlt `config/config.php` néven, és írja be az adatbázis adatait, a webcímet és egy hosszú, véletlen `app_key` értéket.
4. Nyissa meg a `telepites.php` oldalt, és hozza létre az első adminisztrátort.

Az SQL nem tartalmaz adminisztrátori jelszót. Az első fiók csak a telepítőn keresztül jön létre.

## SMTP

Az adminisztráció Beállítások oldalán adható meg az SMTP-kiszolgáló, a port, a titkosítás, a felhasználó, a jelszó és a feladó. Ha a jelszó mezőt üresen menti, a korábbi jelszó megmarad. Ha az SMTP üres, a rendszer a tárhely `mail()` függvényét próbálja. A sikertelen levélküldés naplózásra kerül, a jelentkezés ettől még érvényes marad.

## HTTPS

A Rackhost felületén kapcsolja be az SSL-tanúsítványt. A munkamenet sütije HTTPS esetén `Secure`. A webcímet a `config.php` `app_url` mezőjében `https://` előtaggal tárolja.

## Első beállítás

1. Jelentkezzen be az adminisztrátorral.
2. A Weboldal tartalma menüben cserélje le a helykitöltő szövegeket, a kapcsolatot, a nyitvatartást és az adatkezelési tájékoztatót.
3. Az Árlista menüben adja meg a valós díjakat. A minta tételek szándékosan nem tartalmaznak kitalált árat.
4. Hozzon létre oktatói fiókokat. Nyilvános regisztráció nincs.
5. Az oktató bemutatkozását csak akkor kapcsolja nyilvánossá, ha a szöveg valós. Telefon és e-mail a nyilvános oldalon nem jelenik meg.

## Adminisztrátor

Az adminisztrátor edzést hoz létre, oktatót rendel hozzá, vagy oktató nélkül hirdeti meg, hogy az oktató később felvegye. A nyilvános megjelenés, a jelentkezés és az oktatói hozzárendelés külön kapcsolható. Oktató nélküli nyilvános jelentkezés alapból tiltott.

Az adminisztrátor kezeli a programokat, az árlistát, a GYIK-et, a weboldal szövegét, az üzeneteket, az értesítéseket, a naplót és a beállításokat. Kézi jelentkezést rögzíthet, lemondhat, jelenlétet írhat, és CSV-t exportálhat. A létszámot nem csökkentheti az aktív jelentkezők száma alá.

## Oktató

Az oktató a saját felületén látja a felvehető edzéseket, felveszi vagy a határidőig leadja őket, megnézi a saját naptárát és a saját edzéseinek résztvevőit, jelenlétet rögzít, és a profilján jelszót vált. Más oktató adatait, más edzés résztvevőit és a rendszerbeállításokat nem éri el. A leadási határidő alapértéke 24 óra a kezdés előtt. Ezt az adminisztrátor felülbírálhatja.

## Jelentkezés

A látogató fiók nélkül jelentkezik. Gyerekedzésnél a szülő vagy gondviselő elérhetőségét kérjük, a gyermek nevét és életkori csoportját. A jelentkezés annyi helyet foglal, ahány résztvevőt megadtak. A lemondás a levélben kapott, csak hashként tárolt tokennel történik, a beállított határidőig.

## Biztonság

- Jelszó: `password_hash` / `password_verify`
- Adatbázis: PDO, előkészített utasítások, tranzakciók és sorzár az egyidejű foglalás és az oktatói ütközés ellen
- CSRF, szerepkör-ellenőrzés, belépési és űrlapkorlát
- A feltöltött képek új, véletlen fájlnévvel kerülnek az `uploads/` alá, PHP nem futhat ott
- A `config/`, `includes/`, `database/`, `storage/` és `tests/` könyvtár nincs kiszolgálva
- Éles környezetben törölje a `telepites.php` fájlt, és ne tegye közzé a `config.php` jelszavát

Az adatkezelési szöveg sablon. Közzététel előtt cserélje a szervezet saját tájékoztatójára. A sablon nem állítja, hogy a működés önmagában GDPR-megfelelő.

## Mentés és visszaállítás

- Adatbázis: phpMyAdmin, Export, majd később Import.
- Fájlok: töltse le FTP-n a `uploads/` és a `config/config.php` tartalmát is.
- Visszaállításkor előbb az adatbázis, utána a fájlok kerüljenek vissza. A `storage/installed.lock` fájl maradjon meg, különben a telepítő újra megnyílik.

## Karbantartás

- Olvassa az Üzenetek és az Értesítések menüt.
- A sikertelen levelek az `email_logs` táblában és a Beállításokhoz tartozó működésben követhetők.
- A tevékenységnapló nem tárol jelszót és lemondási tokent.
- A megőrzési idő letelte után a Beállítások oldalon indítható az anonimizálás.

## Időzóna

A dátumok és a határidők Europe/Budapest szerint értendők. A PHP ezt állítja be. Az adatbázis-munkamenet eltolását a program minden kapcsolatnál a budapesti téli vagy nyári időszámításhoz igazítja, ezért a kiszolgálónak nem kell külön időzónatáblát betöltenie.
