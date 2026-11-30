# SzalonPRO – közös kódbázis és ügyfélpéldányok

Forrás: a [2026. november 2-i munkautasítás](https://szoftlabworkspace.slack.com/archives/C0C911JUM6V/p1793607539341439). Ez a dokumentum az új működést és a telepítéshez szükséges infrastruktúrát írja le; nem igazol éles DNS-, SSL- vagy adatbázis-módosítást.

## Adatok és meglévő demók

Egy Laravel-alkalmazás, egy telepített verzió és egy közös adatbázis szolgálja ki a példányokat. Az ügyféladatok `tenant_id` mezőt kapnak. A modellek globális szűrője, a kapcsolt rekordok tulajdonosának ellenőrzése és a tenant szerint szűrt validáció együtt védi az adatokat. A Stancl Tenancy egyadatbázisos módban fut; nem hoz létre külön ügyfél-adatbázisokat.

A migráció a meglévő rekordokat az első, `demo` azonosítójú példányhoz rendeli. Nem másolja vagy cseréli le a jelenlegi demó tartalmát. A meglévő `/admin` és `/belepes` felület megmarad. A `salon:install-demo-tenants` parancs a barber és a nails bemutatóhoz külön, mintadatokkal feltöltött tenantot készít a közös adatbázisban. Mindkét host a saját tenantját választja ki. A korábbi külön SQLite-bemutatók a bekötés jóváhagyott átállításáig önálló telepítésen futnak.

Ismeretlen domain nem kap automatikusan demóadatokat. A felfüggesztett példány HTTP 503 választ ad; az adatai megmaradnak. A demópéldány felfüggesztése tiltott. A tenantot és a munkamenetet a domain határozza meg, a munkamenetsüti hosthoz kötött. A főadmin joga nem jelent automatikus ügyféladat-hozzáférést más domainen.

## Főadmin és átadás

A főadmin a központi domain `/foadmin` címén érhető el. A hozzáférést egy meglévő demó-tulajdonosi fióknak lehet megadni a `salon:super-admin {email}` paranccsal. A parancs nem hoz létre alapértelmezett jelszót. Az éles jogosultságadás külön üzemeltetési művelet.

Az **Új ügyfélpéldány** űrlap az aldomain nevét, a szalon nevét és a tulajdonos e-mail-címét kéri. A tenant, az alapbeállítások és a tulajdonosi fiók egy tranzakcióban készülnek el. Nem másol vendéget, foglalást, szolgáltatást vagy munkatársat a demóból. Az aldomain létrehozás után nem módosítható; a szalon neve és az elérhetőségi állapot szerkeszthető.

A főadmin megadhatja a tulajdonos nevét is. Az alapérték **Tulajdonos**, amit az első belépéskor át lehet írni. Az új példány létrehozása után a főadmin indítja el a meghívást.

1. A Hostinger hPanelben add hozzá az aldomaint a szalon.pro webhelyhez, ellenőrizd a DNS-rekordot, és aktiváld az aldomain SSL-tanúsítványát.
2. A példány adatlapján válaszd az **Elérhetőség ellenőrzése** műveletet. Ha a Hostinger alapoldala jelenik meg, használd az **Aldomain bekötése** műveletet, majd futtasd újra az ellenőrzést.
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

### Jóváhagyott Hostinger-kiadás

A Bash-szkriptet a közös alkalmazás Git-gyökerében kell elindítani. Kizárólag a SzalonPRO tárhelyén dolgozz. Első telepítéskor a célcommitból előzetesen felülvizsgált szkriptet a webgyökéren kívülről is indíthatod. A szkript teljes commit-SHA-t vagy tageket fogad el. A Composer elérési útjának PHP-val futtatható Composer-fájlra kell mutatnia.

1. Ellenőrizd a kiadás jóváhagyott SHA-ját, a szabad tárhelyet, a visszaállítható külső mentést, a futó háttérfeladatok befejezését, a DNS-t és az SSL-t. A beállított aktív hostok közül bármelyik elérhetetlensége sikertelen ellenőrzést jelent. A helyi repository követett fájljai legyenek tiszták. A ténylegesen ellenőrzött, telepítéshez tartozó aldomain-symlinkeket külön-külön vedd fel a helyi `.git/info/exclude` fájlba. Ismeretlen mappát vagy módosítást vizsgálj ki.
2. Első összevonáskor rögzítsd a barber és a nails korábbi symlinkjének pontos célját, és mentsd a régi demóalkalmazásokat az SQLite-adatbázisaikkal. Ezek a közös webgyökér mellett vannak, ezért külön mentést igényelnek. Az 1V átállási ablakában az ellenőrzött régi demólinkeket az üzemeltető irányítja a közös gyökérre. A `salon:link-subdomain` kizárólag ellenőrzött Hostinger-helykitöltőből készít új bekötést. A két bemutató tenantot a kiadási szkript hozza létre a migrációk után. A meglévő ügyfélrekorddal ütköző demónév leállítja a műveletet.
3. Futtasd a kiadást. Az alapértelmezett PHP a `/opt/alt/php84/usr/bin/php`. A `PHP_BIN`, `COMPOSER_BIN` és `MYSQLDUMP_BIN` változókkal a megfelelő telepített programok választhatók ki.

```bash
cd ~/domains/szalon.pro/public_html
bash scripts/deploy-hostinger.sh "$JOVAHAGYOTT_SHA"
```

A szkript karbantartási módot kapcsol. A `~/domains/szalon.pro/backups` privát alkönyvtárába menti az előző és a célcommitot, az adatbázis tömörített SQL-dumpját, az előző commit forrását, valamint a `public` és a `storage/app` állományait. A médiaarchívum a symlinkeket hivatkozásként tárolja. A hitelesítő adatok a Laravel által feloldott konfigurációból, rövid életű, csak az adott felhasználó által olvasható MySQL-kliensfájlba kerülnek. A `.env` és a külső médiatároló saját, védett üzemeltetői mentést igényel. Másik környezet helyi próbájához a `BACKUP_ROOT` a webgyökéren kívüli mappára állítható.

A csomagok telepítését a migrációk, a demók előkészítése, a Filament-eszközök frissítése, a `public/storage` céljának ellenőrzése, a gyorsítótárak építése és a sorfeldolgozók újraindítási jelzése követi. A `schedule.txt` tartalmazza a regisztrált ütemezést. A hPanel cron és a munkások tényleges működését ezután a friss futási napló és a sorok feldolgozása alapján ellenőrizd.

A megnyitás után a `salon:tenants --smoke` minden aktív példány és konfigurált demó `/up` és `/` címét ellenőrzi. A sikerhez HTTP 200, a webhelyhez tartozó `X-SzalonPRO-Host` fejléc a `/up` válaszon, valamint valódi kezdőoldal szükséges. Az eredmény a `tenant-smoke.txt` fájlba kerül. Ha egy host hibázik, a szkript hibakódot ad, az összes host eredménye látható, és a már megnyitott alkalmazás elérhető marad. A host javítása után ismételd meg az ellenőrzést. A `salon:tenants` kapcsoló nélkül listázza az összes tenant állapotát, nyelveit, pénznemét, aldomain-bekötését és az utolsó foglalás létrehozásának idejét.

### Első 1V átállás a két önálló demóról

A központi demóhubon ellenőrizd a `SALON_DEMO_HUB=true` beállítást és mindhárom külön célcímet. A `SALON_DEMO_SALON_URL` a központi fodrászbemutatóra, a `SALON_DEMO_BARBER_URL` a barber hostra, a `SALON_DEMO_NAILS_URL` a körmös hostra mutasson. Üres célcímekkel hiányoznak a megfelelő demókártyák linkjei. Konfiguráció-gyorsítótárazás után a telefonos nézetből is nyisd meg mindhárom vendég- és tulajdonosi demót.

1. A barber és a nails korábbi alkalmazását, SQLite-adatbázisát, feltöltéseit és pontos linkcélját külön mentsd. A titkos konfigurációhoz a védett üzemeltetői tárolót használd. Az eredeti könyvtárakat a sikeres átállás után legalább hét napig tartsd meg. Nézd át az aktív tenantok hostjait is. Ha például egy aktív pilot vagy régi QA-példány DNS-e hiányzik, kérj döntést a tulajdonosától a DNS helyreállításáról vagy a tenant állapotáról. A smoke az ilyen hostot hibaként jelzi.
2. Az első munkamenetben indítsd a szkriptet az opcionális `--pause-for-demo-links` kapcsolóval. A mentés, a migrációk, a demótelepítő és az eszközök frissítése után a szkript karbantartási módban megvárja a linkcserét. A második munkamenetben a `salon:tenants` kimenetében ellenőrizd a `barber` és `nails` példányt.
3. A második munkamenetben a következő Bash-parancsok mindkét meglévő symlink célját ellenőrzik, majd egyenként atomikusan cserélik a hivatkozásokat. Ha a tárhely szerkezete eltér, állj meg, és ellenőrizd a tényleges útvonalakat. A `CUTOVER` mappát és a benne maradó visszaállító linkeket is őrizd meg hét napig.

```bash
set -euo pipefail
cd ~/domains/szalon.pro/public_html
ROOT=$(pwd -P)
mkdir -p -m 700 ../backups
CUTOVER=$(mktemp -d ../backups/demo-cutover-XXXXXX)
for slug in barber nails; do
    test -L "$slug"
    previous=$(realpath "$slug")
    old_app=$(realpath "../$slug-app")
    test "$previous" = "$old_app" || test "$previous" = "$old_app/public"
    cp -P -- "$slug" "$CUTOVER/$slug.previous"
    ln -s . "$CUTOVER/$slug.next"
done
test "$(stat -c %d "$CUTOVER")" = "$(stat -c %d .)"
for slug in barber nails; do
    test "$(readlink "$slug")" = "$(readlink "$CUTOVER/$slug.previous")"
    mv -T -- "$CUTOVER/$slug.next" "$slug"
    test "$(realpath "$slug")" = "$ROOT"
done
```

4. Ha Judit aktív példánya még a Hostinger alapoldalát mutatja, ugyanebben a karbantartási ablakban futtasd a `salon:link-subdomain judit --dry-run` parancsot az új kóddal. Ellenőrizd a forrást, a külső mentési célt és a tenantot, majd végezd el a bekötést a `--dry-run` elhagyásával. Jegyezd fel a mentési útvonalat a visszaállításhoz.
5. Folytasd az első munkamenetet. A szkript ellenőrzi mindkét új célt, megnyitja az alkalmazást, és lefuttatja a teljes hostlistát. Nyisd meg a két demó vendég- és olvasó tulajdonosi felületét is. Visszaálláskor a közös gyökérben készíts munkapéldányt a két mentett linkből, majd `mv -T` segítségével állítsd vissza az eredeti helyükre. Ellenőrizd, hogy mindkettő az eltárolt régi alkalmazást szolgálja ki. Részleges linkcsere esetén csak a már lecserélt linket kell visszaállítani.

### Visszaállítás

1. Jegyezd fel, mikor nyílt meg a kiadás, és érkezett-e azóta foglalás vagy más új adat. A teljes SQL-visszaállítás minden tenantra kihat. Az új adatokat egyeztesd a tulajdonossal, és készíts külön mentést az aktuális állapotról. Állítsd karbantartási módba a közös alkalmazást, és várd meg a folyamatban lévő feladatokat.
2. A kiválasztott kiadás mentési könyvtárában futtasd a `sha256sum -c SHA256SUMS` parancsot. A `previous-sha`, a `database.sql.gz` és a `files.tar.gz` ugyanahhoz a kiadási ponthoz tartozzon. A dumpot először üres, elkülönített MySQL-adatbázisba töltsd, a fájlokat üres helyre bontsd ki. Ellenőrizd a tenantokat, a foglalások számát és a hivatkozott médiafájlokat.
3. Az elfogadott visszaállítási pontnál állj vissza a `previous-sha` szerinti commitra, telepítsd a lock fájl szerinti korábbi csomagokat, és állítsd be a visszatöltött adatbázist. A korábbi adatbázis és média állapotát tartsd meg az egyeztetésig. A `public` és `storage/app` könyvtárakat a kibontott mentésből állítsd vissza. A védett alkalmazáskulcsnak egyeznie kell a mentett adatok kulcsával. A külön demókra való visszatéréskor a rögzített eredeti symlinkcélokat használd.
4. A korábbi kóddal futtasd az `optimize:clear`, `filament:assets`, `config:cache`, `route:cache`, `view:cache`, `queue:restart`, végül az `up` Artisan-parancsot. Ellenőrizd a `public/storage` célt, a korábbi hostlistát, a főoldalakat, a belépést, egy meglévő foglalás megtekintését és az ütemező következő futását.

Példa az elkülönített visszatöltésre. A MySQL-kliens a jelszót interaktívan kéri.

```bash
cd "$MENTES_KONYVTARA"
sha256sum -c SHA256SUMS
set -o pipefail
gzip -dc database.sql.gz | mysql --host="$DB_HOST" --user="$DB_USER" --password "$URES_PROBA_ADATBAZIS"
tar -xzf files.tar.gz -C "$URES_PROBA_KONYVTAR"
```

A bekötési parancs a Hostinger statikus alapoldalát a lapcím és a szolgáltatói hivatkozás alapján ismeri fel. Eltérő sablonhoz egy ellenőrzött, eredeti szolgáltatói fájl SHA-256 lenyomata adható meg a `SALON_SUBDOMAIN_PLACEHOLDER_SHA256` értékében. Ilyenkor kizárólag a bájtra egyező fájl köthető be.
