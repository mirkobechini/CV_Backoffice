# Architecture Decision Record — App mobile

**Progetto:** Gestione Flotta (CV_Backoffice) — app mobile **Data:** 2026-12-23 **Autore:** Mirko
**Stato complessivo:** spike Android positivo (2026-12-23); architettura **accettata** per fase 1, con le decisioni sotto. L'app vivrà in un **repo separato** (nessun codice mobile nel backoffice).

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
6. **Repo separato, privato e minimale per l'app** — *accettata*. Motivo: l'APK contiene tutta l'app Laravel e il `.env` (verificato nello spike, bundle ~31 MB): nel repo del backoffice finirebbe tutto il suo codice. Il repo mobile contiene solo NativeComponents, `routes/mobile.php`, client API e un `.env` dedicato con `APP_KEY` diversa e senza segreti del backoffice. Scartata: stesso repo (fuga di codice/config, build lente, test accoppiati).
7. **Distribuzione a fasi** — *accettata*: (1) uso personale, APK firmato su GitHub Releases + controllo aggiornamenti in-app (link al browser); (2) beta chiusa con volontari (test chiuso Google Play); (3) pubblicazione sugli store. Nessun OTA/Bifrost finché non serve.
8. **API `/api/v1` trattata come pubblica e stabile** — *accettata*. Le app installate restano su versioni vecchie: versionamento, deprecazioni annunciate, versione minima supportata (risposta 426/410 → schermata "aggiorna l'app"). Il sync a delta esiste già (issue #759, v2.14.0).
9. **Token e cache sul telefono** — *accettata per fase 1*: token Sanctum per-device con scadenza breve e revoca dal backoffice, salvato con `Crypt`; SecureStorage/Keystore ($49) da fase 2. Cache SQLite non cifrata: limitare i campi sincronizzati al necessario.
10. **Altre alternative valutate**: PWA (più economica, offline/push iOS limitati) — da riconsiderare se lo spike fallisce.

## Esito spike (#758, Android emulator API 36)
Verificato: build da Windows, login Sanctum sull'API esistente, token persistente, navigazione lista→dettaglio, ricerca, offline da cache SQLite, tema arancione + dark, 106 migrazioni su SQLite. **Non verificato:** iOS, dispositivo fisico, Bifrost, SecureStorage, Camera/Scanner, integrazione col sync a delta, scritture/outbox, performance con molti record, 2FA nel login.
Trappole: le route native non devono usare `/` o `/login` (sostituiscono le web) → prefisso `/m`; `NATIVEPHP_START_URL` letto solo dal `.env` nel bundle (`native:run --start-url=/m`); su Windows servono JDK 17 e rimuovere `NoDefaultCurrentDirectoryInExePath`; primo build ~8 min.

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
- Nome pubblico: **SaruFleet** (scelto 2026-12-29; da verificare disponibilità su Play Store/App Store prima della fase 3).
- Identificativo app (`NATIVEPHP_APP_ID`) **definitivo** una volta pubblicata: da scegliere prima della fase 2 (quello dello spike è provvisorio).
- Firma: keystore proprio per gli APK (stessa chiave + `NATIVEPHP_APP_VERSION_CODE` crescente per aggiornare sopra); per Play usare Play App Signing (chiave di upload separata). Keystore fuori dai repo, con backup.
- Segui AGENTS.md: UI in italiano con i18n (`supported_locales`), tema arancione/Saru, nessun segreto nel bundle, `.specs/` non committata.

## Requisiti per la pubblicazione (fase 3, da riverificare allora)
- Google Play: quota una tantum, test chiuso con numero minimo di tester/giorni, AAB, scheda dati (Data safety). Apple: Developer $99/anno, Mac o Bifrost, account demo per i revisori (multi-associazione da spiegare).
- Privacy: informativa pubblica (URL) per l'app, dichiarazione dati raccolti (targhe, scadenze, dati utenti), GDPR; termini di servizio, pagina di supporto e contatto.
- Solo build `APP_ENV=production`, HTTPS obbligatorio, nessuna URL locale/fallback localhost.
- Iscrizione e gestione account restano sul web (l'app non crea utenti); ricontrollare gli obblighi di cancellazione account se cambia.
- Selettore del gruppo attivo in app vs gruppo singolo: da decidere.

## Cosa NON è in scope
- Portare tutto il backoffice (statistiche, admin, gestione gruppi/utenti) nell'app.
- Sync bidirezionale generale con merge complessi; scritture offline su record esistenti in fase 1.
- Accesso diretto al DB MySQL dall'app.

## Rischi residui (esito spike: punti 1, 3, 4, 5 risolti su Android; restano 2, iOS, dispositivo fisico)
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
