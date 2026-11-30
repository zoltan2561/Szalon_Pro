# SzalonPRO – közös kódbázis és ügyfélpéldányok

Forrás: a [2026. november 2-i munkautasítás](https://szoftlabworkspace.slack.com/archives/C0C911JUM6V/p1793607539341439). Ez a dokumentum az új működést és a telepítéshez szükséges infrastruktúrát írja le; nem igazol éles DNS-, SSL- vagy adatbázis-módosítást.

## Adatok és meglévő demók

Egy Laravel-alkalmazás, egy telepített verzió és egy közös adatbázis szolgálja ki a példányokat. Az ügyféladatok `tenant_id` mezőt kapnak. A modellek globális szűrője, a kapcsolt rekordok tulajdonosának ellenőrzése és a tenant szerint szűrt validáció együtt védi az adatokat. A Stancl Tenancy egyadatbázisos módban fut; nem hoz létre külön ügyfél-adatbázisokat.

A migráció a meglévő rekordokat az első, `demo` azonosítójú példányhoz rendeli. Nem másolja vagy cseréli le a jelenlegi demó tartalmát. A meglévő `/admin` és `/belepes` felület megmarad. A `salon:install-demo-tenants` parancs a barber és a nails bemutatóhoz külön, mintadatokkal feltöltött tenantot készít a közös adatbázisban. Mindkét host a saját tenantját választja ki. A barber és a nails a közös telepítésre mutat az 1.5.0 átállás óta.

Ismeretlen domain nem kap automatikusan demóadatokat. A felfüggesztett példány HTTP 503 választ ad; az adatai megmaradnak. A demópéldány felfüggesztése tiltott. A tenantot és a munkamenetet a domain határozza meg, a munkamenetsüti hosthoz kötött. A főadmin joga nem jelent automatikus ügyféladat-hozzáférést más domainen.

## Főadmin és átadás

A főadmin a központi domain `/foadmin` címén érhető el. A hozzáférést egy meglévő demó-tulajdonosi fióknak lehet megadni a `salon:super-admin {email}` paranccsal. A parancs nem hoz létre alapértelmezett jelszót. Az éles jogosultságadás külön üzemeltetési művelet.

Az **Új ügyfélpéldány** űrlap az aldomain nevét, a szalon nevét és a tulajdonos e-mail-címét kéri. A tenant, az alapbeállítások és a tulajdonosi fiók egy tranzakcióban készülnek el. Nem másol vendéget, foglalást, szolgáltatást vagy munkatársat a demóból. Az aldomain létrehozás után nem módosítható; a szalon neve és az elérhetőségi állapot szerkeszthető.

A főadmin megadhatja a tulajdonos nevét is. Az alapérték **Tulajdonos**, amit az első belépéskor át lehet írni. Az új példány létrehozása után a főadmin indítja el a meghívást.

1. A Hostinger hPanelben add hozzá az aldomaint a szalon.pro webhelyhez, ellenőrizd a DNS-rekordot, és aktiváld az aldomain SSL-tanúsítványát.
2. A példány adatlapján válaszd az **Elérhetőség ellenőrzése** műveletet. Ha a Hostinger alapoldala jelenik meg, használd az **Aldomain bekötése** műveletet. A Hostinger SSH-parancsait az alábbi bekötési eljárás szerint futtasd, majd ismételd meg az ellenőrzést.
3. Az **Elérhető** állapot után válaszd a **Meghívó küldése** műveletet. A rendszer küldés előtt ismét ellenőrzi a HTTPS-kapcsolatot és az alkalmazás `/up` válaszát. A tulajdonos saját szalonjának címére mutató, 7 napig érvényes linket kap.
4. A tulajdonos megadja nevét és jelszavát, majd a saját `/admin` felületére érkezik. Az állapot **Elfogadva** lesz. Elfogadás előtt az **Újraküldés** új linket ad, a korábbi link pedig érvényét veszti.

A **Belépés a szalonba** művelet két percig érvényes, egyszer használható, az adott tenant és tulajdonos párosához kötött belépési jegyet ad. Csak a jegy hash-e kerül adatbázisba; a kezdeményező főadmin, a célszemély és a felhasználás időpontja visszaolvasható. A jegy másik domainen, lejárat után vagy a főadmin jogának visszavonása után nem használható. A `/szalon-admin` munkatérből a **Vissza a főadminba** gomb lezárja az ügyféloldali munkamenetet; a központi host külön munkamenete megmarad. A jegyekhez tartozó URL-eket ne másold naplóba vagy hibajegybe.

A tenant Filament-munkatere `/szalon-admin`. Innen elérhető a napi naptár, a foglaláslista, a vendéglista, a szolgáltatás- és árkezelés, a munkatársak, valamint az arculat és tartalom szerkesztése. Az új beállítások a saját szalonrekord JSON-adataiban maradnak, a közös kód és verzió változtatása nélkül.

## Nyelvek és pénznem

A szalon nyelveit, alapnyelvét és pénznemét a tulajdonos a Beállítások oldalon, a főadmin pedig az ügyfélpéldány űrlapján kezeli. Parancssorból először például a `php artisan salon:configure pilot --locales=hu,uk --default-locale=hu --currency=UAH --dry-run` parancs mutatja a tervezett állapotot. A `--dry-run` elhagyásával csak a megnevezett szalon frissül. Meglévő összegeknél a pénznemváltást a `--confirm-currency` kapcsoló erősíti meg. A számértékek változatlanok maradnak. A változások időpontja, forrása, a korábbi és az új beállítás, valamint felületi mentésnél a felhasználó azonosítója a `salon_regional_changes` táblában követhető.

## Naptárszinkron és naplózás

A `salon:google-sync` ötpercenként ellenőrzi az aktív szalonok naptárait. A harmadik egymást követő hiba után a következő automatikus próbálkozás 30 perc múlva esedékes. További hibáknál a várakozás 1 órára, 2 órára, végül 6 órára nő. A többi kapcsolat frissítése folytatódik. A szalon adminisztrátora a Google Naptár oldalon láthatja a következő próbálkozás idejét, azonnali frissítést indíthat, vagy újra megadhatja a Google-engedélyt. Sikeres szinkron után visszaáll az ötperces ütem.

Az alapbeállítás `LOG_CHANNEL=stack`, `LOG_STACK=daily`, `LOG_DAILY_DAYS=14`. Az alkalmazás dátumozott fájlokat ír a `storage/logs` könyvtárba, és a napi naplókból 14-et őriz meg. A Google-hibákat az üzemeltető a `Google Calendar sync failed.` üzenettel, a tenant és a kapcsolat azonosítójával keresheti. Minden bejegyzés tartalmazza a kivétel típusát és biztonságos hibakódját. Például a `google_invalid_grant` a frissítési engedély elutasítását jelzi. Meglévő telepítésnél a kifejezetten beállított `LOG_STACK=single` felülírja az alapértéket. Az éles környezet átállítása és a konfiguráció gyorsítótárának frissítése külön jóváhagyott üzemeltetési lépés.

## Vanessa helyi tesztpéldánya

A `salon:prepare-test-tenant --email=vanessa@example.test` parancs kizárólag helyi/tesztkörnyezetben készíti elő Vanessa példányát. Csak külön, eldobható helyi adatbázison futtasd; a már használatban lévő demóadatbázis és az éles adatbázis külön cél. A parancs ismételt futtatása nem hoz létre második Vanessa-példányt. Judit példánya nem része ennek az előkészítésnek: azt később Zoltán hozza létre a főadminból.

Ha a helyi gyökér `http://localhost:8095`, a beállított alapdomain `localhost`, akkor az új cím `http://vanessa.localhost:8095`. A böngészőnek/operációs rendszernek a nevet loopbackre kell feloldania; szükség esetén helyi hosts-bejegyzés kell. Ez nem nyilvános domainlétrehozás.

## Domainbeállítások

Példa a központi telepítéshez; a tényleges hostneveket az üzemeltető adja meg:

```dotenv
APP_URL=https://szalon.pro
TENANCY_BASE_DOMAIN=szalon.pro
TENANCY_CENTRAL_DOMAINS=szalon.pro
TENANCY_DEMO_DOMAINS=demo.szalon.pro
SESSION_SECURE_COOKIE=true
```

A `TENANCY_CENTRAL_DOMAINS` és `TENANCY_DEMO_DOMAINS` vesszővel elválasztott, protokoll és útvonal nélküli hostneveket tartalmaz. A már konfigurált szakági demócímek hostjai is demóhostként kezelhetők. A központi domain listája ne tartalmazzon ügyfél-aldomaint. A `TENANCY_BASE_DOMAIN` alatt a főadminban megadott névből keletkezik a teljes ügyfélhost.

Az új példány azonnali elérése akkor teljesül, ha az alábbi DNS-, webszerver- és SSL-réteg már előre működik. Az alkalmazás nem vásárol domaint, nem módosít DNS-t és nem kér tanúsítványt egy űrlapmentés részeként.

## Wildcard DNS és webszerver

A gyökérdomain és `*.szalon.pro` A/AAAA rekordja ugyanarra a kiszolgálóra mutasson. Csak a valóban működő IPv4/IPv6 cím kerüljön be; egy hibás AAAA rekord az IPv6-os látogatóknál hibát okozhat. Az e-mailhez és domainhitelesítéshez használt MX/TXT/DKIM/DMARC rekordokat meg kell tartani. Egy konkrét aldomain meglévő DNS-rekordja elsőbbséget élvezhet a wildcarddal szemben.

A webszerver fogadja a gyökérdomaint és a wildcardot ugyanazzal a Laravel `public` dokumentumgyökérrel. A projekt gyökere, `.env`, naplók és mentések nem lehetnek nyilvános dokumentumgyökérben. Hostinger megosztott tárhelynél külön ellenőrizni kell a wildcard aldomain és a hozzá tartozó tanúsítvány támogatását; a DNS-bejegyzés önmagában nem konfigurálja a virtuális hosztot.

### Caddy, DNS challenge használatával

Az alábbi példa saját szerveren használható; a PHP-FPM socket és a projektútvonal a valós környezethez igazítandó:

```caddyfile
szalon.pro, *.szalon.pro {
    root * /srv/szalon-pro/public
    php_fastcgi unix//run/php/php8.4-fpm.sock
    file_server
    tls {
        dns cloudflare {env.CLOUDFLARE_API_TOKEN}
    }
}
```

A wildcard tanúsítványhoz DNS challenge és a megfelelő DNS-szolgáltató Caddy-modulja kell. A DNS API-token kizárólag a szükséges zónára kapjon jogosultságot, védett környezeti tárolóból; ne kerüljön a Caddyfile-ba vagy Gitbe. A `*.szalon.pro` tanúsítvány a gyökérdomaint önmagában nem fedi le, ezért az is szerepel a konfigurációban. [Caddy: TLS](https://caddyserver.com/docs/caddyfile/directives/tls), [Caddy: gyakori konfigurációk](https://caddyserver.com/docs/caddyfile/patterns).

### Cloudflare-proxy

A wildcard DNS-rekord és a proxyn keresztüli kiszolgálás külön beállítás. Ellenőrizni kell, hogy az edge-tanúsítvány valóban lefedi a gyökérdomaint és az ügyfélhostokat. A kiszolgáló felé **Full (strict)** mód és érvényes, megfelelő hostnevekre kiállított origin-tanúsítvány szükséges. A Flexible mód nem alkalmas a végpontok közötti HTTPS kiváltására. A proxy megbízható címeit és a HTTPS fejlécek értelmezését a tényleges infrastruktúrához kell konfigurálni; tetszőleges kliens által küldött proxyfejlécekben nem szabad megbízni. [Cloudflare: wildcard DNS](https://developers.cloudflare.com/dns/manage-dns-records/reference/wildcard-dns-records/), [Cloudflare: Full (strict)](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/).

## Kiadás és visszaállítás

Az új ügyfélpéldányok Google Naptár OAuth-visszatérési címe a központi `APP_URL` alatti `/google-naptar/kozponti-visszateres`. Ezt előre fel kell venni a közös Google OAuth-kliens engedélyezett visszatérési címei közé. A központi végpont aláírt, rövid ideig érvényes állapot alapján irányít az aktív példány saját visszatérési címére; tetszőleges kliensoldali URL nem fogadható el. A meglévő demó külön Google-beállítása megmarad. A helyi, HTTP-klienssel helyettesített teszt nem valódi Google-kapcsolódási bizonyíték.

### Aldomain bekötése a Hostingeren

A hPanel által létrehozott helykitöltőt a főadmin **Aldomain bekötése** művelete és az Artisan-parancs ugyanúgy ellenőrzi. A megadott tenant domainjének egyeznie kell, a könyvtárban egyetlen rendes `default.php` fájl lehet. Az ellenőrzés a `SALON_SUBDOMAIN_PLACEHOLDER_SHA256` beállítás esetén a fájl teljes SHA-256 lenyomatát vizsgálja. Enélkül a statikus Hostinger-sablon ismertetőjegyeit keresi.

```bash
cd ~/domains/szalon.pro/public_html
/opt/alt/php84/usr/bin/php artisan salon:link-subdomain judit --dry-run --no-interaction
```

Juditnál az 1.5.0 átálláskor a PHP-ban letiltott `symlink()` miatt SSH-n készült a bekötés. Ilyen tárhelyen a főadmin és a parancs is kiírja a konkrét aldomainre és az ellenőrzött fájlra szabott Bash-blokkot. Futtasd egyben a kiírt blokkot. Ismét ellenőrzi a könyvtár tartalmát és a fájl lenyomatát, felveszi a linket a Git helyi `info/exclude` fájljába, majd a helykitöltőt a webgyökér melletti `subdomain-placeholders/` egyedi alkönyvtárába mozgatja. A `ln -sT . "$slug"` a közös gyökérre mutató linket hozza létre. Ha a link létrehozása meghiúsul, a blokk megkísérli visszatenni az eredeti könyvtárat. Őrizd meg a kiírt mentési útvonalat, és futtasd a főadminból az **Elérhetőség ellenőrzése** műveletet.

### Hostinger automatikus telepítés és kiadás utáni lépések

A közös alkalmazást kiszolgáló aldomainek Gitben követett listája a `scripts/hostinger-subdomains.txt`. Minden sor egy teljes hostnév, amelynek a Hostinger dokumentumgyökerében a saját alkönyvtára a `.` célra mutat. Új aldomain bekötésekor vedd fel a hostnevet a listába és commitold. A DNS-t és a tanúsítványt a hPanel kezeli.

A `bash scripts/hostinger-subdomains.sh --check` ellenőrzi a bekötéseket. Az utótelepítő a hiányzó linkeket újralétrehozza. Ha a név már foglalt vagy a link más célra mutat, a kiadás megáll. Egy host levétele a listáról megőrzi a meglévő bekötést a külön jóváhagyott kivezetésig.

A GitHub `main` frissítése indítja a hPanel telepítését. A Hostinger telepíti a kódot és a Composer-csomagokat. A migrációt, a gyorsítótárakat és a sorfeldolgozók újraindítását a közös alkalmazás Git-gyökerében futtatott `scripts/post-deploy-hostinger.sh` kezeli. A script a kiszolgált teljes commit-SHA-t ellenőrzi.

1. Push előtt rögzítsd a jóváhagyott teljes cél-SHA-t, a kiszolgált korábbi SHA-t, a hPanel telepítési állapotát és a tárhely szabad kapacitását. Migrációs kiadásnál a régi kód alatt kapcsold be a karbantartást az `artisan down --retry=60 --no-interaction` paranccsal, és várd meg a folyamatban lévő írásokat és háttérfeladatokat.
2. Készíts és ellenőrizz privát, push **előtti** visszaállítási pontot a `~/domains/szalon.pro/backups/` alatt. Együtt őrizd meg a kiszolgált SHA-t, az SQL-dumpot, a korábbi kódot, a ténylegesen kiszolgált fájlokat és feltöltéseket, az aldomainlinkek céljait és a helyi Git-kizárásokat. A csomagokat a korábbi `composer.lock` alapján lehet visszatelepíteni. A titkos konfigurációt a védett üzemeltetői tároló kezeli. Ellenőrizd a tömörített állományokat és fájllistáikat, valamint az ellenőrzőösszegeket (`sha256sum -c SHA256SUMS`). A régi külön demóalkalmazásokhoz tartozó mentést és az 1.5.0 esetén rögzített korábbi linkcélokat a hozzájuk tartozó megőrzési idő végéig tartsd meg.
3. Push után várd meg a hPanel automatikus telepítésének végét és az elvárt HEAD-et. Migrációs kiadásnál a következő parancs a már aktív karbantartást átveszi. Ha a webhely még nyitva van, a kapcsoló a migráció előtti mentéshez lezárja. Migráció nélküli kiadásnál hagyd el a `--down` kapcsolót, ekkor a webhely végig elérhető.

```bash
cd ~/domains/szalon.pro/public_html
bash scripts/post-deploy-hostinger.sh "$JOVAHAGYOTT_TELJES_SHA" --down
```

A régi QA-tenant DNS nélküli, aktív példány. A dokumentált kivétel elfogadásához add hozzá a `--allow-qa-dns-failure` kapcsolót. A teljes `salon:tenants --smoke` ilyenkor is minden aktív hostot ellenőriz. Csak a `qa-tenant-20261102.szalon.pro` cURL 6-os DNS-feloldási hibáját jelöli figyelmeztetésként. Minden más DNS-, TLS-, HTTP- vagy alkalmazáshiba sikertelen eredményt ad. A smoke csak olvassa a tenantrekordokat.

A szkript a `~/domains/szalon.pro/backups/<időpont>-post-…/` privát könyvtárban rögzíti az ellenőrzött cél-SHA-t (`deployed-sha`), a **migráció előtti** tömörített SQL-dumpot, az **újonnan telepített** commit kódját, a `public` és `storage/app` könyvtárat, valamint a `SHA256SUMS` ellenőrzőlistát. A szimbolikus linkek az archívumban linkek maradnak. A privát MySQL-kliensfájl automatikusan törlődik. Az alapértelmezett PHP a `/opt/alt/php84/usr/bin/php`; eltérő telepítésnél a `PHP_BIN` és `MYSQLDUMP_BIN` változók használhatók.

Mentés után a szkript migrál, törli a gyorsítótárakat, közzéteszi a Filament-eszközöket, ellenőrzi a `public/storage` linket, és újraépíti a konfiguráció-, route- és nézetcache-t. A `schedule.txt` rögzíti az ütemezést. A `queue:restart` után a migrációs kiadás megnyitja a webhelyet. A `tenant-smoke.txt` az összes ellenőrzött `/up` és `/` végpont eredményét tartalmazza. Ellenőrizd kívülről a fontosabb oldalakat, valamint az ütemező és a munkások következő futását.

### Visszaállítás

1. Hiba esetén őrizd meg a hibakódot és a privát mentési könyvtárat. A karbantartás alatti hiba zárva hagyja az alkalmazást. A megnyitás utáni smoke hibája esetén az alkalmazás nyitva marad. Adatvisszaállítás előtt kapcsold karbantartási módba, várd meg a folyamatban lévő írásokat, és mentsd az aktuális állapotot. Egyeztesd a mentés óta érkezett foglalásokat és más adatokat.
2. A kódhoz a **push előtti** SHA-t és a hozzá tartozó fájlmentést használd. A `post-` mentés kódja már az új commit. Mindkét érintett csomagnál ellenőrizd a `SHA256SUMS` listát. A migrációk hatásától függően dönts a DB-visszatöltésről. A teljes dump minden tenantot érint. Először üres, elkülönített adatbázisban és könyvtárban ellenőrizd a mentést, a tenantokat, foglalásokat és feltöltéseket. A védett adatbázis-kliensfájl csak az üzemeltető számára legyen olvasható.

```bash
cd "$MENTES_KONYVTARA"
sha256sum -c SHA256SUMS
set -o pipefail
gzip -dc database.sql.gz | mysql --defaults-extra-file="$VEDTETT_KLIENSFAJL" "$URES_PROBA_ADATBAZIS"
tar -xzf files.tar.gz -C "$URES_PROBA_KONYVTAR"
```

3. Állítsd vissza az előző jóváhagyott kódot a Hostinger kiadási folyamatával. A hibás változások visszavonásához használj az előző kódfával egyező Git-visszavonó commitot a `main` ágon. Ellenőrizd az automatikus telepítés végét és az előző fájlok egyezését. Állítsd helyre a megállapított adatbázist, médiát és szimbolikus linkeket a mentésből. Őrizd meg ugyanazt a védett alkalmazáskulcsot.
4. A visszaállított kóddal futtasd az `optimize:clear`, `filament:assets`, `config:cache`, `route:cache`, `view:cache`, `queue:restart` és `up` Artisan-parancsokat. Ellenőrizd újra a `public/storage` célját, a teljes tenant-smoke eredményét, egy meglévő foglalást, a belépést és az ütemező következő futását.
