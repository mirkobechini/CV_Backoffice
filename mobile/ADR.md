# Architecture Decision Record — App mobile

**Progetto:** Gestione Flotta (CV_Backoffice) — app mobile **Data:** 2026-12-23 **Autore:** Mirko
**Stato complessivo:** PROPOSTA — da confermare dopo lo spike (vedi sotto). Nessun codice mobile scritto.

## Decisione
App companion per iOS/Android che usa un sottoinsieme del backoffice (consultazione veicoli/scadenze/guasti/attrezzature, segnalazione guasti con foto, scansione QR attrezzature), con consultazione offline. Il backoffice web resta l'applicazione completa.

## Contesto
Volontari di associazioni ambulanza operano spesso fuori sede/con rete scarsa. Stack già PHP/Laravel: NativePHP Mobile permette di riusare competenze e parte del codice.

## Piattaforme scelte
- Client: NativePHP Mobile 4.x + `nativephp/mobile-ui` (UI nativa SuperNative) — status: **proposta**
- Backend: Laravel esistente, nuova API `/api/v1` con Sanctum — status: **proposta**
- DB on-device: SQLite (unico supportato); DB server invariato (MySQL)
- Build/deploy: Android da Windows (Android Studio); iOS via Bifrost (cloud) o Mac; store: Google Play, App Store — non definito il piano Bifrost

## Decisioni architetturali
1. **NativePHP invece di Expo/React Native** — *proposta*. Motivo: stesso linguaggio/stack, riuso validazioni e logica PHP. Scartata: React Native (secondo stack, API client duplicato).
2. **UI nativa (`<native:*>`) invece di WebView con tutto il backoffice** — *proposta*. Motivo: portare il backoffice Blade/MySQL on-device su SQLite è troppo rischioso e duplicherebbe il codice. Scartata: WebView `php` completa.
3. **API-first (Sanctum), il server resta fonte di verità** — *proposta*. Motivo: il codice PHP nel bundle è leggibile → nessun segreto/DB remoto nell'app; autorizzazione (gruppo attivo, ruolo) solo lato server.
4. **Token Sanctum per-device con scadenza**, salvato in SecureStorage — *proposta*. Dalle docs: Sanctum di default non scade (impostare `expiration`), non basta controllare l'esistenza del token (va validato usandolo), valutare refresh. Alternativa gratuita a SecureStorage ($49): `Crypt` con chiave nel Keychain/Keystore — da decidere. Scartata: sessione/cookie.
5. **Offline fase 1 = sola lettura con delta sync**; fase 2 = scritture additive con outbox idempotente — *proposta* (dettagli nello stack file).
6. **Altre alternative valutate**: PWA (più economica, offline/push iOS limitati) — da riconsiderare se lo spike fallisce.

## Componenti principali (previsti)
- `api/v1` auth: login/logout/revoca token, selezione gruppo attivo.
- `api/v1/sync`: delta per risorsa (`since` cursore, record + tombstone), scoping per gruppo/ruolo come le policy web.
- App: layout con tab (Veicoli, Scadenze, Guasti, Attrezzature), dettaglio, form guasto con foto (Camera), scanner QR.
- Outbox locale + coda upload foto (solo foreground).

## Vincoli
- Solo SQLite on-device; dati persi alla disinstallazione.
- Thread PHP unico: lavoro pesante in code; liste paginate/virtuali.
- Mancano gd/imagick: elaborazione immagini/PDF solo server.
- Nessun componente tabella; calendario scadenze da costruire a mano; grafici: barre sì, torta non documentata.
- Solo `APP_ENV=production` pubblicabile sugli store; `.env` nel bundle → `cleanup_env_keys`.
- OTA gratuito ma solo via Bifrost; background/notifiche locali plugin a pagamento ($99 ciascuno), iOS decide quando girano i task.
- Costi indicativi: Apple Developer $99/anno, SecureStorage $49, Scanner $49, push Firebase $99, Bifrost da ~$10/mese (da verificare).
- `nativephp/mobile-ui` è 0.x, NativePHP con minor ravvicinate: fissare versioni, leggere changelog.
- Plugin con minimi OS dichiarati iOS 18.2 / Android 26: verificare compatibilità col parco dispositivi dei volontari.
- Segui AGENTS.md: UI in italiano con i18n (`supported_locales`), tema arancione/Saru, nessun segreto nel bundle, `.specs/` non committata.

## Cosa NON è in scope
- Portare tutto il backoffice (statistiche, admin, gestione gruppi/utenti) nell'app.
- Sync bidirezionale generale con merge complessi; scritture offline su record esistenti in fase 1.
- Accesso diretto al DB MySQL dall'app.

## Rischi / da verificare con lo spike (~2 giorni)
1. Auth: la pagina middleware indica che header/cookie nelle navigazioni derivano dalla richiesta di avvio; la pagina Authentication non descrive l'invio del token → verificare come allegare `Authorization: Bearer` alle chiamate HTTP verso il server e come proteggere le schermate (middleware su `Route::native`).
2. `SecureStorage::get()` — esempi della doc incoerenti (stringa vs `['value']`): verificare il valore di ritorno.
3. Layout condivisi: `Route::nativeGroup(TabsLayout::class, …)` con `TabBar`/`Tab::link`; drawer/`usesNativeChrome()` non verificati sul testo originale.
4. Lifecycle: `mount()` una sola volta, `onResume()` al ritorno → usare `onResume()` per ricaricare i dati dopo sync.
5. Build Android da Windows, resa tema arancione/dark (`primary => orange-600` non confermato), performance lista da SQLite, dimensione bundle, `ValidationException` fuori dagli handler di interazione non catturate.

## Feature future pianificate
- Fase 1: lettura offline (veicoli, scadenze, guasti, attrezzature).
- Fase 2: segnalazione guasto offline con foto; scansione QR.
- Fase 3 (opzionale): notifiche push/locali, OTA via Bifrost.

## Riferimenti
Stack file: `E:\Dev\AI_Files\stacks\nativephp.md`. Docs: nativephp.com/docs/mobile/4.
