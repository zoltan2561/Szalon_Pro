# 2P – Helyi ügyfélbiztonsági ellenőrzés

Vizsgált alap: bec17c7 és az erre épülő 2M, 2O. A vizsgálat helyi HTTP-kernelben, eldobható SQLite-adatbázissal és tesztazonosítókkal futott.

| Szint | Eredmény | Bizonyíték |
|---|---|---|
| P0 | A vizsgált esetekben nem találtunk tenantok közötti adathozzáférést. | TenantRoutePolicyTest végigjárja a web.php alkalmazásútvonalait, ellenőrzi a tényleges route-egyezést, a tenant-session middleware-t és a másik ügyfélhez tartozó bejelentkezés elutasítását. |
| P1 | Konkrét idegen rekordokkal külön ellenőrzés készült a vendégre, foglalásra, fotóra, utalványra, PDF-re, várólista-tokenre, értesítésre és támogatói belépőjegyre. | A helyes tenantban bejelentkezett tulajdonos kilenc idegen objektumkérése 403/404. A belépőjegy felhasználatlan marad. A főadminjogot a TenantAdministrationTest és a TrialRequestTest is ellenőrzi. Az összes útvonalat bejáró teszt a munkamenet határát vizsgálja; az objektumtulajdonlást ezek a külön esetek fedik. |
| P1 | Függőségek javítva. | A Composer kezdetben 54 advisory–csomag találatot adott 15 csomagon. A meglévő verziókorlátokon belül 19 frissítés és egy tranzitív csomag került a lockfájlba. Laravel 13.46.0, Filament 5.12.5. Az ismételt composer audit --locked üres advisory- és abandoned-listát adott. |
| P2 | A foglalási megerősítéseknél a percenkénti és óránkénti IP-korlát mellé normalizált e-mail-címenként óránként hat próbálkozás került. | BookingAbuseProtectionTest és TenantRoutePolicyTest. A meglévő jelszó-visszaállítás IP-t és címzettet, a várólista IP-t és kontaktot, a belépés, meghívás és próbaigénylés az útvonalhoz rendelt limitet használja. Az alkalmazás érvénytelen, tömbként érkező belépési e-mail mellett is kezeli a limitkulcsot. |
| P2 | Production környezetben a Secure munkamenetsüti alapértéke bekapcsolt. | Helyi HTTPS-kérésen ellenőrzött HttpOnly, SameSite=Lax, Secure, CSP frame-ancestors, X-Frame-Options és Referrer-Policy. Kikapcsolt debug mellett a 404-oldal nem ad veremlistát vagy helyi abszolút útvonalat. |
| P3 | A telepített npm-fa auditja nulla találatot jelzett. | A repóban nincs követett npm lockfájl. Az audit a helyi node_modules/.package-lock.json másolatán futott elkülönített mappában. Más gépen később feloldott verziókra ez nem bizonyíték. |

A tesztek az alkalmazást ellenőrzik. Az éles CDN válaszfejlécei, a tényleges levelezőszolgáltató és az éles sütibeállítások külön kiadási ellenőrzés alá tartoznak.
