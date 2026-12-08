# 2R – SzalonPRO költözése Hostinger tárhelyről Caddy-alapú VPS-re

A döntési pont az első 3–4 fizető ügyfél után jön el. Ez a terv a helyi kódból és telepítési szkriptekből készült. A tárhely tényleges adatmérete, a DNS-zóna és a mentések sebessége a próbaköltözés során mérendő.

## Mi köt ma a Hostingerhez?

| Hely | Jelenlegi működés | VPS-en szükséges változás |
|---|---|---|
| `scripts/post-deploy-hostinger.sh` | A Git-gyökér helye `public_html`. A hPanel végzi a checkoutot és a Composer-telepítést. Az alap CLI `/opt/alt/php84/usr/bin/php`. A szkript ellenőrzi a SHA-t és a munkafát, zárol, dumpot és fájlmentést készít, migrál, Filament-eszközöket publikál, majd ütemezőt és tenantokat ellenőriz. | Külön VPS-kiadási eljárás ugyanilyen ellenőrzésekkel, PHP-FPM-mel azonos PHP 8.4 CLI-vel, rögzített kiadási könyvtárral és egyetlen aktív kiadással. |
| `scripts/hostinger-subdomains.sh`, `scripts/hostinger-subdomains.txt` | A Git-manifeszt minden aldomainhez helyi `.` symlinket vár, elutasítja az ütköző dokumentumgyökeret. | A listát az átállás leltáraként használjuk. Új ügyfélhez a wildcard DNS, a TLS és a tenant domainbejegyzése elegendő. |
| `app/Services/SubdomainLinker.php`, `app/Console/Commands/LinkSubdomain.php`, `config/salon.php` | `SALON_SUBDOMAIN_ROOT`, a `public_html` név, az ismert `default.php` és opcionális SHA-256 biztosítja a biztonságos cserét. A helykitöltőt menti; tiltott PHP-symlink esetén kézi SSH-lépést ad. | Hostinger-módban megtartandó. VPS-en a linkművelet helyett a konfigurált host és az alkalmazás válaszának ellenőrzése kell. |
| `app/Services/TenantReachability.php`, `app/Services/TenantLaunchChecklist.php`, `app/Filament/SuperAdmin/Resources/TenantResource.php`, `docs/tenancy.md` | A főadmin hPanel-, DNS-, SSL- és helykitöltő-lépést mutat. A próba ellenőrzi a hosthoz tartozó `/up` választ, felismeri a parkolóoldalt. | A hostpozitív azonosítás és a külső címek ellenőrzése marad. A checklist és a bekötési művelet a kiválasztott tárhelyhez igazodik. |
| `.htaccess`, `public/.htaccess` | A repó gyökere dokumentumgyökér, a szabályok tiltják az érzékeny útvonalakat, átírnak a `public/` könyvtárba, kezelik a www átirányítást, a hitelesítési fejléceket és a statikus cache-t. | Caddy dokumentumgyökere eleve a kiadás `public/` mappája. Ellenőrizni kell a kanonikus hostot, PHP front controllert, statikus fájlokat, Authorization/X-XSRF átadást és a gyorsítótárazást. |
| `app/Console/Commands/BackupSalon.php`, `app/Console/Commands/RestoreSalon.php`, `routes/console.php` | Az alkalmazásmentés helyi privát lemezen, titkosítva készül, a közzétételhez hard link kell. A kiadás előtti teljes dump, kód- és fájlarchívum a tárhely külön mappájába kerül. | Jogosultság, szabad hely, egy fájlrendszeren végzett atomi írás, ütemezés és eredeti APP_KEY szükséges. A VPS-en kívül is legyen titkosított, visszaállítással ellenőrzött példány. |

## Caddy és a tenant feloldása

Az apex `szalon.pro` és az egyszintű `*.szalon.pro` külön név a TLS-konfigurációban. A wildcard DNS nem írja felül a meglévő egyedi A/AAAA/CNAME rekordokat. A DNS-01 ellenőrzéshez az adott szolgáltatóhoz illő Caddy DNS-modul, a szükséges zónára szűkített jogosultság és tartós Caddy-adatkönyvtár kell. Az apex, www, három demó, tényleges ügyfélhostok és az IPv6 útvonala külön próba. [Caddy HTTPS](https://caddyserver.com/docs/automatic-https)

A közös alkalmazás a Host fejlécet már most a `tenants.domain` mezőre oldja fel. Az ismert központi és demó domaineket a `config/tenancy.php` sorolja fel. Ismeretlen hoston 404, felfüggesztett példánynál 503 az elvárt eredmény. A Caddy `root`, `php_fastcgi` és `file_server` direktíváival a PHP-FPM és a statikus fájlok ugyanazt a `public/` gyökeret használják. A feltöltések közül csak a nyilvános médiatár legyen weben elérhető. [Caddy PHP-FPM](https://caddyserver.com/docs/caddyfile/directives/php_fastcgi)

A statikus cache-próbában az előző Apache-mátrixot kell megismételni. Csak a létező verziózott képek, fontok és megfelelő `v=` paraméterű CSS/JS kapjanak egyéves immutable fejlécet. `fonts.css`, a hiányzó fájlok, a vendégfoglalás és az adminoldalak külön negatív kontrollok. A Laravel által küldött CSP-t, privát cache-t és session-cookie beállításokat a proxy tartsa meg.

## Adatmozgatás, átkapcsolás, visszaút

1. **Leltár és száraz próba.** Rögzítsük a forrás SHA-ját, PHP-kiterjesztéseit, MySQL-verzióját, kollációt, táblaméreteket, tenantlistát, privát/nyilvános fájlszámokat, cronokat, levelezést, queue-neveket és külső integrációkat. Az elkülönített VPS-próbán a kimenő levél/SMS, worker és cron legyen leállítva. Ugyanazon SHA-ra állítsuk vissza a dumpot és a médiát, mérjük meg a másolás és visszaállítás idejét.
2. **Előkészítés.** Előre hozzuk létre a VPS-en a PHP-FPM-et, MySQL-t, Caddyt és szolgáltatásfiókokat. Titkosított csatornán vigyük át az `.env` szükséges beállításait és az eredeti APP_KEY-t. A kulcs teszi olvashatóvá a titkosított értékeket és mentéseket. Építsük fel a publikus eszközöket, linkeljük a nyilvános médiát, ellenőrizzük a privát fotók zártságát. A DNS TTL-t legalább a korábbi TTL-lel az átkapcsolás előtt csökkentsük. Mehet előzetes fájlmásolás és tanúsítványkiadás.
3. **Végső másolat.** A Hostinger oldalon karbantartási ablakban zárjuk az írást, állítsuk le a cronokat, várjuk meg a futó feladatokat. Készítsünk konzisztens MySQL dumpot az összes tábláról és triggerekről, végső `storage/app` fájlszinkront és SHA-256 jegyzéket. Ellenőrizzük a visszaállítást tenantonkénti foglalás-, szolgáltatás- és vendégszámmal, valamint fájlkivonatokkal. Rögzítsük a függő jobok/outbox rekordok számát, különben ismételt küldés maradhat észrevétlen.
4. **Átvétel.** Helyi névfeloldással, küldés nélkül ellenőrizzük a TLS-t, `/up` hostazonosítást, főadminnal és próbaügyféllel a belépést, helyi fájlolvasást és a hiányzó host 404-et. Az apexet, wildcardot és felülíró rekordokat állítsuk át. A régi kiszolgáló a DNS átmenetében csak karbantartási választ adjon. Kizárólag az új oldalon nyissuk meg az írást, majd indítsuk a percenkénti `schedule:run`-t és az adatbázisos queue feldolgozását. Supervisor esetén a megfelelő sorokhoz tartós worker kell (`password-resets`, bekapcsolt funkciónál `trial-notifications`); az azonos sorokat most percről percre indító cron-workerrel az átfedést meg kell szüntetni. Kiadásnál a régi workereket szabályosan újra kell indítani.
5. **Visszaállási döntés.** Az új oldali első írás előtt elegendő a DNS visszakapcsolása és a régi oldal feloldása. Az első írás után mindkét oldalt zároljuk, állítsuk le a feldolgozást, mentsük az új adatbázist, médiát és a küldési állapotokat. Csak igazoltan kompatibilis sémával és visszaellenőrzött új adatokkal nyissuk újra a régi gépet. Ha a visszaszinkron nem igazolható, maradjon a karbantartás. A DNS önmagában nem viszi vissza az időközben érkezett foglalásokat.

## Mi készíthető elő most?

| Munka | Becsült ráfordítás |
|---|---:|
| Host- és mentésleltár, visszaállítási próba, fájl- és sorszámellenőrzés | 0,5–1 nap |
| VPS, PHP-FPM, MySQL, Caddy DNS-modul, TLS és cache/fejléc tesztek | 1–2 nap |
| Hostinger- és wildcard-bekötési mód szétválasztása, főadmin-lépések és tesztek | 0,5–1 nap |
| Kiadás, cron/worker, külső mentés, riasztás és visszaállási próba | 1–2 nap |
| Mért második próba, DNS-átállás és ellenőrzés | 0,5–1 nap |

Becsült összes munka 3,5–7 munkanap. A kiesési időt a két próbamérés eredménye adhatja meg. Már most elkészíthető az ellenőrző mátrix és kipróbálható a visszaállítás szintetikus adatokon. A `TenantHostProbe` már elválasztja a hostellenőrzést. A linkelést akkor érdemes külön tárhely-interfész mögé tenni, amikor a wildcard implementációt is tesztelni lehet. Ehhez a feladathoz csak a jelentés készült.
