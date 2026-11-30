Üdvözlünk a SzalonPRO-ban!

Elkészült a {{ $salon->name }} saját felülete.
A szalon címe: {{ $salonUrl }}

Jelszavadat itt állíthatod be: {{ $inviteUrl }}
A meghívó egyszer használható, és {{ $expiresAt->copy()->timezone('Europe/Budapest')->format('Y. m. d. H:i') }}-ig érvényes (magyar idő).

Így indíthatod el a foglalásokat:
1. Add meg a szolgáltatásaidat, áraikat és időtartamukat.
2. Állítsd be, ki mikor fogad vendégeket.
3. Válaszd ki a szalon színeit, és tölts fel saját képeket.

Kérdésed van? A SzalonPRO csapatát itt éred el: {{ config('mail.from.address') }}
