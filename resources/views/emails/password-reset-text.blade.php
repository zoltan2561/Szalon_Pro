{!! $salon->name !!} – Jelszó-visszaállítás

A munkatársi belépésedhez jelszó-visszaállítást kértek. A következő hivatkozás egyszer használható és {{ $expiresMinutes }} percig érvényes.

Új jelszó beállítása: {!! $resetUrl !!}

Ha nem te kérted, nincs teendőd. A jelszavad változatlan marad.

{!! implode(' · ', array_filter([$salon->name, $salon->email])) !!}
