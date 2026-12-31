# Changelog

Tutte le modifiche significative a questo progetto saranno documentate in questo file.

## [v2.18.0] - 2026-12-31

### Security

- Permessi per ruolo: il capo sceglie per sottocapo e membro, area per area, tra nessuno, solo dati base, vede e modifica (pagina "Permessi"). I permessi bloccano pagine, esportazioni e API, non solo il menu. Il membro di default vede solo sigla, targa, nome e veicolo delle attrezzature e i guasti aperti o in lavorazione; l'accesso diretto via indirizzo alle altre pagine non è più possibile. Notifiche e report riepilogativo rispettano i permessi; registro attività e impostazioni sono riservati al capo.

### Added

- Attività periodiche (capo/sottocapo): card "Da fare" in dashboard con rilevazione km e lavaggi (si completano dai dati) e controlli attrezzature, ossigeno, pressione gomme e livelli (spunta per mezzo, con autore e data). Disattivate di default; dalla pagina "Attività periodiche" si attivano e si scelgono ripetizione (settimanale, mensile, trimestrale, semestrale, annuale) e scadenza.

## [v2.17.0] - 2026-12-30

### Changed

- Dashboard: la card rifornimenti mostra un flag "Forse serve gasolio" con la data dell'ultimo rifornimento; indicatori riorganizzati su due righe con i nuovi "Da rifornire" e "Lavati nel mese".

## [v2.16.0] - 2026-12-30

### Added

- Dashboard: card "Rifornimenti previsti" (capo/sottocapo) con i mezzi stimati a metà serbatoio (metà dell'intervallo tipico tra rifornimenti; con un solo rifornimento si usa quello della flotta) e l'elenco di quelli senza rifornimenti da tanto o mai registrati (issue-768).

## [v2.15.1] - 2026-12-29

### Security

- Aggiornate le dipendenze vulnerabili: `livewire/livewire` 4.4.14 (critica, esecuzione di codice remoto, bloccava il deploy), `egulias/email-validator` 4.0.7, `league/commonmark` 2.12.1, `masterminds/html5` 2.15.1, `nesbot/carbon` 3.17.0, `nette/utils` 4.1.7 (issue-766).

## [v2.15.0] - 2026-12-29

### Added

- Preset appuntamenti: pagina di gestione per capo/sottocapo (nome, tipo attività, officina, costo, note, rientro in giornata) e voci rapide nel menu "Nuovo appuntamento" (lista appuntamenti, dashboard, menu + mobile) che precompilano il form con data di oggi (issue-764).

## [v2.14.0] - 2026-12-23

### Added

- API di sincronizzazione a delta per l'app mobile (sola lettura): `GET /api/v1/sync/{vehicles|deadlines|issues|equipment|maintenance-records}?since=&limit=`. Restituisce solo i record cambiati dopo un cursore opaco, le cancellazioni (`deleted`, anche per record usciti dal gruppo dell'utente o hard delete) e risponde `410` se il cursore è invalido, scaduto o di un altro gruppo. Tabella `sync_tombstones` con pulizia giornaliera (`sync:prune-tombstones`, conservazione 90 giorni) (issue-759).

## [v2.13.0] - 2026-12-22

### Changed

- Refactoring puro, nessun cambio di comportamento: `Searchable::scopeSearch()` aveva 5 livelli di annidamento, ridotti estraendo la condizione per singola colonna in `applySearchColumn()` (audit 2026-12-22).

## [v2.12.0] - 2026-12-22

### Security

- Registro attività: la rotta era raggiungibile per URL diretto da qualunque membro base del gruppo, non solo capo/sottocapo, nonostante il link in nav fosse già nascosto. Aggiunto lo stesso controllo già usato in StatisticsController (audit sicurezza 2026-12-22).
- Aggiornate le dipendenze con vulnerabilità note segnalate da `composer audit` (audit sicurezza 2026-12-22): `laravel/framework` v13.45.0→v13.48.0 (chiude anche gli advisory transitivi su `symfony/*` e `guzzlehttp/guzzle`), `livewire/livewire` v4.4.8→v4.4.13, `mtdowling/jmespath.php` 2.9.2→2.11.0, `masterminds/html5` 2.11.0→2.13.0. `composer audit` ora non segnala più vulnerabilità.

### Fixed

- Autoeliminazione account: un capo poteva eliminare il proprio account senza indicare un successore valido, lasciando il gruppo senza nessun capo per sempre se aveva altri membri. Ora un successore è obbligatorio in quel caso (audit sicurezza 2026-12-22).

### Changed

- Refactoring puro, nessun cambio di comportamento: spezzati i file oltre la soglia di dimensione (standard anti-debito). `GenerateNotifications` ora è solo l'orchestratore, la logica di generazione eventi vive in `NotificationEventGenerator`; i test di `GroupControllerTest` e `GenerateNotificationsCommandTest` sono stati divisi per area funzionale.

## [v2.11.0] - 2026-12-10

### Fixed

- Pagine admin lente a caricare, sia da mobile che da web: `User::activeGroup()`/`roleIn()` eseguivano una query al DB ad ogni chiamata, richiamati internamente da ogni scope `forCurrentUser()`/`visibleToCurrentUser()` e da ogni controllo `@can` di riga nelle liste — una pagina con più righe arrivava a decine di query identiche solo per ritrovare sempre lo stesso gruppo/ruolo attivo. Memoizzati sull'istanza utente (segnalato da Mirko 2026-12-10).

## [v2.10.0] - 2026-12-10

### Fixed

- Report via email (giornaliero/settimanale/mensile) illeggibile su alcuni client (Outlook, app Gmail): mancava il wrapper `<html><head>` attorno allo stile, scartato da questi client — il report arrivava come lista piatta senza colori né layout. Corretta anche la data in intestazione, fissa invece che quella reale (segnalato da Mirko 2026-12-10).

## [v2.9.0] - 2026-12-07

### Added

- Pulsante "Scatta foto" nel form del guasto, accanto a quello per caricare un file: su mobile apre direttamente la fotocamera invece della galleria (segnalato da Mirko 2026-12-07).

### Fixed

- Upload della foto di un guasto in errore 500, e foto già caricate che non si vedevano più nella pagina di dettaglio: aws-sdk-php calcolava di default un checksum extra per le richieste verso il disco R2, non supportato da Cloudflare R2 nello stesso modo di S3 (segnalato da Mirko 2026-12-07).
- Aggiornato `laravel/framework` per una vulnerabilità alta (CVE-2026-142610, validazione numerica con esponente estremo poteva esaurire risorse).

## [v2.8.0] - 2026-11-30

### Added

- Rientro per singola attrezzatura in un appuntamento con più attrezzature (es. revisione di 10 estintori): si può completare l'appuntamento segnando solo quelle già tornate, lasciandolo aperto per le rimanenti — richiamabile di nuovo quando tornano, senza dover creare un appuntamento a parte. La scheda appuntamento mostra lo stato (rientrata il gg/mm / in sospeso) per ciascuna (segnalato da Mirko 2026-11-30).

### Fixed

- Freccia "‹" indietro nella topbar delle schede di dettaglio, su mobile: area di tocco troppo piccola, a volte senza alcun effetto al tap (segnalato da Mirko 2026-11-30).
- Edge (anche su mobile) disegnava un proprio occhiello nativo sovrapposto a quello dell'app nei campi password di login e recupero password, risultando in due occhielli decentrati (segnalato da Mirko 2026-11-30).

## [v2.7.0] - 2026-11-28

### Changed

- Un membro semplice (non capo/sottocapo) ora vede in sidebar/dashboard solo Veicoli e Attrezzature: nascoste le voci/card di gestione e reportistica (Scadenze, Registro Attività, Impostazioni, Report, Km, Lavaggi, Officine, Tipi, ecc.). Dentro la scheda di un veicolo vede solo i guasti aperti e i pneumatici montati, non lo storico; stesso filtro "solo aperti" per i guasti attrezzature (segnalato da Mirko 2026-11-28).

### Added

- Il capo può ora eliminare definitivamente l'account di un membro/sottocapo (non solo rimuoverlo dal gruppo) quando questo è il suo unico gruppo — prima non esisteva alcuna funzione per farlo, nonostante il messaggio di blocco di "Rimuovi dal gruppo" lo suggerisse da tempo (segnalato da Mirko 2026-11-28).

### Changed

- Email di notifica (`app:generate-notifications --email`): un solo messaggio riepilogativo per utente per ogni esecuzione, invece di un'email separata per evento, stesso principio già applicato a Telegram. Layout aggiornato con tema arancione coerente col resto dell'app e icona per tipo come il campanello in-app (segnalato da Mirko 2026-11-28, issue-711).

### Fixed

- Un utente con ruolo "membro" (non capo/sottocapo) vedeva comunque i pulsanti "Nuovo X"/Modifica/Elimina su tutta l'app, pur non potendoli usare (403 al click): ora nascosti ovunque in base agli stessi permessi già verificati lato server (segnalato da Mirko 2026-11-28).

### Fixed

- L'occhiello mostra/nascondi password (login, reset/conferma password, cambio password profilo, conferma 2FA, conferma eliminazione account) appariva accanto all'etichetta "Password" invece che dentro il campo (segnalato da Mirko 2026-11-27, issue-709).

## [v2.6.0] - 2026-11-27

### Changed

- Pulizia qualità del codice senza cambi di comportamento: parametro oggetto invece di 3 riferimenti in `GenerateNotifications`, rimossa duplicazione di `GroupPolicy` in `UserController`, estratto helper comune per il parsing date in `IssueCsvImporter`, estratti due trait da `Vehicle.php` e divisi due file di test oltre la soglia dimensionale (audit qualità 2026-11-25, blocco 6, issue-707).

- Notifiche Telegram: un solo messaggio riepilogativo per utente per ogni esecuzione del comando, invece di un messaggio separato per ogni evento (spezzato in più messaggi solo se supererebbe il limite di Telegram). Ogni evento nel riepilogo ha ora un'icona per tipo, come già il campanello in-app (segnalato da Mirko 2026-11-26).

### Fixed

- Il messaggio di guasto attrezzatura non indicava su quale veicolo si trovasse l'attrezzatura (es. un defibrillatore) — ora lo mostra quando l'attrezzatura è assegnata a un mezzo (segnalato da Mirko 2026-11-26).

### Added

- Appuntamento attrezzature: controllo di sovrapposizione date per attrezzatura (come già per i veicoli), blocco doppio-submit alla creazione (audit funzionale 2026-11-25, D2/D3).

### Fixed

- Si poteva completare un appuntamento attrezzature con data futura, facendo scattare subito la revisione/collaudo con date incoerenti — bloccato come già sul lato veicolo (audit 2026-11-25, D1).
- Un appuntamento attrezzature con attrezzature di gruppi diversi notificava entrambi i gruppi nominando anche l'attrezzatura dell'altro gruppo — il messaggio ora nomina solo le attrezzature del destinatario (audit 2026-11-25, D4).
- `destroy()` di un appuntamento attrezzature poteva rimandare a un 404 se "back" puntava alla show appena eliminata — stesso controllo già presente lato veicolo (audit 2026-11-25, D5).

## [v2.5.3] - 2026-11-26

### Changed

- Aggiornati symfony/http-kernel, symfony/mailer, symfony/routing (+ dipendenze indirette) a v8.1.12: 5 CVE segnalate il 2026-11-25, `composer audit` ora limpio (issue-699).

## [v2.5.2] - 2026-11-26

### Fixed

- Eliminare un tipo di attrezzatura ancora in uso cancellava a cascata TUTTE le attrezzature di quel tipo, di qualunque gruppo, irreversibilmente — ora bloccato con un messaggio chiaro (audit sicurezza 2026-11-25, A1).
- Un appuntamento attrezzature che coinvolge attrezzature di gruppi reali diversi (es. dopo una riassegnazione) poteva essere modificato/eliminato/completato da qualsiasi capo di qualsiasi gruppo, non solo da quelli coinvolti — vero cross-tenant write (audit sicurezza 2026-11-25, A2).
- Registrazione di revisioni/collaudi in blocco: aggiunto un controllo di autorizzazione esplicito oltre alla sola validazione esistente, come difesa in profondità (audit sicurezza 2026-11-25, A3).
- Completamento appuntamento attrezzature: un solo sì/no per TUTTI i guasti collegati, invece che uno indipendente per ciascuno — stesso bug già corretto sul lato veicolo nel 2026-10-19, reintrodotto qui (audit 2026-11-25, B1).
- Dashboard non invalidata quando cambia un guasto/appuntamento attrezzature (dati fermi fino a 5 minuti); corretto anche un secondo bug trovato nello stesso punto, una cache di relazione obsoleta quando un'attrezzatura veniva collegata subito dopo la creazione dell'appuntamento (audit 2026-11-25, B2).

### Changed

- Estratto il pattern "attrezzatura non assegnata = visibile a tutti" (duplicato 22 volte in 12 file) in `Equipment::scopeVisibleToGroup()`/`scopeVisibleToCurrentUser()` e gli equivalenti su `EquipmentIssue`/`EquipmentMaintenanceRecord` — nessun cambio di comportamento (audit qualità 2026-11-25, C1).

## [v2.5.1] - 2026-11-26

### Fixed

- Creazione utente, "password dimenticata" e rinvio link password (superadmin) davano 500 se l'invio email falliva (SMTP/Resend irraggiungibile), anche quando l'azione principale (creazione utente/gruppo) era già andata a buon fine — ora loggano l'errore e mostrano un messaggio chiaro invece di un 500 (`AccountMailer`) (issue-690).
- Menu mobile (sidebar off-canvas/bottom sheet): scrollare oltre l'inizio/fine faceva "traboccare" lo scroll sulla pagina dietro invece di fermarsi lì (scroll chaining del browser) (issue-689).

## [v2.5.0] - 2026-11-25

### Added

- Notifiche per guasti e appuntamenti attrezzature: finora `notify_on_equipment` copriva solo le scadenze fisiche (revisione/collaudo), non i guasti segnalati (`EquipmentIssue`) né gli appuntamenti (`EquipmentMaintenanceRecord`). Riusano i toggle `notify_on_issue`/`notify_on_maintenance` già esistenti, stesso trattamento "non assegnata = visibile a tutto il gruppo" già usato per le scadenze (issue-683).
- Due nuove card dashboard: "Guasti attrezzature aperti" e "Prossimi appuntamenti attrezzature", stesso gap di prima — oggi la dashboard mostra solo scadenze fisiche delle attrezzature, non guasti/appuntamenti (issue-685).
- Menu "+" (FAB mobile e dropdown desktop): aggiunte le scorciatoie "Nuovo guasto attrezzatura" e "Nuovo appuntamento attrezzatura" (le route esistevano già, non erano collegate da questi due punti) (issue-687).

## [v2.4.0] - 2026-11-25

### Added

- Selezione attrezzature completate (completamento appuntamento): ora mostra nome, matricola e mezzo assegnato (se c'è) di ciascuna attrezzatura, non solo il nome — necessario per distinguerle quando più attrezzature dello stesso tipo sono coinvolte nello stesso appuntamento.
- Scheda attrezzatura: nuovo storico interventi (tutti gli appuntamenti di cui l'attrezzatura ha fatto parte, inclusi quelli ancora in programma), distinto dallo storico controlli (solo revisioni/collaudi effettivamente registrati) (issue-681).

## [v2.3.0] - 2026-11-24

### Added

- Completamento appuntamento attrezzature: quando coinvolge più attrezzature (es. revisione di 10 estintori), ora si può indicare su quali è stato effettivamente eseguito l'intervento (le altre restano collegate per lo storico, da riprogrammare). Se l'appuntamento è di tipo Revisione o Collaudo, per le attrezzature selezionate viene registrata la revisione/collaudo e aggiornata la relativa scadenza — stesso meccanismo già usato per la registrazione manuale, prima completamente separato dal completamento dell'appuntamento (issue-679).

### Fixed

- Build Vite segnalava un falso allarme "chunks are larger than 500 kB" per `heic2any` (decoder WASM di libheif, ~1.3MB): è già in dynamic import e scaricato solo da chi carica un file HEIC/HEIF, non c'era nulla da frazionare ulteriormente (issue-677).

## [v2.2.3] - 2026-11-23

### Fixed

- Privacy policy incompleta: non elencava i reali responsabili esterni del trattamento (Resend, Cloudflare R2, OpenRouter, Telegram) né un contatto reale per il titolare. Cookie di sessione senza flag `Secure` garantito in produzione (`SESSION_SECURE_COOKIE` non aveva un default legato all'ambiente) (issue-673).
- Il contatto privacy mostrato in `/privacy` usava l'indirizzo noreply delle email transazionali, non leggibile da nessuno. Ora è una nuova env dedicata (`PRIVACY_CONTACT_EMAIL`). Il nome mittente delle email (`MAIL_FROM_NAME`) cadeva sul default Laravel `"Example"` se non impostato, invece che sul nome dell'app — utile per distinguere questa app da altre che condividono lo stesso noreply (issue-675).

## [v2.2.2] - 2026-11-23

### Fixed

- Rifornimenti: il form non suggeriva l'ultimo km noto del veicolo (a differenza degli appuntamenti tagliando) e il km inserito non veniva mai salvato come lettura ufficiale (`MileageLog`) — restava isolato nel rifornimento, invisibile a pneumatici/scadenze a km/ultimo km noto del veicolo altrove nell'app. Ora entrambi allineati allo stesso meccanismo già usato per gli appuntamenti.
- Pagina Impostazioni lenta per il superadmin: l'elenco backup faceva una chiamata di rete separata per dimensione e data di ogni singolo file (su storage remoto R2/S3, 1+2N chiamate sincrone). Ora una sola chiamata di elenco fornisce già questi dati.

## [v2.2.1] - 2026-11-19

### Changed

- Dipendenze aggiornate (composer: laravel/pint, laravel/tinker, phpunit, spatie/laravel-activitylog, resend/resend-php; npm: vite, sass, tailwindcss, @tailwindcss/postcss, laravel-vite-plugin). `composer audit` pulito.

## [v2.2.0] - 2026-11-18

### Added

- Lo scan del libretto ora incrocia i dati di omologazione (carburante, cilindrata, potenza, massa massima) con il catalogo [openvehicle-data](https://github.com/mirkobechini/openvehicle-data), cercando la variante esatta per codice di omologazione (campo D.2) letto dalla foto — prima questi campi venivano solo indovinati dall'AI, spesso in modo sbagliato (es. carburante sempre "benzina"). L'AI resta l'unica fonte se il catalogo non trova un riscontro. Badge "Dal catalogo" nel form quando il dato viene dal catalogo.
- Elenco guasti: nuova vista a card (in alternativa alla tabella), raggruppata per veicolo, con filtro di default sui soli guasti non chiusi.

## [v2.1.1] - 2026-11-18

### Fixed

- Pezzi ordinati/arrivati sui guasti: la sezione non era responsive (tabella + form illeggibili su mobile), il form di aggiunta non aveva etichette, il badge "Pezzi arrivati" scattava anche con una data di arrivo futura, lo storico del guasto non mostrava gli eventi di ordine/arrivo. Sezione ridisegnata a card con campi etichettati, badge corretto (arrivato solo con data odierna o passata), eventi aggiunti alla timeline.

## [v2.1.0] - 2026-11-18

### Fixed

- **Sicurezza**: il parametro `back` (dove tornare dopo un'eliminazione) non era validato in 3 controller (Scadenze, Appuntamenti, Appuntamenti attrezzature) — un valore esterno malevolo avrebbe reindirizzato l'utente fuori dall'app dopo l'azione (open redirect). Ora accettati solo path relativi o URL assoluti dello stesso sito.
- **Sicurezza**: cancellando un gruppo (superadmin) con i suoi veicoli, i dispositivi pedaggio/tessere carburante/attrezzature collegati restavano orfani ma pienamente vivi e interrogabili. Ora eliminati insieme a gruppo/veicoli, nella stessa transazione.
- **Sicurezza**: le API (Veicoli, Scadenze, Guasti, Appuntamenti) non avevano un tetto massimo su `per_page` — un client poteva forzare una query enorme. Ora limitato a 100.
- **Sicurezza**: l'estensione del file libretto salvato veniva presa dal nome dichiarato dal client (spoofabile), non dal contenuto reale; `registration_card` non aveva un limite di dimensione. Ora l'estensione è dedotta dal MIME reale, con un tetto di 8 MB.
- **Sicurezza**: il codice 2FA a 6 cifre restava valido per tutta la sua finestra (~30-90s) anche dopo essere già stato usato per accedere — ora un codice già usato viene rifiutato, sia su login web che API.
- **Sicurezza**: reset/cambio password non revocava i token API (Sanctum) esistenti — un token rubato restava valido. Ora revocati automaticamente.
- **Sicurezza**: nessun header CSP/X-Frame-Options — un sito esterno poteva incorniciare l'app in un iframe (clickjacking). Aggiunti CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`.
- Il CSP (vedi sopra) bloccava il dev server Vite (HMR) in locale — rilevato con una verifica live in browser dopo il merge. In ambiente locale `script-src`/`style-src`/`font-src`/`connect-src` ora includono l'origine del dev server Vite; in produzione resta invariato.
- **Sicurezza**: le note di tessere carburante/dispositivi pedaggio (dove si annotano anche i PIN) finivano in chiaro nello storico attività. Ora escluse dall'activity log.
- **Sicurezza**: il webhook Telegram rispondeva sempre 419 (CSRF), il controller non veniva mai invocato — verificato con una richiesta reale. Escluso dalla verifica CSRF (l'autenticità resta verificata internamente).
- **Sicurezza**: l'export dati personali (GDPR) ometteva impostazioni di notifica (incluso il collegamento Telegram), metadata dei token API, voci dell'activity log e stato 2FA. Ora incluse (il token di collegamento Telegram, un segreto temporaneo di 15 minuti, resta escluso).

### Added

- Tracciamento pezzi di ricambio ordinati/arrivati sui guasti: un guasto può avere più pezzi (nome, nota, data ordine opzionale, data arrivo sempre opzionale), aggiungibili più alla volta dalla scheda guasto. Badge secondario "Pezzi in attesa"/"Pezzi arrivati" accanto allo stato, senza introdurre un nuovo stato del guasto.

### Changed

- L'elenco scadenze mostrava solo l'etichetta relativa ("Manca X giorni") — per vedere la data effettiva serviva aprire ogni riga. Aggiunta la colonna "Data" (desktop e card mobile).
- Accessibilità: i messaggi di errore nei form rimasti (circa 37 viste) sono ora collegati ai rispettivi campi via `aria-describedby`, per chi usa un lettore di schermo (A3).

## [v2.0.1] - 2026-11-14

### Fixed

- **Sicurezza**: aggiornati `laravel/framework` (13.39.0→13.42.0) e le dipendenze Symfony transitive (`http-foundation`/`http-kernel`/`routing`/`yaml`/`filesystem`) per 9 vulnerabilità riportate il 2026-11-13/14 (CVE-2026-128083 e altre, trusted proxies/path traversal/host spoofing). `composer audit` ora pulito.
- Tornando indietro col browser dopo aver salvato un qualunque inserimento (veicolo, guasto, appuntamento, rifornimento, ecc.), il form riappariva ripopolato con i vecchi dati digitati e il pulsante "Salva" di nuovo cliccabile — un secondo click poteva creare un duplicato silenzioso (campi "normali"), oppure fallire con un errore di validazione fuorviante (campi data, gestiti da flatpickr: il valore visibile veniva ripristinato dal browser ma quello realmente inviato restava vuoto). Aggiunto `autocomplete="off"` a tutti i form di inserimento/modifica dell'app: tornando indietro il form è ora genuinamente vuoto, niente dati residui, niente rischio di doppio salvataggio.

## [v2.0.0] - 2026-11-03

### Added

- Rifornimenti: nuovo campo "Carburante" per singolo rifornimento, indipendente dall'alimentazione anagrafica del veicolo — un veicolo "ibrido" benzina/metano fa rifornimenti ora dell'uno ora dell'altro, e prima finivano tutti indistinti sotto "Ibrido" nelle statistiche carburante. Precompilato dal tipo del veicolo quando univoco (benzina/diesel/elettrico), scelta obbligatoria per i veicoli ibridi. Dati storici: backfill automatico per i veicoli non ibridi, i rifornimenti dei veicoli ibridi restano senza carburante impostato (nessun modo di dedurlo a posteriori) finché non modificati.
- Veicoli: nuovo campo "Carburanti ammessi" sulla scheda, visibile solo per i veicoli ibridi — indica esplicitamente quali carburanti specifici ammette (es. Benzina + Metano). Il form rifornimento mostra/seleziona solo i carburanti ammessi dal veicolo scelto (per i non ibridi, solo il loro unico tipo), invece delle 4 opzioni sempre tutte visibili.
- Lavaggi: nuova pagina dedicata "Lavaggi" in sidebar (Flotta → Carburante, Lavaggi, Pedaggi, Tessere) con lo storico completo dei lavaggi registrati, non solo quelli del mese corrente come la card dashboard. Stessa lista/filtri/ordinamento di "Appuntamenti", filtrata su `activity_type = Lavaggio` (nessuna nuova entità: un lavaggio resta un `MaintenanceRecord`). Nella lista Veicoli, nuova colonna "Ultimo lavaggio" (data dell'ultimo lavaggio concluso, "Mai" se nessuno registrato).

### Changed

- Veicoli: campo "Carburanti ammessi" spostato subito sotto "Carburante" nel form (prima dopo "Tipologia"); scheda veicolo: sotto "Carburante" ora mostra anche lo specifico per un ibrido (es. "Ibrido (Benzina, Metano)"), non solo "Ibrido".
- Veicoli: la card "Anagrafica" della scheda e il PDF scheda veicolo mostravano ancora il carburante raw ("ibrido" senza specifica) anche dopo la modifica precedente, che aveva corretto solo l'header — ora anche questi usano lo stesso specifico tra parentesi.
- Dashboard: la card "Lavaggi del mese" mostrava solo un badge "da lavare" per i veicoli non ancora lavati questo mese, senza dire quando erano stati lavati l'ultima volta — ora mostra la data dell'ultimo lavaggio registrato (anche di un mese precedente), o "Mai lavato" se non ce n'è nessuno.
- **Restyle "Saru" (fase 1/fondamenta)**: nuova palette arancione (tema chiaro e scuro) al posto dell'indigo precedente, sidebar riorganizzata per flusso di lavoro (Flotta/Manutenzione/Attrezzature/Report/Sistema) con contatori badge per guasti aperti e scadenze imminenti, logo scimmia Saru al posto dell'icona generica. Vedi `docs/ADR.md` §19. Solo fondamenta condivise (layout, variabili CSS, sidebar/topbar): le singole pagine saranno ridisegnate nelle fasi successive.
- **Restyle "Saru" (fase 2)**: scheda veicolo riorganizzata da 11 card impilate in scheda a tab (Panoramica/Scadenze/Manutenzioni/Pneumatici/Attrezzatura/Storico). Navigazione mobile (<768px): sidebar off-canvas sostituita da top bar + bottom nav (Dashboard/Veicoli/azione rapida/Guasti/Menu), con supporto a `env(safe-area-inset-top/bottom)` per notch/Dynamic Island e home indicator.
- **Restyle "Saru" (fase 3, gruppo Manutenzione)**: corretto il breadcrumb "Servizi" (residuo dalla sezione sidebar rinominata "Manutenzione" in fase 1) su 19 viste di Officine/Guasti/Appuntamenti/Scadenze, e "Report" su `admin/documents/index`. Rimosso un gradiente con colori hardcoded nella scheda guasto (ora sulle variabili tema).
- **Restyle "Saru" (fase 4, gruppo Carburante/Pneumatici/Pedaggi/Tessere/Km)**: nessuna modifica necessaria, già coerente dalle fondamenta (audit effettuato).
- **Restyle "Saru" (fase 5, gruppo Attrezzature)**: rimosso il prefisso "Flotta" dal breadcrumb di 8 viste (Attrezzature/Tipi Attrezzature), incoerente con le altre 8 dello stesso gruppo (Guasti/Appuntamenti Attrezzature) che partono già da "Attrezzature". Rimosso lo stesso gradiente con colori hardcoded già corretto in fase 3, presente anche nella scheda guasto attrezzatura.
- **Restyle "Saru" (fase 6, gruppo Sistema)**: rimosso l'ultimo leftover della vecchia palette indigo in `app.css`, l'avatar gruppo (`.g-avatar`, card e scheda gruppo) — ora sulle stesse variabili tema (`var(--primary)`/`var(--purple)`) già usate per tutti gli altri avatar dell'app.
- **Restyle "Saru" (fase 7, ultima, gruppo Statistiche/Stato documenti/pubblico)**: aggiunto il prefisso "Report" mancante nel breadcrumb di `admin/statistics/index`, incoerente con `admin/documents/index` (stessa sezione sidebar). Verificato che la pagina pubblica di stato flotta (`/status/{token}`) eredita già correttamente la nuova palette. Con questa fase si conclude il rollout a fasi del restyle, vedi `docs/ADR.md` §19.
- **Restyle "Saru" (sidebar fedele al mockup)**: ricerca rapida veicoli (sigla/targa) in cima alla sidebar; "Carburante, Pedaggi, Tessere" e "Attrezzature e guasti" consolidati in sottomenu a tendina invece di link diretti separati; stato attivo a sfondo pieno invece di solo bordo sinistro.
- **Restyle "Saru" (dashboard fedele al mockup)**: saluto dipendente dall'ora del giorno + nome al posto del titolo generico; pulsante "Nuovo" con dropdown azioni rapide (veicolo/guasto/rifornimento/appuntamento); banner "N cose richiedono attenzione oggi" (scadenze scadute + veicoli fermi da 30+ giorni); riordino priorità delle card (guasti/officina in cima).
- **Restyle "Saru" (Veicoli, lista+scheda, capofila)**: lista veicoli riprogettata — rimossa la riga KPI ridondante con la dashboard, ricerca a tutta larghezza affiancata ai filtri, icona veicolo come chip arrotondata invece di cerchio pieno, nuova colonna/filtri "Disponibile"/"In officina". Stesso badge sulla scheda veicolo. Badge conteggio veicoli in sidebar; icone del menu "Nuovo" con sfondo colorato.
- **Restyle "Saru" (scheda veicolo, Panoramica completa e mobile compatto)**: tab Panoramica a 2 colonne con riepilogo di Scadenze/Pneumatici/Equipaggiamento (prima solo Anagrafica/Specifiche/Documenti/Affidabilità), oltre al dettaglio completo nelle rispettive tab dedicate. Header scheda veicolo più compatto su mobile.
- **Restyle "Saru" (allineamento larghezza card tab + ingranaggio sidebar)**: le tab con una sola card ora occupano tutta la larghezza invece di un terzo; la tab Scadenze (2 card) passa a 2 colonne piene. Pannello utente in sidebar: icona a ingranaggio con menu (Impostazioni account/Esci) invece del solo pulsante di logout diretto, come nel mockup.
- **Restyle "Saru" (dashboard a 3 colonne)**: card KPI con icona/valore/etichetta impilati verticalmente come nel mockup (prima affiancati orizzontalmente); layout a 3 colonne fisse al posto delle righe impilate a coppie, 3 card per colonna raggruppate per urgenza (richiede attenzione ora/in arrivo a breve/stato generale) invece che per entità, per restare bilanciate in altezza. Nessun dato o funzionalità rimossi, solo riorganizzati.
- **Restyle "Saru" (pannello utente sidebar con iniziale e ruolo)**: l'avatar in fondo alla sidebar mostra l'iniziale del nome invece dell'icona generica; aggiunto il ruolo (Capo/Sottocapo/Membro) sotto il nome, come nel mockup.
- **Restyle "Saru" (palette sidebar fedele al mockup)**: colori sidebar allineati ai toni caldi del mockup invece del grigio-blu precedente (link, sezioni, stato attivo, badge guasti/scadenze, ricerca); rimossa la versione app dal brand sidebar (non presente nel mockup); contatore scadenze attive sulla tab "Scadenze" della scheda veicolo; breadcrumb mancante su `admin/equipments/index` ("Attrezzature / Attrezzatura", coerente con le altre viste del gruppo).
- **Restyle "Saru" (topbar mobile compatta)**: sotto i 768px lo switch tema perde l'etichetta testuale "Auto" a favore di un'icona (stessa funzione, meno spazio); il pulsante "+ Nuovo" della dashboard non viene più mostrato perché duplica il FAB già presente al centro della bottom nav.
- **Restyle "Saru" (lista Veicoli a card su mobile)**: sotto i 768px la tabella desktop (scroll orizzontale, colonne tagliate) è sostituita da una lista a card — icona, sigla+marca/modello, km, scadenza più urgente, badge disponibile/in officina. Stessi dati della tabella, nessuna funzionalità rimossa. Nascosto anche "Nuovo veicolo" <768px, duplica il FAB della bottom nav.
- **Restyle "Saru" (liste Guasti/Scadenze/Appuntamenti a card su mobile)**: sotto i 768px le tre liste più usate sul campo passano da tabella con scroll orizzontale a vista a card, stesso pattern già usato per Veicoli. Stessi dati, nessuna funzionalità rimossa — tabelle desktop invariate. Nascosti "Nuovo guasto"/"Nuovo appuntamento" <768px (duplicano il FAB della bottom nav); "Nuova scadenza" resta visibile perché non è tra le azioni rapide del FAB. Riempito lo spazio vuoto a destra nelle card: parte/categoria per i guasti; countdown per le scadenze, con giorni E km mostrati insieme quando entrambi presenti (Tagliando/Cinghia); riquadro data+ora per gli appuntamenti, con il luogo sotto. Aggiunta un'etichetta sopra ogni valore della colonna destra ("Parte", "Manca"): da sola una data o un numero non dicevano a cosa si riferissero.
- **Restyle "Saru" (liste Pneumatici/Attrezzature a card su mobile)**: sotto i 768px passano da tabella con scroll orizzontale a vista a card, stesso pattern già usato per Veicoli/Guasti/Scadenze/Appuntamenti. Stessi dati, nessuna funzionalità rimossa — raggruppamento e selezione multipla restano funzioni desktop. Aggiunta un'etichetta sopra il valore della colonna destra ("Prossimo cambio", "Scadenza"): da sola una data non diceva a cosa si riferisse.
- **Restyle "Saru" (liste Carburante/Pedaggi/Tessere/Km/Tipi veicolo a card su mobile)**: sotto i 768px passano da tabella con scroll orizzontale a vista a card, stesso pattern già usato per le altre liste dell'app. Stessi dati, nessuna funzionalità rimossa — selezione multipla (Km) e viste dedicate (calendario/pivot) restano funzioni desktop. Aggiunto il tipo di carburante (badge) nella card Carburante.
- **Restyle "Saru" (liste Officine/Tipi Attrezzature a card su mobile)**: sotto i 768px passano da tabella con scroll orizzontale a vista a card, stesso pattern già usato per le altre liste dell'app. Stessi dati, nessuna funzionalità rimossa.
- **Restyle "Saru" (liste mobile, rimosso il doppio bordo + FAB allineato al mockup)**: sotto i 768px `.table-card` (lo sfondo/bordo che avvolge toolbar+tabella) diventa trasparente quando contiene una lista a card, eliminando l'effetto "card dentro la card" — le card galleggiano direttamente sullo sfondo come nel mockup. FAB bottom nav allineato esattamente al mockup: 46×46px, icona scura su sfondo arancione invece di bianca, ombra con bagliore arancione invece di ombra piatta.
- **Restyle "Saru" (logo in topbar mobile, FAB ridimensionato, sfondo barre di navigazione)**: logo Saru (link alla dashboard) a sinistra della topbar compatta su tutte le pagine mobile, come nel mockup — niente hamburger duplicato: il tab "Menu" della bottom nav copre già la stessa funzione. FAB rimpicciolito (46→40px, margin-top -26→-14px): era sproporzionato rispetto all'altezza reale della bottom nav, più sottile di quella del mockup. Topbar e bottom-nav passano allo sfondo scuro della sidebar (`var(--sidebar-bg)`) invece di quello del contenuto, per restare distinguibili come nel mockup.
- **Restyle "Saru" (form Guasto allineato al mockup)**: eliminata la checkbox "Guasto relativo a uno o più pneumatici", ridondante con la select "Parte del veicolo coinvolta" (ha già l'opzione Pneumatici) — il selettore delle gomme collegate si attiva quando Parte = Pneumatici; resta visibile anche se un guasto pre-esistente ha pneumatici collegati con una parte diversa, per non nascondere dati già salvati. Data e Stato affiancati (anche su mobile, dove `.row2` normale collassava a una colonna); campi riordinati (Veicolo → Descrizione → Parte → Data+Stato → Note). Pulsante "Salva guasto" (prima "Salva") fisso in fondo a tutta larghezza e centrato solo su mobile, ancorato in fondo allo schermo senza il secondo "Annulla" duplicato (resta solo quello nel page-header). Niente card attorno ai campi su mobile (né l'esterna `.form-card` né l'interna `.form-section` con lo step numerato "1 Dettagli guasto"), assenti nel mockup — restano solo su desktop. Testo scuro (invece di bianco) su tutti i pulsanti `.btn.primary` dell'app, stessa incoerenza di sidebar/badge/FAB già corretta altrove. Nuovo meccanismo riusabile di topbar per i form: sotto i 768px, "Annulla | Titolo" centrato al posto di hamburger+logo+breadcrumb e switch tema/campanella, come nel mockup — riutilizzabile per liste/dettagli in futuro. Bottom nav nascosta durante inserimento/modifica per lasciare più spazio al form. Più spazio tra la topbar form e il primo campo, come nel mockup.
- **Restyle "Saru" (breadcrumb compatto su mobile)**: sotto i 768px il breadcrumb mostra solo il nome della pagina corrente (es. "Guasti"), non più l'intera catena (es. "Manutenzione / Guasti") — ridondante col tab attivo nella bottom-nav, come nel mockup.
- **Restyle "Saru" (lista Guasti, toolbar riorganizzata su mobile)**: sotto i 768px il titolo "Elenco guasti" è nascosto (ridondante col titolo "Guasti" già nella topbar compatta); "Allinea parti"/CSV/"Importa CSV" passano da riga verticale a riga orizzontale scorrevole, come nel mockup; ricerca+azioni ora sopra ai chip di stato (Tutti/Aperti/In lavorazione/Risolti), scambiati di posizione. Più spazio tra la topbar e il contenuto sotto.
- **Restyle "Saru" (scheda Guasto allineata al mockup)**: topbar compatta su mobile — freccia indietro + "Dettaglio guasto" al posto di logo/descrizione/tema/campanella, con icone Modifica e (se il guasto non è chiuso) Prenota appuntamento; nuovo meccanismo riusabile `detail-topbar-*`, stesso principio di quello già usato per i form. "Modifica"/"Elimina" spostati in una barra fissa in fondo allo schermo su mobile (pulsante "Modifica" neutro come nel mockup, non più arancione), bottom-nav nascosta durante la visualizzazione come già nei form. Nuova card "Storico" (desktop e mobile): timeline degli eventi del guasto (segnalato/preso in carico/risolto/riaperto/aggiornato) basata sul log attività già presente sul modello Issue (Spatie Activitylog) — un guasto inserito già "In lavorazione"/"Risolto" mostra anche quell'evento, non solo "Segnalato"; la data di "Segnalato" è la data del guasto (coerente con la card Dettagli), non il timestamp interno di creazione del record; "Preso in carico"/"Risolto" generati dal completamento di un appuntamento collegato usano la data di rientro/appuntamento invece del timestamp di quando l'operatore ha salvato il completamento in app.
- **Restyle "Saru" (scheda Veicolo allineata al mockup)**: topbar compatta su mobile — freccia indietro + "Sigla · Modello" al posto di logo/sigla/tema/campanella, con icona Modifica e menu kebab (⋮) per PDF/QR, stesso meccanismo `detail-topbar-*` già usato per la scheda Guasto. Riga pulsanti Torna/PDF/QR/Modifica nascosta su mobile (tutto coperto dalla topbar), invariata su desktop. Scrollbar nativa del browser nascosta sotto le tab Panoramica/Scadenze/Manutenzioni/ecc. (scroll touch resta funzionante). Bottom-nav resta visibile su questa pagina (a differenza del Guasto, non ha una barra fissa sostitutiva). Conteggio sui tab ("Scadenze · 1", "Manutenzioni · 2") colorato per gravità (rosso scaduta/aperto, giallo in scadenza/in lavorazione) invece di un arancione piatto, coerente coi badge di stato; il conteggio guasti aperti si è spostato dalla card header al tab "Manutenzioni".
- **Restyle "Saru" (lista Veicoli allineata al mockup)**: legenda Tagliando/Cinghia/Revisione/Ossigeno nascosta su mobile (ha senso solo per la tabella desktop, la lista a card mostra già il tipo per esteso), così come il titolo "Veicoli" nel page-header (ridondante con quello già nella topbar compatta, stesso trattamento già dato a Guasti). CSV/PDF spostati in un menu kebab (⋮) su mobile, per lasciare spazio a ricerca e filtri — invariati su desktop. Messaggio "Nessun veicolo trovato" contestuale ai filtri Guasti/Con scadenze/Da integrare (nessun risultato lì è una buona notizia, non un errore). Rimossa la nota "Le scadenze per km... mostrano giorni alla scadenza" a fondo pagina.
- **Restyle "Saru" (dashboard, indicatori compatti con espansione su mobile)**: sotto i 768px solo i 4 indicatori più operativi (Guasti aperti/Scadenze imminenti/Scadenze scadute/In officina) restano sempre visibili, come nel mockup; gli altri 3 (Veicoli totali/Attrez. in scadenza/Premio assicurativo) si aprono con "Vedi tutti gli indicatori". Su desktop tutti e 7 restano sempre visibili, invariato.
- **Restyle "Saru" (menu mobile come bottom sheet)**: sotto i 768px il menu (tab "Menu" della bottom-nav) sale dal basso come bottom sheet invece di entrare da sinistra come il drawer desktop/tablet — coerente col tab di attivazione già in bottom-nav. Angoli arrotondati in alto, maniglia visiva, scroll interno se il contenuto supera l'85% dell'altezza schermo. Nessuna modifica al drawer laterale su tablet (768-991px).

### Fixed

- Il valore della card KPI "Premio assicurativo annuo" andava a capo tra "€" e la cifra nella card stretta della dashboard.
- Le 3 colonne dashboard finivano ad altezze diverse; ora si allungano in pari con l'ultima card di ciascuna che assorbe lo spazio avanzato. Il dettaglio espandibile di "Lavaggi del mese" scrolla internamente invece di allungare la colonna. Card "Prossimi appuntamenti" con riquadro data a sinistra come nel mockup; scadenze imminenti/scadute ora nella stessa colonna.
- Le chiamate `fetch()` da sessione browser verso `/api/*` non si autenticavano mai via cookie (Sanctum configurato solo per token Bearer) — rendeva silenziosamente non funzionante da browser anche l'autocomplete descrizioni guasto esistente, non solo la nuova ricerca veicoli. Risolto abilitando l'autenticazione via sessione per le richieste same-origin (comportamento standard Sanctum).
- Modificare e risalvare un appuntamento "Cambio Gomme" già completato (senza cambiare la selezione gomme) rimontava da capo la gomma già montata, duplicando la voce nello storico cambi e resettando la data di montaggio a oggi — la card dashboard "Cambio gomme stagionale" ne risentiva indirettamente. Ora chi è già montato sul veicolo viene lasciato invariato.

## [v1.22.0] - 2026-10-29

### Added

- Statistiche: nuova tab "Pneumatici" con spesa cambio gomme per anno/veicolo, numero cambi per veicolo e km medi tra due cambi consecutivi.
- Statistiche: nuova tab "Attrezzature" con guasti per attrezzatura/tipo e spesa manutenzione per anno/attrezzatura (stesso impianto delle tab esistenti per i veicoli).
- Statistiche: nuova tab "Scadenze" con conteggio per stato attuale, scadute per tipo, e costo medio rinnovo assicurazione.
- Statistiche: nuova card "Veicoli fermi" (tab Affidabilità e utilizzo) con i veicoli senza chilometraggio o rifornimento registrato da almeno 30 giorni.
- Statistiche: nuova card "Costo totale per km percorso" (tab Costi) che somma manutenzione e carburante, affiancata a quella già esistente (ora "Costo manutenzioni per km percorso").
- Statistiche: nuova card "per tipo di veicolo" nelle tab Guasti, Costi e Carburante.
- Statistiche: nuova card "Età flotta" (tab Affidabilità e utilizzo) con età media e per veicolo, dal più vecchio.

## [v1.21.1] - 2026-10-29

### Changed

- Calendario manutenzioni: FullCalendar ora caricato da un bundle Vite dedicato invece che da CDN (pinnato a una versione vecchia e non tracciata da nessun aggiornamento automatico). Nessun cambio di comportamento visibile.

### Fixed

- **Sicurezza**: aggiornato `symfony/mime` (dipendenza indiretta di Laravel) per un'email header injection tramite caratteri non-token nei nomi parametro MIME (CVE-2026-45070, 2026-10-28).

## [v1.21.0] - 2026-10-27

### Added

- Rifornimenti: la select "Tessera usata" mostra ora la sigla del veicolo collegato accanto al numero tessera, e selezionando un veicolo le sue tessere salgono in cima alla lista.
- Rifornimenti: nuovo badge "Alimentazione" (benzina/diesel/elettrico/ibrido, letto dal veicolo) nell'elenco e nel dettaglio.
- Statistiche: nuova tab "Carburante" con litri/spesa per anno, per veicolo, per tipo di alimentazione, e consumo medio (km/L) per veicolo.

### Fixed

- **Mobile**: la sidebar non scorreva (`height: 100vh` senza `overflow-y`) — dopo l'aggiunta di nuove sezioni (Pedaggi, Tessere) il contenuto superava l'altezza visibile, rendendo irraggiungibili tutte le voci dopo "Appuntamenti" (Scadenze, Attrezzature, Sistema, logout). Toccare un campo input/select causava inoltre lo zoom automatico di Safari su iOS (font-size sotto i 16px) — ora 16px sotto i 992px.
- **Sicurezza**: aggiornato `phpunit/phpunit` (dipendenza di sviluppo) per una vulnerabilità di esecuzione codice via directory temporanea condivisa nella gestione della code coverage PHPT (advisory PKSA-qhjm-rpqc-qkn6, 2026-10-27).

## [v1.20.2] - 2026-10-26

### Fixed

- **Sicurezza (alto, SH1)**: `canManageData()`/`isManager()`/`isCapo()` controllavano il ruolo dell'utente in QUALSIASI gruppo a cui appartiene, non nel gruppo attivo — un capo del gruppo A che si univa anche al gruppo B come membro base restava "manager" (poteva modificare/creare/eliminare dati) anche mentre operava nel contesto del gruppo B. `activeGroup()` ora ha un ordinamento esplicito (prima non deterministico per utenti multi-gruppo).
- **Sicurezza (alto, SH2)**: il login API (`/api/login`) verificava solo email+password, bypassando sia il 2FA che la verifica email già imposti dal login web. Ora richiede il codice 2FA quando attivo e rifiuta email non verificate. I token Sanctum, prima senza scadenza, ora scadono (default 30 giorni, configurabile via `SANCTUM_TOKEN_EXPIRATION`).
- **Sicurezza (alto, SH3)**: il feed JSON del calendario manutenzioni (`MaintenanceCalendarController::events()`) non filtrava per gruppo — ogni utente vedeva gli appuntamenti di manutenzione di tutte le associazioni, non solo della propria.
- **Sicurezza (alto, SH4)**: la pagina di dettaglio di un fornitore mostrava anche gli interventi su veicoli di ALTRE associazioni — i fornitori sono condivisi tra gruppi, ma i loro interventi no.
- **Sicurezza (alto, SH5)**: `/api/issues/suggestions` (autocomplete descrizioni guasti) non filtrava per gruppo. Inoltre le descrizioni finivano in `innerHTML` con solo l'apice escapato — XSS salvato. Ora l'endpoint è filtrato per gruppo e l'autocomplete costruisce il DOM senza interpretare mai il testo come HTML.
- **Sicurezza (alto, SH6)**: `completed_issue_ids` negli appuntamenti attrezzature non era validato — permetteva di chiudere un guasto di un'attrezzatura di un ALTRO gruppo (IDOR) passando un id arbitrario nel form. Ora deve essere un sottoinsieme dei guasti già collegati e validati sull'appuntamento.
- **Sicurezza (alto, SH7)**: il token di collegamento Telegram era verificato con `LIKE` sul testo del messaggio (input dell'attaccante) non escapato — `%`/`_` permettevano di far corrispondere il token pendente di un ALTRO utente con pochi tentativi. Ora confronto esatto in PHP.
- **Bug (B2)**: rinnovare un'assicurazione (o una cinghia di distribuzione) dalla pagina di modifica, invece che dal pulsante "Rinnova adesso", segnava la vecchia scadenza come rinnovata ma non creava mai la successiva — veicolo silenziosamente senza assicurazione attiva.
- **Bug (B3)**: l'export "conformità flotta" (per rendicontazione a enti pubblici) segnava "In regola" un veicolo a cui mancava del tutto una scadenza obbligatoria (nessun record), invece di segnalarla come mancante — solo le scadenze scadute venivano contate.
- **Bug (B4)**: `FleetDeviceController::store()`/`reassign()` eseguivano due scritture correlate (dispositivo + storico assegnazioni) senza transazione, rischiando un disallineamento in caso di errore a metà. Ora avvolte in `DB::transaction()`.
- **Bug (B5)**: il service worker metteva in cache anche risposte di errore (404/500 transitori durante un deploy), restando poi rotto fino al deploy successivo; non ripuliva mai le cache delle versioni precedenti. Ora cache solo per risposte `ok`, e le cache obsolete vengono eliminate all'attivazione.
- **Bug (B6)**: il check-out one-tap di un'attrezzatura dal veicolo non avvisava che, una volta non assegnata, resta visibile e assegnabile da QUALSIASI altra associazione (comportamento deliberato, pool condiviso) — il testo di conferma ora lo specifica.
- **Bug (B7)**: il calcolo del consumo (km/l) ordinava i rifornimenti solo per data, senza chiave secondaria — con due rifornimenti nello stesso giorno l'ordine tra loro non era deterministico, calcolando a volte un consumo errato. Aggiunto `id` come tiebreaker.
- **Bug (B8)**: nessun modo per sganciare un FleetDevice dal veicolo senza assegnarlo a uno nuovo; un veicolo eliminato lasciava FleetDevice/FuelCard con un riferimento morto (Vehicle usa SoftDeletes, quindi `nullOnDelete` non scattava mai). Aggiunta un'azione dedicata e un hook che sgancia entrambi i modelli quando il veicolo viene eliminato.
- **Sicurezza**: aggiornato `livewire/livewire` (v4.4.7 → v4.4.8) per un bypass di autorizzazione in `#[Authorize]` (advisory PKSA-xhv3-nr94-h8db, 2026-10-23).
- **Bug (B9)**: un PATCH su una tessera carburante che omettesse del tutto `vehicle_id` (invece di inviarlo vuoto, come fa sempre il form) lasciava invariato il veicolo esistente anche passando a jolly/non assegnata. Ora azzerato esplicitamente prima della validazione quando assente.
- **Bug (B10)**: il layout admin non mostrava affatto il messaggio di successo (`session('status')`) sulla stragrande maggioranza delle pagine — restava invisibile ovunque tranne nelle ~6 viste che lo stampavano da sole (ora centralizzato, rimossi i duplicati).

### Changed

- **Qualità codice (Q1a)**: `Deadline.php` (416 righe) spezzato sotto le 400 — estratte le etichette giorni/km in `DeadlineLabelFormatter`. Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q1b)**: `deadlines/edit.blade.php` (406 righe) era quasi identico a `create.blade.php` — estratto un partial condiviso `_form.blade.php`. Refactoring puro.
- **Qualità codice (Q1c)**: `VehicleController.php` (405 righe) spezzato sotto le 400 — estratto `scanRegistrationCard()` in un nuovo `VehicleScanController`. Refactoring puro. Chiude l'intera voce Q1.
- **Qualità codice (Q2a)**: `MaintenanceRecordBusinessLogicTest.php` (1462 righe) spezzato in 6 file per feature (IssueLifecycle, IssueForm, TagliandoRenewal, Scheduling, TimingBeltRenewal, DeadlineLinking). Refactoring puro, tutti i 37 test originali preservati.
- **Qualità codice (Q2b)**: `DeadlineCrudTest.php` (1118 righe) spezzato in 6 file per feature (CrudBasic, InsuranceCrud, Lifecycle, RenewalViaUpdate, Filtering, MileageRecording). Refactoring puro, tutti i 39 test originali preservati.
- **Qualità codice (Q2c)**: `DashboardTest.php` (658 righe) spezzato in 4 file per feature (AccessAndDeadlines, WorkshopAndRenewal, TireSeasonCard, Cards). Refactoring puro, tutti i 24 test originali preservati.
- **Qualità codice (Q2d)**: `MaintenanceRecordTireIntegrationTest.php` (628 righe) spezzato in 3 file per feature (TireLinking, TireCompletion, TireUpdate). Refactoring puro, tutti i 18 test originali preservati.
- **Qualità codice (Q2e)**: `VehicleCrudTest.php` (611 righe) spezzato in 2 file per feature (CrudBasic, TimingBeltAndToolbar). Refactoring puro, tutti i 21 test originali preservati. Chiude l'intera voce Q2.
- **Qualità codice (Q3)**: creata `GroupPolicy` per centralizzare l'autorizzazione di `GroupController`, prima ~15 controlli manuali (`abort(403)`, "solo il capo" ripetuto 7 volte). Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q4)**: unificato il dispatch per tipo di scadenza (ministeriale/ossigeno duplicato in 3 punti, calcolo+copia coperture Assicurazione duplicato in 2) in `DeadlineRenewalCalculator`/`DeadlineOccurrenceCreator`. Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q5)**: creato `HasVehicleGroupScoping` (applicato a Issue, Deadline, MaintenanceRecord, MileageLog, FuelLog, Tire, Equipment) per eliminare ~60 copie identiche di `whereHas('vehicle', ...)` in 26 file. Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q6, parte 1/2)**: 6 delle ~15 coppie Store/Update Request quasi identiche ora usano l'ereditarietà (`UpdateProviderRequest`, `UpdateVehicleTypeRequest`, `UpdateEquipmentTypeRequest`, `UpdateEquipmentRequest`, `UpdateVehicleRequest`, `UpdateFuelLogRequest`). Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q6, parte 2/3)**: altre 6 coppie Store/Update Request ora usano l'ereditarietà (`UpdateIssueRequest`, `UpdateDeadlineRequest`, `UpdateEquipmentIssueRequest`, `UpdateMileageLogRequest`, `UpdateFleetDeviceRequest`, `UpdateTireRequest`). Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q6, parte 3/3)**: ultime 2 coppie Store/Update Request ora usano l'ereditarietà (`UpdateEquipmentMaintenanceRecordRequest`, `UpdateFuelCardRequest`). `MaintenanceRecord` resta deliberatamente duplicata: `withValidator()` ha logica stateful dipendente dalla route, troppo rischiosa da forzare in un'unica gerarchia. Chiude l'intera voce Q6 (14/15 coppie unificate). Refactoring puro, nessun cambio di comportamento.
- **Qualità codice (Q7)**: estratto `x-admin.status-badge` (mapping colore stato duplicato in 14 viste); tutte le 19 viste con markup azioni riga duplicato ora usano `x-admin.row-actions` (esisteva già ma non era mai usato, riscritto per combaciare col markup reale). Refactoring puro, nessun cambio di comportamento o di markup renderizzato.
- **Qualità codice (Q8)**: sistemato il drift di FleetDevice/FuelCard rispetto agli altri modelli: rimossa la doppia `authorize('delete')` in `destroy()` (già coperta da `authorizeResource`); aggiunto `scopeForCurrentUser()`/`scopeForGroup()` (`HasDirectGroupScoping`) al posto di `where('group_id', ...)` ripetuto 6 volte; tipo/stato ora derivano da una label map unica per modello invece di essere ripetuti in form create/edit; le etichette passano da `__()` (prima stringhe hardcoded, in violazione delle linee guida i18n). Refactoring puro, nessun cambio di comportamento o di testo mostrato.
- **Qualità codice (Q9)**: rimossi i componenti Blade `create-button`, `index-table`, `application-logo` — zero riferimenti in tutto `resources/views` (verificato con grep). `row-actions` non era morto: dopo Q7 è usato in 19 viste, quindi resta. Nessun cambio di comportamento.
- **Qualità codice (Q10)**: corretti due commenti obsoleti (`Vehicle::scopeForCurrentUser()`, `HasGroupScopedAccess::belongsToUserGroup()`) che dicevano ancora "senza gruppo attivo, nessuna restrizione" — fuorvianti dal fix sicurezza del 2026-10-09, che nega l'accesso in quel caso. Solo commenti, nessun cambio di comportamento.
- **Qualità codice (Q11)**: estratto `MaintenanceRecord::findSchedulingConflict()` (query di conflitto appuntamenti sovrapposti duplicata in Store/UpdateMaintenanceRecordRequest); estratto `MileageLogCsvImporter::applyMeseField()` (nesting del parsing "mese" da 4 a 2-3 livelli). Chiude l'intera voce Qualità del codice dell'audit 2026-10-22 (Q1-Q11). Refactoring puro, nessun cambio di comportamento.

## [v1.20.1] - 2026-10-22

### Fixed

- **Sicurezza (critico)**: la "promozione" della foto del libretto scansionato accettava un percorso dal client validato solo con un controllo di prefisso, aggirabile con `..` (Flysystem normalizza il path restando comunque dentro la root del disco): permetteva di far scaricare a un veicolo un file arbitrario del disco (es. un backup del database multi-tenant) tramite l'URL firmato della carta di circolazione. Il percorso ora è validato con un'espressione regolare rigida sul formato esatto generato dal sistema.
- **Sicurezza (critico)**: creare/elencare i backup del database (dump dell'intero database multi-tenant, non del solo gruppo di chi lo richiede) era permesso a qualunque capo/sottocapo — bastava essere amministratore di UNA associazione per vedere ed eseguire i backup di tutte le altre. Ora riservato al superadmin.
- Scadenze: `Carbon::createFromFormat('Y-m', ...)` senza il giorno esplicito lasciava il giorno al valore corrente, che negli ultimi giorni di un mese più corto del mese di destinazione faceva traboccare la data al mese successivo (es. "giugno" salvato come luglio se eseguito il 31 di un altro mese) — riguardava sia il rinnovo scadenze sia la data di scadenza mese/anno in creazione/modifica.

## [v1.20.0] - 2026-10-21

### Added

- Tessere carburante: nuovo stato "Vecchia (sostituita)", a differenza di jolly/non assegnata mantiene il legame con il veicolo a cui era assegnata invece di perderlo.

### Fixed

- Assicurazioni: il rinnovo senza appuntamento ("Rinnova adesso") ora chiede il giorno esatto, non solo mese/anno — prima veniva sempre arrotondato a fine mese, incoerente con la data di scadenza (che per le assicurazioni richiede già il giorno esatto in creazione/modifica).
- Scadenze: show e modifica segnalano chiaramente quando si sta guardando/modificando una scadenza già rinnovata (vecchia) o una scadenza di rinnovo (nuova), con link diretto all'altra.

## [v1.19.0] - 2026-10-20

### Added

- Dispositivi pedaggio (Telepass/UnipolMove): nuova entità con storico completo delle riassegnazioni tra veicoli (stesso pattern dei cambi gomme), codice dispositivo libero, CSV export.
- Tessere carburante: anagrafica con tre stati (assegnata/jolly/non assegnata), collegamento opzionale ai rifornimenti per riconciliare l'estratto conto, CSV export.

## [v1.18.1] - 2026-10-20

### Added

- Favicon con logo personale (scimmia arancione con occhiali </>) al posto dell'icona generica, su tutti i layout.

### Fixed

- Notifiche: nessuna notifica Telegram veniva inviata ogni volta che c'era anche una sola email da mandare nello stesso giro di `app:generate-notifications` — una proprietà riservata (`$message`) su `EventNotificationMail` causava un crash che interrompeva il comando prima del ciclo Telegram.

### Changed

- Rinominato il prodotto da "CV Backoffice" a "Gestione Flotta" (nome visibile: titolo pagina, PWA, email, PDF, privacy policy) in vista di un futuro SaaS multi-settore, non più legato esplicitamente alla pubblica assistenza. Nessun cambio al repository, al dominio o ai pacchetti.

## [v1.18.0] - 2026-10-20

### Added

- PWA: app installabile ("aggiungi a home") via manifest.json + service worker minimale (nessuna cache di pagine/dati, solo asset statici).
- Carburante: nuova entità per tracciare i rifornimenti (litri, costo, km), con consumo (km/L) calcolato rispetto al rifornimento precedente dello stesso veicolo.
- Export conformità flotta: PDF/CSV con stato operativo (disponibile/in officina) e stato scadenze per veicolo, per rendicontazione a enti pubblici (Regione/Protezione Civile), dalla pagina "Stato documenti".
- Attrezzatura: assegnazione a un veicolo scansionando il QR già stampato sull'etichetta (invece di scorrere una tendina), più rimozione (check-out) in un tap dalla scheda veicolo.

### Fixed

- Import CSV: un errore di validazione finiva in un messaggio generico invece dei messaggi per campo; gli errori imprevisti ora vengono anche loggati.
- Scadenze: calcolo giorni residui deduplicato tra due accessor.
- Accessibilità: contrasto colori badge in tema chiaro portato sopra la soglia WCAG AA; `aria-label` sui pulsanti icona-only (visualizza/modifica/elimina/aggiungi); focus visibile su ricerca e select ruolo; righe di gruppo pieghevoli operabili da tastiera; `<h1>` nascosto su tutte le pagine (via breadcrumb); `aria-describedby` sui messaggi di errore dei componenti form condivisi.
- Responsive: pulsanti icona (`.mini-btn`/`.detail-btn`) ingranditi a 34×34px, target touch più comodo su telefono; campi misura pneumatico raggruppati su schermi stretti invece di andare a capo uno per uno.
- Notifiche: il testo mostrato all'utente non termina più con un marker tecnico illeggibile (es. "#deadline-42").
- Completamento intervento: un appuntamento con più guasti/scadenze collegati chiedeva un unico sì/no per tutti, impossibile risolverne uno sì e uno no. Ora una domanda per ciascuno.

### Changed

- Notifiche: deduplicazione via colonna indicizzata invece di una ricerca `LIKE` sul testo del messaggio.
- Dashboard: eliminata una query veicoli duplicata; aggiunto indice su `is_renewed` nelle scadenze.

- `composer.json`: motivate le advisory di sicurezza ignorate.
- Scadenze: calcolo di rinnovo (tagliando/cinghia/ministeriale/ossigeno) unificato in un solo punto, prima duplicato tra due servizi.
- Gomme: logica di collegamento/disposizione/montaggio estratta in un servizio dedicato; il montaggio (prima duplicato) è ora un solo punto.
- Scadenze: sincronizzazione dello stato estratta in un servizio dedicato (nessun cambio di comportamento).
- Attrezzature: azioni di revisione/collaudo estratte in un controller dedicato (nessun cambio di comportamento).
- Veicoli: eliminata la duplicazione tra form di creazione e modifica (script e sezione misure pneumatici condivisi).
- Dashboard: vista divisa in componenti per card (nessun cambio di comportamento).
- Scadenze: pre-filtro SQL sulle scadenze potenzialmente scadute, prima del filtro esatto in PHP (riduce le righe caricate da dashboard e report; nessun cambio di comportamento).
- Scadenze: rinnovo via form unificato sullo stesso calcolatore degli altri due percorsi di rinnovo (prima duplicato, con una divergenza reale: il tagliando rinnovato da form non ereditava km/intervallo).
- Export CSV: streaming e neutralizzazione iniezione formule estratti in un trait condiviso tra i due controller che esportano CSV (nessun cambio di comportamento).

## [v1.17.3] - 2026-10-19

### Fixed

- Scheda veicolo: le misure pneumatici consigliate sono ora elencate una per riga, invece che tutte su una riga sola separate da virgola.
- Form veicolo: il placeholder "Seleziona codice..." nelle select delle combinazioni ammesse resta visibile ma non è più selezionabile dal menu a tendina.
- Scheda veicolo: la scadenza assicurazione compariva sempre nella card "Scadenze", anche lontana nel tempo, in contraddizione con "Nessuna scadenza attiva" mostrato sopra. Ora segue lo stesso filtro delle altre scadenze (vicina/scaduta).
- Dashboard: un appuntamento di oggi con un orario impostato (es. 15:00) segnava il veicolo "in officina" già dalla mezzanotte, invece che da quell'ora. Senza orario il comportamento resta invariato (in officina da mezzanotte).

## [v1.17.2] - 2026-10-17

### Fixed

- Scheda veicolo: "misure consigliate" e "combinazioni ammesse" usavano per ogni riga due campi fratelli con nome `qualcosa[][sottocampo]` separati — non venivano accoppiati dal parser PHP di una submission reale, causando combinazioni mai salvate e codici misura (es. "A1") persi a favore del fallback numerico. Ora ogni riga usa un indice esplicito condiviso tra i suoi sottocampi.

### Changed

- Scheda veicolo: nelle "combinazioni ammesse", i campi di testo libero per codice anteriore/posteriore sono ora due select popolate con le sigle delle misure inserite sopra, aggiornate in tempo reale.

## [v1.17.1] - 2026-10-17

### Fixed

- Scheda veicolo: salvare un veicolo la cui misura gomme esistente non aveva un codice valorizzato cancellava silenziosamente quella misura, anche con un salvataggio che non toccava affatto la sezione misure. Ora riceve un codice di fallback invece di sparire.
- Scheda veicolo: aggiungere una combinazione ammessa gomme quando ne esisteva già una la sovrascriveva silenziosamente (indice del campo in collisione tra riga esistente e riga aggiunta via "Aggiungi una combinazione").

## [v1.17.0] - 2026-10-17

### Added

- Modifica multipla gomme (/admin/tires): la select "misura suggerita dal veicolo" ora compare anche lì quando le gomme selezionate appartengono tutte allo stesso veicolo (prima esisteva solo in creazione/modifica singola).
- "Prossimo cambio" gomme: per le gomme montate senza una data impostata a mano, la cui stagione è già quella attesa dal gruppo, viene ora stimato automaticamente dalle date di cambio stagionale (marcato come "stimato"); una gomma già fuori stagione non riceve una stima.
- Scheda veicolo: ogni misura pneumatici consigliata ha ora un codice (es. "A1", come sulla carta di circolazione) al posto della posizione fissa anteriore/posteriore/entrambi; nuova sezione "Combinazioni ammesse" per dire quali codici possono stare insieme davanti e dietro. L'avviso di misura non compatibile, quando si registra una gomma, ora segue queste combinazioni invece di una posizione decisa a priori.

### Changed

- Dashboard, card "Cambio gomme stagionale": un veicolo non ancora passato alla nuova stagione viene segnalato "da cambiare" già 30 giorni prima del cambio (prima restava "a posto" fino al giorno esatto); dopo la scadenza reale il badge diventa "scaduto".

### Fixed

- Log attività (`/admin/activity-log`): mostrava a chiunque lo aprisse le attività di TUTTI i gruppi, non solo del proprio (nessun filtro per gruppo sulla query). Ora filtrato per gruppo attivo.

## [v1.16.1] - 2026-10-15

### Changed

- Dashboard: "Veicoli in officina" affiancata a "Prossimi appuntamenti", "Cambio gomme stagionale" affiancata a "Lavaggi del mese" (prima occupavano da sole l'intera larghezza).

### Fixed

- Dashboard: le date di cambio gomme stagionale aggiornate dal capo non comparivano finché non scadeva naturalmente la cache dashboard (5 minuti) — Group non era tra i modelli osservati per l'invalidazione.
- Dashboard: un appuntamento di oggi non ancora rientrato compariva sia in "Veicoli in officina" sia in "Prossimi appuntamenti" (le due query si sovrapponevano su oggi). Ora compare solo nella prima.
- Statistiche "Km percorsi per veicolo" con filtro "Tutto": mostrava la distanza percorsa da quando il veicolo è tracciato nell'app (differenza tra prima e ultima lettura registrata), inferiore al chilometraggio reale per un mezzo che aveva già km sul contachilometri prima di adottare l'app. Ora mostra il km assoluto (ultima lettura), coerente con scheda veicolo e PDF.

## [v1.16.0] - 2026-10-15

### Added

- Form "Nuovo guasto": selezionando un veicolo, un pannello mostra i suoi guasti già aperti o in lavorazione, per ridurre il rischio di segnalazioni duplicate scritte con parole diverse (il controllo duplicati esistente intercetta solo un doppio submit identico entro 5 minuti).

- Pagina gruppo riorganizzata in tab "Panoramica"/"Impostazioni"; nuovo permesso per-gruppo che il capo può attivare per estendere la gestione di codice invito, inviti via email e creazione account ai sottocapi (di default riservata solo al capo).
- Dashboard: nuova card "Veicoli in officina" che elenca quali veicoli sono attualmente in officina, presso quale fornitore e da quanti giorni (prima il KPI mostrava solo un numero).

### Changed

- Date di cambio gomme stagionale: mostrate come giorno/mese invece del crudo "MM-DD", e visibili in sola lettura a capo/sottocapo soltanto (prima comparivano, senza formattazione, anche a un membro semplice).
- Card dashboard "Cambio gomme stagionale": oltre alla stagione corrente ora mostra esplicitamente la data del prossimo cambio, per evitare l'ambiguità di "gomme estive attese" letto come "sto aspettando le estive" quando il prossimo cambio reale è a invernali.

### Fixed

- Pannello superadmin: la casella per confermare il nome del gruppo nel dialog di eliminazione era invisibile (classe Bootstrap `form-control` mai caricata come CSS nell'app).

## [v1.15.2] - 2026-10-15

### Fixed

- Import CSV (guasti e chilometraggi): la risoluzione del veicolo per sigla poteva importare i dati sul veicolo sbagliato senza alcun avviso se la sigla corrispondeva a più veicoli. Ora segnala l'ambiguità, chiedendo di usare la targa (univoca) per disambiguare.
- Statistiche "Guasti per parte e veicolo": due veicoli con la stessa sigla sommavano i guasti sotto un'unica riga invece di restare distinti (stesso bug già corretto in v1.15.1 per le altre statistiche per veicolo).

## [v1.15.1] - 2026-10-15

### Fixed

- Statistiche per veicolo (km percorsi, guasti per veicolo, costo per veicolo, costo per km): `internal_code` non ha vincolo di unicità, quindi due veicoli diversi con lo stesso codice (es. un mezzo dismesso sostituito con lo stesso numero di flotta) potevano far sovrascrivere silenziosamente i dati di uno con quelli dell'altro.

## [v1.15.0] - 2026-10-15

### Added

- Pannello superadmin: modifica del nome di un'associazione, correzione di nome/email del capo (con reinvio del link per impostare la password), form di rinnovo licenza precompilato con i valori della licenza attuale.
- Statistiche: nuove tab "Costi" (spesa per anno/veicolo/officina, costo per km percorso) e "Affidabilità e utilizzo" (km percorsi, classifica guasti per veicolo, tempo medio di fermo officina); pagina riorganizzata a tab invece di sezioni verticali.
- Sidebar: nuova sezione "Report" con Stato documenti e Statistiche.
- Modale di completamento del form di modifica appuntamento: chiede ora la disposizione (magazzino/dismessa) delle gomme sostituite, come il bottone "Completa" dedicato.

### Fixed

- Salvare un appuntamento "Cambio Gomme" con data di rientro dal form di modifica normale (non il bottone "Completa") non montava più le gomme collegate.
- Verifica email: `User` non implementava il contratto `MustVerifyEmail` (mai attivato dallo scaffold Breeze), quindi il middleware `verified` già presente su più rotte non ha mai avuto effetto. Ora attivo (anche prima dell'attivazione del 2FA), con migrazione di backfill per non bloccare gli account esistenti.

## [v1.14.0] - 2026-10-15

### Changed

- Creazione di un nuovo utente (sia il primo capo da `/superadmin`, sia un sottocapo/membro da `/admin` dentro un gruppo esistente): chi crea l'account non ne sceglie più la password. Il nuovo utente riceve un'email con un link per impostarla da solo.
- Email di reset/impostazione password localizzata in italiano (era in inglese di default).

## [v1.13.0] - 2026-10-15

### Added

- Pannello superadmin: bottone per creare una nuova associazione (gruppo + primo capo, oppure se stesso come capo) direttamente da `/superadmin`; link di accesso al pannello dalla sidebar di `/admin`.
- Eliminazione di un'associazione ora disponibile da `/superadmin` (stessa conferma a scrittura del nome).

### Changed

- Creazione ed eliminazione di un gruppo sono ora esclusive del pannello superadmin: rimosse da `/admin`, dove qualsiasi utente poteva creare/eliminare associazioni bypassando il sistema di licenze. `/admin/groups` resta per la gestione (rinomina, inviti, ruoli, join via codice) di gruppi già esistenti.

## [v1.12.0] - 2026-10-15

### Added

- Pannello **superadmin** (`/superadmin`, namespace separato da `/admin`, nuovo flag `is_superadmin` impostabile solo via `php artisan make:superadmin {email}`): gestione licenze per associazione (tier Free/Pro/Enterprise, limiti veicoli/utenti, feature incluse) e codici sconto.
- Licenze: enforcement dei limiti di veicoli/utenti per gruppo (nessun limite se non assegnata una licenza), feature gating di Statistiche e revisione AI parti guasto (incluse da Pro in su), banner nel pannello quando la licenza del gruppo è scaduta.
- Backup database: comando di ripristino (`php artisan app:restore-database`, CLI-only, richiede conferma) e pulizia automatica dei backup più vecchi di 30 giorni (`app:prune-backups`, schedulato).

### Changed

- Gruppi: ora recuperabili (soft delete) invece di cancellazione definitiva; eliminarne uno richiede di ridigitare il nome del gruppo per confermare.

## [v1.11.0] - 2026-10-14

### Added

- Nuova pagina **Statistiche** (`/admin/statistics`, solo capi/sottocapi): guasti per parte del veicolo (totale flotta e per veicolo), andamento mensile, costo riparazioni per parte (diviso in parti uguali quando un appuntamento copre più guasti insieme).

## [v1.10.0] - 2026-10-14

### Added

- Show veicolo: nuove card "Storico interventi" (tutti gli appuntamenti) e "Storico cambi gomme" (montaggi/smontaggi) — i dati erano già disponibili ma non mostrati da nessuna vista.
- PDF scheda veicolo aggiornato: dettaglio coperture assicurative, orario appuntamento, colonna "parte" sui guasti, sezione storico cambi gomme.
- Scadenze assicurative: data di scadenza con giorno esatto (es. "15/06/2026"), non più solo mese/anno — le altre tipologie (revisioni, tagliando, cinghia) restano invariate.

### Changed

- Officine (select appuntamenti veicolo/attrezzatura) e parti guasto (select/pagina di revisione) ora ordinate alfabeticamente.

## [v1.9.2] - 2026-10-14

### Added

- Vocabolario parti guasto: aggiunte "Alimentazione" (AdBlue, metano/GPL) e "Interni/Abitacolo" (sedili, parasole, supporti/porta telecomando) — casi reali che prima finivano forzatamente in "Allestimento" o "Altro".

## [v1.9.1] - 2026-10-14

### Fixed

- Revisione AI dei guasti: "Genera suggerimenti" classificava tutti i guasti in un'unica richiesta sincrona, superando il timeout del proxy Cloudflare davanti a Laravel Cloud quando erano molti. Ora via AJAX a blocchi da 25.

### Changed

- Vocabolario parti guasto: tolto "Impianto sanitario" (si sovrapponeva alle attrezzature già tracciate a parte — barella, ossigeno, DAE...); aggiunte voci più specifiche per il veicolo (Sterzo, Impianto elettrico, Scarico, Vetri, Allestimento).

## [v1.9.0] - 2026-10-14

### Added

- Guasti: nuovo campo obbligatorio "parte del veicolo coinvolta" (vocabolario fisso: motore, freni, sospensioni, pneumatici, elettronica, carrozzeria, climatizzazione, trasmissione, impianto sanitario, illuminazione/sirena, altro), per abilitare statistiche sui guasti per parte in futuro. Indice guasti filtrabile/raggruppabile anche per parte. Nuova pagina di revisione (`/admin/issues/backfill-parts`, solo capi/sottocapi) per allineare i guasti esistenti: suggerimento AI per ciascuno (OpenRouter, stessa infrastruttura dello scan libretto), sempre da confermare o correggere prima di salvare.

- Orario facoltativo sulla data appuntamento (MaintenanceRecord): mostrato quando compilato (es. "12/10/2026 14:30"), altrimenti solo la data come prima.
- Dashboard: nuova card "Lavaggi del mese" — quanti veicoli sono stati lavati nel mese corrente (appuntamento "Lavaggio" concluso), con dettaglio espandibile su quali e quando, e quali mancano ancora.

## [v1.8.0] - 2026-10-14

### Added

- Misure pneumatici consigliate del veicolo: ogni misura ora ha anche una posizione (anteriore/posteriore/entrambi), perché il libretto a volte indica misure diverse per assale che non vanno bene a vicenda. L'avviso di misura non corrispondente (`Tire::sizeMismatchWarning`) ora tiene conto della posizione della gomma. La scansione automatica del libretto prova a leggere anche la posizione (default "entrambi" se non specificata).

### Changed

- Index attrezzature: rimossa la colonna "Prossimo collaudo" (vuota per tutto tranne gli estintori); quando il collaudo è vicino o scaduto, l'avviso compare ora nella colonna "Data di revisione".

### Fixed

- Creazione pneumatico: il form permetteva una sola posizione per volta nonostante il messaggio dicesse "Set di gomme creato con successo" — per montare un set completo servivano 4 invii separati. Aggiunto il selettore "Quante gomme" (set completo/coppia/singola), già presente nel flusso "Cambio Gomme".

## [v1.7.1] - 2026-10-13

### Added

- Il report riassuntivo (PDF) arriva anche via Telegram a chi ha collegato l'account, non solo via email — canale indipendente: se la mail non è configurata o fallisce, il report arriva comunque su Telegram.
- Corretta dipendenza mancante `resend/resend-php` (stesso tipo di bug di `league/flysystem-aws-s3-v3`) e documentato il setup email in produzione via Resend.

### Fixed

- `league/flysystem-aws-s3-v3` non era una dipendenza diretta: `Storage::disk('s3')` crashava in produzione, probabile causa di upload rotti (carta di circolazione, foto guasti) oltre all'errore osservato sulla verifica dei backup.

## [v1.7.0] - 2026-10-12

### Changed

- Formattazione del codice uniformata con Pint (preset Laravel di default); aggiunto `pint --test` alla CI.
- `laravel/framework` 12 → **13**, con l'aggiornamento a cascata di Guzzle, Symfony e `brick/math`. Nessuna modifica al codice applicativo necessaria.
- `spatie/laravel-activitylog` 4 → **5**: trait unificato `HasActivity`, namespace di `LogOptions` cambiato, config semplificata. Migrazione dati automatica dei log di attività esistenti (i valori prima/dopo passano dalla colonna `properties` alla nuova `attribute_changes`) — verificata su dati reali, non solo in teoria.
- Tailwind CSS 3 → **4**: configurazione spostata da `tailwind.config.js` (rimosso) al blocco `@theme` in CSS; `vite` 6 → 8 e `laravel-vite-plugin` 1 → 3 a corredo. Chiude la catena di dipendenze vulnerabile (`braces`/`chokidar`/`micromatch`/`fast-glob`) citata in v1.6.0: rimosso l'override `postcss-selector-parser`, non più necessario (0 vulnerabilità npm).
- Aggiunto `.github/dependabot.yml` (composer/npm/github-actions, settimanale, verso `dev`, ignora i major di `laravel/framework`) e `composer audit`/`npm audit --omit=dev` in CI: i controlli di sicurezza sulle dipendenze non sono più solo manuali.

## [v1.6.0] - 2026-10-11

### Added

- Gestione assicurazioni migliorata: campi obbligatori per compagnia/numero polizza/coperture quando il tipo è "Assicurazione", poi estesa a **più coperture insieme** (es. RCA + Kasko), ciascuna con il proprio costo, invece del precedente tipo+premio singolo. Vocabolario coperture ampliato (Furto e Incendio separati, più Infortuni conducente/Tutela legale/Eventi speciali/Globale complementari). Export CSV con colonne dedicate, vista dedicata "Assicurazioni" con il totale premi, durata di rinnovo configurabile per il flusso "rinnova senza appuntamento".
- Show di una scadenza: le coperture assicurative sono mostrate in un layout tipo/costo leggibile, e una nuova card "Storico rinnovi" percorre l'intera catena di rinnovi (non solo il passo immediato).
- Nuova pagina **"Stato documenti"** (`/admin/documents`): una riga per veicolo con lo stato di carta di circolazione, garanzia e ogni tipologia di scadenza; le attrezzature in una sezione separata, con filtro per stato e raggruppamento per tipo/veicolo.
- Dashboard: nuova card con il premio assicurativo annuo totale delle polizze attive.
- Test `ComposerLockPhpVersionTest`: fallisce se il `composer.lock` richiede una versione di PHP più recente di quella dichiarata in `composer.json`.

### Fixed

- La durata di rinnovo configurabile delle polizze (`insurance_renewal_months`) veniva validata ma non salvata dal form di creazione/modifica scadenza.

### Security

- Un utente privo di gruppo attivo (stato raggiungibile rimuovendo un membro dal suo unico gruppo) otteneva accesso illimitato ai dati di **tutti** i gruppi, sia nelle liste che nell'accesso diretto per id — corretto a "nessun accesso" invece di "nessuna restrizione"; bloccata anche la rimozione di un membro dal suo unico gruppo.
- Il webhook del bot Telegram accettava richieste non autenticate quando il secret non era configurato (fail-open); ora rifiuta sempre in quel caso (fail-closed), con confronto a tempo costante.
- Backup del database e documenti caricati (carta di circolazione, foto guasti): fallback silenzioso al disco pubblico se `UPLOADS_DISK` non era configurato in produzione, corretto con un controllo di avvio che segnala il problema; i link ai file ora sono firmati e temporanei (non più permanenti), così il bucket di storage può restare privato.
- Whitelist del nome colonna in `Searchable::scopeSearch()` prima di usarlo in una query raw (difesa in profondità, non derivato da input utente oggi).
- Seeder di sviluppo con credenziali note bloccato fuori da ambiente locale/testing.

### Changed

- PHP minimo richiesto: **8.4** (`composer.json` `^8.4`); in produzione consigliata la 8.5 (PHP 8.2 termina il supporto di sicurezza il 31/12/2026). La CI ora testa 8.4 e 8.5. **Prima del deploy, impostare PHP 8.4/8.5 nell'ambiente di Laravel Cloud.**
- Dipendenze PHP aggiornate entro i vincoli (Livewire 4.4, Symfony 8.1, Guzzle, Pint, PHPUnit e altre minori/patch).
- Dipendenze di sviluppo npm: `concurrently` 10, `npm audit fix` e aggiornamenti minori (Sass, Vite 6.4.4, Font Awesome...); override `postcss-selector-parser` ^7.1.6 per correggere l'avviso di complessità quadratica (output CSS verificato identico al byte). Da 10 a 5 avvisi, tutti dev-only: restano `braces` (nessuna versione corretta pubblicata, la 3.0.3 è l'ultima) e i pacchetti che lo usano nella catena di `tailwindcss` 3; si chiude solo con la migrazione a Tailwind 4, da pianificare a parte.
- Strumenti di sviluppo PHP: PHPUnit 13 (possibile con PHP ^8.4) e Laravel Tinker 3.

## [v1.5.1] - 2026-10-05

### Fixed

- La schermata di collegamento Telegram mostrava letteralmente il testo `@{{ $telegramBotUsername }}` invece del nome reale del bot, per un errore di sintassi Blade (`@{{ ... }}` è l'escape che mostra il testo senza valutarlo, non "chiocciola letterale + variabile").
- La card "Guasti aperti" in dashboard non aveva alcun limite di altezza: con molti guasti la pagina diventava eccessivamente lunga. Ora scorre internamente.
- Lo scrollbar della card "Guasti" nella scheda veicolo esisteva già ma era praticamente invisibile (colore troppo simile allo sfondo).

### Changed

- I codici di recupero del 2FA (mostrati una sola volta) ora hanno anche i bottoni "Copia negli appunti" e "Scarica file", non solo il testo semplice.

---

## [v1.5.0] - 2026-10-05

### Added

- Campo costo opzionale (non obbligatorio) sugli appuntamenti, sia veicolo che attrezzatura: visibile in create/edit/show/index, incluso nell'export PDF scheda veicolo e nel CSV appuntamenti.
- Escalation per le scadenze scadute e non rinnovate: oltre all'avviso "in arrivo" già esistente, ora un'email/notifica ripetuta ogni 7 giorni finché il problema non viene risolto, e una badge più evidente ("in peggioramento") in dashboard dopo 7+ giorni di ritardo.
- Backup del database ora anche automatico (giornaliero, oltre al bottone manuale esistente), con una verifica automatica successiva che controlla che l'ultimo backup sia recente, in formato valido e non troncato — avvisa capo/sottocapo in caso di problema.
- Autenticazione a due fattori (TOTP) opzionale per qualsiasi utente, dalle impostazioni del profilo: QR/chiave manuale, codici di recupero monouso, disattivazione protetta da password. Un banner in dashboard la consiglia a capo/sottocapo che non l'hanno ancora attivata.
- Notifiche anche via bot Telegram, in aggiunta all'email esistente: ogni utente può collegare il proprio account Telegram dalle impostazioni notifiche e riceve lì gli stessi eventi.
- Etichetta QR stampabile per ogni veicolo e attrezzatura (bottone "QR" nella relativa scheda): un PDF pronto da stampare e attaccare sul mezzo/sull'attrezzatura, che apre la scheda direttamente da smartphone.
- Indicatore di "tendenza riparazioni" sulla scheda veicolo: per le riparazioni non programmate, confronta l'intervallo più recente con la media storica del veicolo e segnala se sta peggiorando. Non è una previsione di quando avverrà il prossimo guasto (impossibile per definizione per un guasto non programmato), solo un segnale di attenzione basato sui dati di quel veicolo.

### Fixed

- **Bug di produzione**: il comando/bottone di backup del database non ha mai funzionato in produzione (MySQL) — usava una query specifica di SQLite, mai testata contro MySQL. Ora funziona su entrambi i motori ed è stato spostato sul disco persistente (R2) invece che su quello locale non persistente.
- **Bug di produzione**: il report email settimanale/mensile andava in errore ("Call to a member function format() on null") quando tra le scadenze scadute ce n'era una "a km" (es. cinghia a secco), che per definizione non ha una data di scadenza — mancava da sempre il controllo già presente altrove (dashboard, scheda veicolo) su questo stesso campo.
- `ANALISI_PROGETTO.md` (documento di analisi superato, datato e non più aggiornato) e un file di output di test dimenticato nel repository sono stati rimossi.
- 9 vulnerabilità di sicurezza segnalate su `axios` (dipendenza frontend) risolte con l'aggiornamento alla versione patchata.
- 5 blocchi `catch` che mascheravano silenziosamente un errore (import CSV, log attività) ora loggano l'eccezione reale invece di fallire in silenzio.

### Changed

- Frazionati tutti gli 8 file del progetto che superavano le 400 righe (il limite dichiarato dalle linee guida interne), nessun cambio di comportamento: `MaintenanceRecordController` (634→337), le view create/edit degli appuntamenti veicolo (598/618→142/166), `vehicles/show.blade.php` (616→118), l'export PDF scheda veicolo (542→22), il model `Deadline` (527→389), `DeadlineService` (489→337), `VehicleController` (457→360) — ciascuno frazionato in servizi/componenti/partial dedicati, con copertura test invariata o estesa.

---

## [v1.4.0] - 2026-10-03

### Added

- Nuova sezione "Guasti e Appuntamenti Attrezzature", separata da quella dei veicoli: le attrezzature (estintori, barelle, DAE, ecc.) possono ora avere guasti segnalati e appuntamenti con un fornitore come i veicoli, con la differenza che un appuntamento attrezzature può coinvolgere più attrezzature insieme (es. collaudo di più estintori dallo stesso fornitore nello stesso giorno). Le scadenze di revisione/collaudo restano quelle già esistenti, invariate.
- Nell'elenco fornitori, filtro per "usate per veicoli" / "usate per attrezzature" / tutte, basato sull'uso reale (non una categoria fissa: lo stesso fornitore può servire entrambi).
- Nei form gomme e cambio gomme, un select "misura suggerita dal veicolo" popolato dalle misure consigliate del veicolo selezionato, per non doverle ritrascrivere a mano.
- Al completamento di un cambio gomme con più gomme sostituite nello stesso appuntamento, la disposizione (magazzino/dismessa) si sceglie ora indipendentemente per ciascuna, non più un'unica scelta per tutte.
- Elenco attrezzature: raggruppamento e ordinamento per tipo, stato e veicolo, come già per veicoli/appuntamenti/gomme.
- Comando diagnostico `deadlines:inspect {veicolo}` (sola lettura): mostra tutte le scadenze di un veicolo, comprese quelle eliminate, con il relativo registro attività.
- Nei form veicolo, un hint col codice del libretto corrispondente a ciascun campo tecnico (es. "Numero di telaio (VIN) (E.)"), per trovare più facilmente il dato sul documento.

### Fixed

- **Bug di produzione**: una scadenza cinghia a secco già rinnovata poteva nascondere quella attiva nata dal rinnovo, sia nella scheda veicolo che nell'elenco scadenze — entrambe avevano `due_date` nullo (le cinghie a secco scadono solo a km) e l'ordinamento non riusciva a distinguerle. Nessun dato era stato perso, solo nascosto da un bug di visualizzazione.
- Completare un appuntamento "Cambio Cinghia" quando il veicolo non aveva ancora una scadenza cinghia da rinnovare non faceva assolutamente nulla, in silenzio: il cambio veniva registrato ma nessuna scadenza nasceva mai. Ora la crea.
- Modificare un appuntamento senza cambiare le date poteva essere bloccato da un conflitto di sovrapposizione preesistente con un altro appuntamento, anche quando la modifica non toccava affatto le date.
- Negli hint di due campi del form attrezzature, gli apostrofi venivano mostrati letteralmente come "&#039;" invece che come apostrofo, per una doppia escape HTML.
- La scansione AI del libretto richiedeva sempre fronte e retro, ma nessun dato veniva letto dal retro: ora basta il fronte.
- Isolamento per gruppo mancante sugli appuntamenti attrezzature: un capo poteva vedere/modificare/eliminare per id diretto un appuntamento di un gruppo diverso quando coinvolgeva una sola attrezzatura (o più attrezzature dello stesso veicolo) — le liste restavano filtrate correttamente, solo l'accesso diretto non lo era.

### Changed

- `MaintenanceRecordController` (il file più grande del progetto, 911 righe) ridotto a 627: la logica di completamento appuntamento (chiusura guasti, rinnovo scadenze, montaggio gomme) è stata estratta in `MaintenanceCompletionService`.
- `CsvImportController` (678 righe) ridotto a 140: la logica di validazione/importazione per guasti e chilometraggi è stata estratta in classi dedicate (pattern Strategy: `IssueCsvImporter`, `MileageLogCsvImporter`), più facili da testare ed estendere a nuovi tipi di entità in futuro.

## [v1.3.0] - 2026-10-01

### Added

- Un guasto può ora coprire più pneumatici insieme (es. tutte e quattro le gomme forate nello stesso evento), invece di dover creare un guasto separato per ogni gomma.
- La cinghia di distribuzione distingue ora catena (nessuna scadenza), cinghia a secco (scadenza solo a km) e cinghia a bagno d'olio (scadenza a km o a 10 anni) — prima un unico flag "cinghia sì/no" generava sempre la stessa scadenza combinata km+tempo per ogni veicolo con cinghia.
- Più pneumatici possono essere modificati insieme (marca/modello/misura) dall'elenco gomme, utile per gomme dello stesso lotto.
- Più attrezzature possono essere revisionate/collaudate insieme con un'unica data condivisa, per il caso comune di controlli fatti in blocco (es. tutti gli estintori lo stesso giorno).
- Nuovo PDF riepilogo flotta dall'elenco veicoli: una riga per veicolo con prossimo tagliando, revisioni e ultimo chilometraggio.
- Gli appuntamenti ora validano il chilometraggio inserito contro la cronologia del veicolo (stessa regola già in uso per l'inserimento manuale dei km), con l'ultimo km noto mostrato come suggerimento nel campo.

### Fixed

- L'indice attrezzature mostrava la data dell'ultima revisione accanto al conto alla rovescia della prossima scadenza — due date diverse presentate come se corrispondessero. Mostra ora la data di scadenza corretta, e include anche la scadenza del collaudo (prima ignorata silenziosamente se diversa da quella della revisione).
- Un errore di formato mese/anno su anno bisestile poteva far calcolare la scadenza di un'attrezzatura un mese più avanti del dovuto.
- Completare un appuntamento di tipo "Cambio Cinghia" andava sempre in errore (argomento mancante): non aveva mai funzionato.
- Il report email periodico non veniva inviato da settimane: causa reale sullo scheduler di Laravel Cloud (non configurato), ma nel frattempo i comandi schedulati ora loggano gli errori invece di fallire in silenzio, e un destinatario che fallisce non blocca più l'invio agli altri.
- Le misure pneumatico potevano salvarsi con lettere minuscole, rendendo due gomme identiche difficili da confrontare a colpo d'occhio; ora normalizzate in maiuscolo.
- Chiarite le etichette dei campi data nel form attrezzature (distinzione tra "ultima effettuata" e "prossima", con testo che spiega il calcolo automatico).

### Docs

- README e ADR allineati con l'architettura reale: ruoli corretti (capo/sottocapo/member), aggiunte le sezioni mancanti su multi-tenancy a gruppi e scansione AI del libretto, corretta la nota sullo scheduler.

## [v1.2.54] - 2026-09-24

### Fixed

- La carta di circolazione (e le foto guasti) continuavano a dare "pagina non trovata" anche dopo `storage:link`: Laravel Cloud gira su compute che non serve i file scritti sul disco locale dell'app, quindi il disco "public" non funziona in produzione. I caricamenti ora passano da un disco configurabile (`UPLOADS_DISK`, vedi anche `config/filesystems.php`), locale in sviluppo e Cloudflare R2 (compatibile S3) in produzione — richiede impostare le variabili `UPLOADS_DISK=s3` e `R2_*` nel pannello Laravel Cloud (vedi docs/DEPLOY.md).

### Added

- Le nuove specifiche veicolo (VIN, colore, posti, categoria, classe ambientale, massa, cilindrata, potenza, misure pneumatici) sono ora incluse anche nella scheda veicolo PDF, non solo nella pagina web.

## [v1.2.53] - 2026-09-24

### Added

- Un veicolo può avere più di una misura pneumatici consigliata (es. assale anteriore diverso dal posteriore): il campo è ora un elenco ripetibile invece di un valore singolo.
- Scheda veicolo: nuova card "Specifiche tecniche" che mostra VIN, colore, posti, categoria, classe ambientale, massa massima, cilindrata, potenza e misure pneumatici — questi dati erano raccoglibili da creazione/modifica ma non venivano mostrati da nessuna parte.
- La scansione del libretto è ora disponibile anche dalla pagina di modifica di un veicolo esistente, non solo in creazione.

### Fixed

- Aprire la carta di circolazione caricata restituiva "pagina non trovata": mancava il collegamento simbolico `public/storage` (creato con `php artisan storage:link`, ora anche nei comandi post-deploy in docs/DEPLOY.md).
- Guasto collegato a un pneumatico: l'elenco pneumatici mostrava quelli di tutti i veicoli del gruppo invece di solo quelli del veicolo selezionato, e non indicava la posizione (anteriore/posteriore, sinistra/destra) per distinguerli.

## [v1.2.52] - 2026-09-24

### Changed

- Scansione libretto: ora richiede sia il fronte sia il retro (i timbri di revisione periodica sono sul retro), invece di una sola foto. Il pulsante "Compila automaticamente con AI" si abilita solo dopo aver caricato entrambe le facciate; solo il fronte viene conservato come carta di circolazione del veicolo.

## [v1.2.51] - 2026-09-24

### Changed

- Creazione veicolo: un solo campo di caricamento file per "Carta di circolazione", invece di due selettori distinti (uno per la scansione, uno per l'allegato). Il pulsante "Compila automaticamente con AI" ora scansiona il file già selezionato lì, invece di richiederne uno separato, ed è coerente nello stile con il resto del form.

## [v1.2.50] - 2026-09-24

### Changed

- Creazione veicolo: dopo una scansione del libretto, il campo "Carta di circolazione" ora indica che la foto scansionata è già allegata (invece di apparire vuoto), chiarendo che caricare un file lì la sostituisce anziché essere un passaggio obbligatorio.

## [v1.2.49] - 2026-09-24

### Added

- Scansione del libretto di circolazione alla creazione di un veicolo: carica una foto, un LLM vision (OpenRouter di default, provider/modello configurabili via `.env`) estrae targa, marca/modello (abbinati automaticamente a quelli esistenti), carburante, data di immatricolazione, VIN, colore, posti, classe ambientale, massa massima, cilindrata, potenza, categoria veicolo e misura pneumatici consigliata, precompilando il form di creazione per la verifica dell'utente prima del salvataggio. La foto caricata diventa la carta di circolazione del veicolo. Il campo "cinghia/catena di distribuzione" riceve anch'esso un suggerimento dall'AI, segnalato come tale perché è una stima e non un dato letto dal documento.
- Nuovi campi facoltativi sul veicolo: numero di telaio, colore, numero posti, classe ambientale, massa massima ammissibile, cilindrata, potenza, categoria veicolo, misura pneumatici consigliata.
- Misura pneumatici (sul veicolo e sulle gomme) ora inserita tramite un input strutturato (larghezza/profilo/cerchio/rinforzato/indice) che garantisce un formato standard, invece di testo libero.
- Avviso (non bloccante) quando la misura di una gomma montata/creata non corrisponde alla misura consigliata per il veicolo.

## [v1.2.48] - 2026-09-24

### Added

- Scadenza "Assicurazione": nuovi campi dedicati (compagnia, numero polizza, premio annuo, tipo di copertura, massimale, contatto broker/agenzia, note), mostrati solo per questo tipo nella creazione/modifica e in una card dedicata sulla scheda scadenza.
- "Rinnova adesso" ora disponibile anche per l'Assicurazione: registra il rinnovo della polizza con intervallo fisso di un anno, riportando sulla prossima scadenza i dati della polizza già inseriti (modificabili in seguito).

## [v1.2.47] - 2026-09-24

### Added

- "Rinnova adesso" sulla scheda scadenza: per un veicolo acquistato usato la cui ultima revisione/tagliando/cinghia è già stata fatta dal precedente proprietario, permette di registrare la data (e opzionalmente il km) di quel rinnovo senza dover creare un appuntamento in officina. Calcola la prossima scadenza con la stessa logica del completamento di un intervento. Disponibile per Revisione Ministeriale, Revisione Impianto Ossigeno, Tagliando e Cinghia Distribuzione.
## [v1.2.46] - 2026-09-24

### Changed

- Distribuzione veicolo: da checkbox "cinghia sì/no" a scelta esplicita "Cinghia di distribuzione" / "Catena di distribuzione". Il comportamento resta lo stesso (cinghia genera la scadenza periodica, catena no), cambia solo la chiarezza del form e della scheda veicolo.
## [v1.2.45] - 2026-09-24

### Changed

- Import CSV chilometraggi (formato pivot): il controllo duplicati eseguiva una query per ogni cella veicolo×mese del file (fino a centinaia per un import tipico); ora è un'unica query per l'intero import.
## [v1.2.44] - 2026-09-24

### Security

- Rimosso SVG dai formati accettati per la foto di un guasto: se il file conteneva `<script>`, aprire direttamente l'URL salvato (non tramite `<img>`) lo eseguiva nel browser.
## [v1.2.43] - 2026-09-24

### Changed

- Elenco veicoli: rimossa una query full-collection duplicata (calcolava due volte la stessa cosa per la stat "flotta completa" e per il filtro "da integrare") e sostituito un conteggio guasti caricato in memoria e sommato in PHP con una singola query di conteggio diretta.
- Elenco chilometraggi: il calcolo del delta km leggeva i mileage log di TUTTI i gruppi invece di solo quelli del proprio.
## [v1.2.42] - 2026-09-24

### Security

- Gli export CSV non neutralizzavano l'iniezione di formule: un campo testo libero (descrizione guasto, nome fornitore, ecc.) che iniziasse con `=`, `+`, `-` o `@` veniva interpretato come formula da Excel/Sheets/LibreOffice alla riapertura del file esportato. Ora questi valori vengono anteposti da un apice per forzarne l'interpretazione come testo letterale.
## [v1.2.41] - 2026-09-24

### Security

- L'import CSV (guasti/chilometraggi) verificava il veicolo solo nel passo di anteprima; la conferma finale riaccettava l'id veicolo così com'era tornato dal form, senza ricontrollare che appartenesse ancora al proprio gruppo — un campo nascosto alterabile prima dell'invio.
## [v1.2.40] - 2026-09-24

### Fixed

- Il report email giornaliero/settimanale/mensile mostrava "Tra -N giorni" per ogni scadenza imminente invece di "Tra N giorni" (stesso bug del `diffInDays()` invertito già corretto in `Equipment.php`).
- Lo stesso report non includeva mai una scadenza scaduta il cui `due_date` era passato senza che nessuno avesse modificato quel record (colonna `status` non risincronizzata) — stesso bug già corretto sulla dashboard in v1.2.37, ora corretto anche qui.
## [v1.2.39] - 2026-09-24

### Fixed

- Migrazione pneumatici (v1.2.31): il caso "axle=full" con quantity 2 o 3 (raggiungibile perché il vecchio form validava asse e quantità indipendentemente) non aveva un ramo dedicato e scartava silenziosamente le gomme oltre la prima. Corretto per correttezza di eventuali repliche future della migrazione (es. da un backup precedente a v1.2.31); non recupera dati già persi durante il deploy originale.
## [v1.2.38] - 2026-09-24

### Security

- Corretta una violazione dell'isolamento tra gruppi in scrittura: le richieste di creazione/modifica di gomme, chilometraggi, guasti, scadenze, interventi e attrezzature verificavano solo che il veicolo indicato esistesse da qualche parte nel database (`exists:vehicles,id`), non che appartenesse al gruppo dell'utente — un capo/sottocapo poteva collegare dati al veicolo di un altro gruppo semplicemente indovinandone l'id. Le liste in lettura erano già correttamente filtrate per gruppo; solo la validazione in scrittura aveva questa lacuna.
## [v1.2.37] - 2026-09-24

### Fixed

- La card "Guasti"/"Stato Scadenze"/"Equipaggiamento" nella scheda veicolo: ora hanno tutte lo stesso tetto d'altezza fisso, con scroll interno oltre quel limite, invece di crescere in base al contenuto e disallinearsi tra loro.
- Dashboard: le scadenze scadute non ancora rinnovate venivano lette dalla colonna `status` persistita, risincronizzata solo alla creazione/modifica della scadenza o visitando l'elenco scadenze — una scadenza il cui `due_date` passava senza che nessuno la toccasse restava "in regola" in dashboard anche se ormai scaduta. Ora lo stato viene calcolato live come nell'elenco scadenze.
## [v1.2.36] - 2026-09-23

### Fixed

- La card "Guasti" nella scheda veicolo: lo scroll interno (rimosso in v1.2.35) torna, ma ora riempie tutta l'altezza della card invece di fermarsi a un tetto fisso in px che lasciava uno spazio vuoto sotto quando la card veniva stirata ad altezza pari con le vicine.
## [v1.2.35] - 2026-09-23

### Fixed

- La card "Guasti" nella scheda veicolo aveva uno scroll interno con altezza fissa: ora si espande fino in fondo come le altre card.

### Added

- La scheda veicolo PDF include ora una sezione "Pneumatici" (posizione, stagionalità, marca/modello, prossimo cambio, stato).
## [v1.2.34] - 2026-09-23

### Fixed

- I menu a tendina "assegna attrezzatura" introdotti in v1.2.32 comparivano sempre aperti, in linea nel flusso della pagina, invece di restare nascosti finché non si preme il pulsante "+": il progetto non importa il CSS di Bootstrap (solo il JS), e mancavano le regole `.dropdown`/`.dropdown-menu` di base che tengono il menu nascosto per default.
## [v1.2.33] - 2026-09-23

### Added

- Le tabelle raggruppate (guasti, scadenze, appuntamenti in officina) sono ora pieghevoli: un click sull'intestazione di un gruppo (es. un veicolo) nasconde/mostra le righe al suo interno, inclusi i sotto-gruppi annidati.
## [v1.2.32] - 2026-09-23

### Changed

- Assegnazione attrezzatura dalla scheda veicolo: il pulsante "+" (sia quello generale che quelli sulle righe di attrezzatura mancante) apre ora un menu a tendina con l'attrezzatura esistente assegnabile e una voce per crearne una nuova, al posto del selettore fisso in fondo alla card.
## [v1.2.31] - 2026-09-23

### Changed

- Modello dati pneumatici: ogni riga ora rappresenta una singola gomma fisica con una posizione (anteriore/posteriore sinistra/destra) invece di un "set" con asse e quantità. Un appuntamento di cambio gomme può ora riguardare 1, 2 o 4 gomme, non solo un set completo. La migrazione converte automaticamente i dati esistenti, mantenendo l'id della riga originale su una posizione così cronologia e collegamenti restano validi.

### Fixed

- Il selettore pneumatico dei guasti e il picker gomme degli appuntamenti mostravano le gomme con l'etichetta d'asse; ora mostrano la posizione specifica.
## [v1.2.30] - 2026-09-23

### Added

- Il picker delle scadenze in creazione/modifica appuntamento ora mostra anche il tempo (o i km) mancanti e un badge di stato (valida/in scadenza/scaduta), non solo tipo e data.

## [v1.2.29] - 2026-09-23

### Changed

- Il selettore pneumatico nei guasti non è più sempre visibile: compare solo dopo aver marcato il guasto come "relativo a un pneumatico".

## [v1.2.28] - 2026-09-23

### Fixed

- Badge collaudo attrezzatura mostrato come "In scadenza" anche a anni di distanza dalla scadenza reale: `diffInDays()` con Carbon 3 restituisce un valore con segno (non più sempre assoluto), e l'ordine invertito della chiamata dava un risultato negativo — sempre `<= 30` — per qualunque data futura. Stesso bug corretto anche per lo stato generale dell'attrezzatura.

### Added

- Data di scadenza attrezzatura e prossimo collaudo ora si inseriscono come mese/anno (come le scadenze), non più con un giorno specifico che non ha senso per queste date.
- Dalla scheda veicolo si può assegnare attrezzatura già esistente in anagrafica (non assegnata, o spostandola da un altro veicolo con conferma) invece di doverne creare sempre una nuova.

## [v1.2.27] - 2026-09-18

### Fixed

- Scadenze già rinnovate ancora elencate tra le "Scadenze imminenti" in dashboard: la query non escludeva le scadenze con `is_renewed=true`, quindi una revisione appena rinnovata restava visibile lì (con la vecchia data) accanto alla nuova, finché la vecchia data non passava.

## [v1.2.26] - 2026-09-18

### Fixed

- Dashboard non aggiornata dopo una mutazione (es. rinnovo di una scadenza, chiusura di un guasto, completamento di un intervento): i dati restavano quelli cachati fino a 5 minuti prima, anche se già corretti ovunque altrove nell'app. Ora ogni cambiamento rilevante invalida subito la cache della dashboard del proprio gruppo.

## [v1.2.25] - 2026-09-18

### Added

- Pagina pubblica di stato flotta: il capo può generare (dalla pagina del gruppo) un link segreto e non indovinabile che mostra, senza bisogno di account, solo quali mezzi sono disponibili o in officina — nessun dettaglio di guasti, nessun dato personale, nessuna targa. Il link è rigenerabile o disattivabile in qualsiasi momento.

## [v1.2.24] - 2026-09-19

### Added

- Scheda veicolo: la card Equipaggiamento elenca ora esplicitamente le attrezzature obbligatorie mancanti (con quante ne sono presenti rispetto a quante richieste) invece del solo badge riassuntivo in testata, con un link rapido per aggiungerle già con il tipo preselezionato.

## [v1.2.23] - 2026-09-19

### Changed

- Elenco veicoli: la riga sotto marca/modello mostra ora la targa invece di anno e alimentazione.

## [v1.2.22] - 2026-09-19

### Fixed

- Elenco veicoli: quando un veicolo aveva sia guasti aperti che in lavorazione, il badge li mostrava entrambi schiacciati su una riga ("Aperti 2 + Lavoraz. 1"). Ora sono due badge separati, uno sotto l'altro.

## [v1.2.21] - 2026-09-19

### Added

- Attrezzature: i tipi ora hanno una categoria (Estintore, Aspiratore/LSU, Sedia, Barella, DAE, LUCAS, LIFEPAK, Altro) che determina quali campi extra mostrare per gli elementi di quel tipo — marca, modello, numero identificativo e data di fabbricazione per tutti; agente estinguente, peso, collaudo e numero di revisioni per gli estintori; tipo di sedia e kg massimo per sedie e barelle.
- Nuovo storico revisioni/collaudi per attrezzatura: ogni controllo effettuato viene registrato con data e note, invece di sovrascrivere semplicemente la data corrente. Per gli estintori, il conteggio delle revisioni registrate permette di segnalare quando l'attrezzatura ha raggiunto la soglia oltre la quale va sostituita.
- Il collaudo degli estintori (retest idraulico, ciclo separato dalla revisione ordinaria) ha ora una propria data di scadenza calcolata automaticamente e un promemoria dedicato, come la revisione.
- Aggiunti i tipi di attrezzatura DAE, LUCAS, LIFEPAK e Aspiratore (LSU), già pronti all'uso.

## [v1.2.20] - 2026-09-17

### Added

- Appuntamenti "Cambio Gomme": ora si possono collegare più set di gomme insieme (es. anteriori + posteriori), non solo un set alla volta. La combinazione scelta deve coprire esattamente 4 gomme tutte della stessa stagionalità, altrimenti l'appuntamento non viene salvato. Al completamento, tutti i set collegati vengono montati insieme.
- È ora possibile raggiungere direttamente la creazione di un appuntamento "Cambio Gomme" dalla scheda del veicolo, tramite il pulsante nella card Pneumatici.

## [v1.2.19] - 2026-09-18

### Fixed

- Le date di cambio gomme stagionale (invernali/estive) erano un'unica impostazione globale condivisa da tutta l'installazione: due associazioni diverse che usano la stessa installazione erano costrette alle stesse date. Ora sono per gruppo, impostabili (solo dal capo) dalla pagina del gruppo invece che da Impostazioni.

## [v1.2.18] - 2026-09-18

### Added

- Pneumatici: l'elenco può ora essere filtrato per veicolo e per stagionalità, oltre che ordinato per veicolo, stagionalità, stato o prossimo cambio.
- Pneumatici: un set può ora riguardare solo un asse (anteriore o posteriore) invece delle 4 gomme intere, per registrare correttamente un cambio parziale. Se si sostituisce un solo asse mentre è montato un set completo, quest'ultimo viene automaticamente "diviso": l'asse non toccato resta tracciato come montato.
- Appuntamenti "Cambio Gomme": ora è possibile collegare il set di gomme da montare (scegliendo tra quelli in magazzino o descrivendone uno nuovo). Al completamento dell'appuntamento, il set collegato viene montato e viene chiesto se le gomme sostituite vanno in magazzino o dismesse.

## [v1.2.17] - 2026-09-16

### Added

- Promemoria cambio gomme stagionale: due date globali (di default 15 novembre per le invernali, 15 aprile per le estive, modificabili da Impostazioni) definiscono quando la flotta dovrebbe cambiare gomme. Un nuovo riquadro in dashboard mostra quanti veicoli l'hanno già fatto e quali sono ancora in ritardo, con un filtro "Da cambiare" nell'elenco Pneumatici per vederli subito. Chi ha attivato le notifiche riceve un avviso (in-app ed eventualmente via email) una volta per veicolo quando scatta il ritardo.

## [v1.2.16] - 2026-09-16

### Added

- Gestione pneumatici: nuova sezione "Pneumatici" per tracciare i set di gomme di ogni veicolo (estive, invernali o quattro stagioni), numero di gomme, marca/modello/misura, data e km di montaggio, e quando è previsto il prossimo cambio (per data e/o km). Il montaggio di un nuovo set aggiorna automaticamente lo storico dei cambi effettuati e riporta in magazzino il set precedente.
- I guasti possono ora essere collegati a uno specifico set di gomme del veicolo (campo opzionale), per distinguere ad esempio un problema di foratura dagli altri guasti meccanici.

## [v1.2.15] - 2026-09-16

### Added

- Le foto HEIC/HEIF caricate su un guasto vengono ora convertite in JPEG direttamente nel browser prima dell'invio: il server le accettava già da v1.2.14, ma restavano non visualizzabili in quasi tutti i browser (solo Safari sa mostrare un HEIC). La conversione avviene lato client (nessuna libreria di decodifica HEIC richiesta sul server) e scarica il decoder solo quando serve davvero, non su ogni pagina.

## [v1.2.14] - 2026-09-16

### Fixed

- Da mobile, ogni campo data/mese (Flatpickr) era completamente invisibile e non compilabile: la regola CSS che nascondeva l'input reale di Flatpickr colpiva per errore anche l'input nativo che Flatpickr stesso mostra al suo posto sui telefoni. Questo spiegava anche perché il salvataggio di un nuovo guasto da mobile non facesse nulla: la data del guasto è obbligatoria ma, essendo invisibile, non poteva essere compilata.
- Il caricamento immagini nei guasti rifiutava sempre i file HEIC/HEIF, il formato di default delle foto su iPhone.
- Dashboard, "Prossimi appuntamenti": un appuntamento di oggi spariva dall'elenco non appena passava la mezzanotte, perché la data veniva confrontata con l'orario corrente invece che con la sola data odierna.

## [v1.2.13] - 2026-09-14

### Added

- Elenco appuntamenti: filtro per veicolo (accanto alla ricerca testuale).

### Fixed

- Elenco appuntamenti: le scadenze collegate (tagliando, revisione, ecc.) non comparivano affatto nella descrizione se l'appuntamento non aveva anche un guasto collegato. Ora vengono mostrate insieme, con un badge "Scadenza" dedicato; la ricerca testuale ora trova anche il tipo di scadenza collegata.

## [v1.2.12] - 2026-09-14

### Changed

- La conferma per creare/eliminare la scadenza cinghia dopo aver attivato/disattivato "dotato di cinghia di distribuzione" ora appare come finestra modale invece che come banner in cima alla pagina, più visibile.

## [v1.2.11] - 2026-09-14

### Fixed

- Creare una "Nuova scadenza" Revisione Ministeriale/Impianto Ossigeno mentre ce n'era già una in attesa la rinnovava automaticamente e ne creava una nuova (futura) — corretto — ma il km inserito nel form finiva sulla scadenza NUOVA invece che su quella appena rinnovata, a cui quel km si riferisce davvero.

### Added

- Nuovo comando `php artisan deadlines:fix-misattached-revision-mileage [--vehicle=ID] [--apply]` per correggere i dati già esistenti affetti da questo bug.

## [v1.2.10] - 2026-09-14

### Added

- Nuovo comando `php artisan mileage-logs:timeline {vehicle}`: mostra in ordine cronologico ogni lettura km nota per un veicolo (storico chilometraggi, scadenze ministeriale/ossigeno, appuntamenti), segnalando quelle inferiori alla precedente — utile per capire un conflitto segnalato da `mileage-logs:backfill --interactive`.

## [v1.2.9] - 2026-09-14

### Added

- Modificare "dotato di cinghia di distribuzione" su un veicolo esistente ora mostra un banner di conferma sulla pagina veicolo: se attivato e non esiste ancora una scadenza cinghia, propone di crearla (calcolata dalla data di immatricolazione); se disattivato ed esiste una scadenza attiva, propone di eliminarla. Prima il flag non aveva alcun effetto se non alla creazione del veicolo.
- Nuovo comando `php artisan mileage-logs:clean-tagliando-artifacts [--vehicle=ID] [--apply]`: trova ed elimina le righe dello storico chilometraggi create dal bug corretto in v1.2.8 (km di tagliando/cinghia abbinato erroneamente alla data futura di scadenza), per chi avesse già lanciato `mileage-logs:backfill --apply` prima di quel fix.

## [v1.2.8] - 2026-09-14

### Fixed

- Lo storico chilometraggi abbinava il km di ogni scadenza (last_mileage) alla sua data di scadenza (due_date), corretto solo per Revisione Ministeriale/Impianto Ossigeno. Per tagliando/cinghia last_mileage è il km dell'ULTIMO cambio (una lettura passata), mentre due_date è la data FUTURA della prossima scadenza: l'abbinamento produceva letture false, in conflitto con quasi ogni lettura reale successiva. Per questi due tipi la lettura corretta arriva già, con la data giusta, dall'appuntamento che li genera.

## [v1.2.7] - 2026-09-14

### Fixed

- Lo storico chilometraggi trattava il valore 0 come una lettura km reale: `VehicleObserver` crea le scadenze iniziali di tagliando/cinghia con `last_mileage=0` come segnaposto "non ancora noto", producendo solo falsi conflitti con la cronologia reale (sia al salvataggio che nel comando di backfill). 0 ora viene ignorato come null.

### Added

- `mileage-logs:backfill` supporta `--interactive` (insieme a `--apply`): per ogni conflitto reale chiede come procedere — saltarlo, registrarlo comunque ignorando la cronologia, o inserire un valore km diverso — invece di poterlo solo saltare automaticamente.

## [v1.2.6] - 2026-09-14

### Added

- Nuovo comando `php artisan mileage-logs:backfill [--vehicle=ID] [--apply]`: registra nello storico chilometraggi le letture km già presenti su scadenze e appuntamenti ma mai riportate lì, per dati inseriti prima che questo collegamento esistesse.

### Fixed

- Il km inserito su una scadenza (Revisione/Tagliando/Cinghia) o su un appuntamento completato non veniva mai registrato nello storico chilometraggi del veicolo: restava isolato in quel record, non compariva come "ultimo km" nell'indice veicoli e — soprattutto — non alimentava il calcolo automatico dello stato scaduto/in scadenza per tagliando/cinghia, che confronta il km con l'ultimo letto nello storico. Ora ogni lettura viene registrata automaticamente lì, rispettando la stessa coerenza cronologica già applicata all'inserimento manuale.
- Il completamento di un appuntamento in officina aveva una propria logica di rinnovo scadenze completamente separata da quella del form di modifica, mai coperta dalle guardie anti-duplicati introdotte in precedenza: non collegava mai la scadenza successiva a quella rinnovata (renews_deadline_id), e non riportava il km rilevato all'appuntamento su ministeriale/ossigeno (solo su tagliando/cinghia). Unificata con la stessa logica del form di modifica.

## [v1.2.5] - 2026-09-14

### Fixed

- Elenco scadenze: il dropdown "tipologia" era annidato dentro il box di ricerca e ne usciva schiacciato/con doppio bordo; ora è affiancato ad esso.
- Elenco scadenze: le intestazioni dei sotto-gruppi annidati (es. tipologia dentro veicolo) avevano lo stesso stile in grassetto di quelle di primo livello, facili da confondere con un nuovo gruppo. Ora hanno uno stile più leggero e distinto, e le intestazioni di primo livello hanno un bordo di stacco dalla riga precedente.

## [v1.2.4] - 2026-09-14

### Added

- Nuovo comando `php artisan deadlines:backfill-renewal-links [--vehicle=ID] [--apply]`: collega retroattivamente le scadenze periodiche esistenti (Revisione Ministeriale/Impianto Ossigeno/Tagliando) alla scadenza che rinnovano (`renews_deadline_id`), per dati creati prima che questo collegamento esistesse. Anteprima di default, `--apply` per applicare davvero, `--vehicle` per limitare a un veicolo.
- Elenco scadenze: filtro per tipologia (dropdown, accanto ai chip di stato già esistenti).
- Elenco scadenze: i raggruppamenti "Tipologia" e "Veicolo" ("Grp" in colonna) ora sono combinabili invece di escludersi a vicenda — es. veicolo poi tipologia, annidati.

### Fixed

- La ricerca in Scadenze e Guasti non trovava nulla cercando un veicolo per codice/targa, nonostante il placeholder lo promettesse esplicitamente: cercava solo nei campi propri (tipo/stato o descrizione/stato), mai sul veicolo collegato.
- Scheda veicolo, card "Guasti": i guasti aperti/in lavorazione ora sono sempre in cima alla lista, indipendentemente dalla data (prima erano ordinati solo per data, e uno aperto più vecchio poteva finire sotto uno chiuso più recente).

## [v1.2.3] - 2026-09-14

### Fixed

- Il badge guasti aperti nella pagina veicolo mostrava il conteggio due volte (es. "⚠ 3 3 guasto/i aperto/i").

## [v1.2.2] - 2026-09-14

### Fixed

- Il fix di v1.2.1 non copriva tutti i casi: modificare la più vecchia di due Revisioni Ministeriali già rinnovate in catena (es. per aggiungere solo il km) poteva ricreare la scadenza che la rinnova già, anche se esisteva. Aggiunta una seconda guardia indipendente: se una scadenza dello stesso tipo rinnova già quella in modifica (`renews_deadline_id`), non ne viene creata un'altra, a prescindere dalla data ricalcolata.

## [v1.2.1] - 2026-09-14

### Fixed

- Riaprire in modifica una scadenza periodica (Revisione Ministeriale/Impianto Ossigeno/Tagliando) già rinnovata e salvare di nuovo (es. per annotare solo il km) creava un duplicato della scadenza successiva già generata al momento del rinnovo, invece di lasciarla invariata.
- Marcare una scadenza come rinnovata dal form di modifica non allineava più la colonna `status` a `renewed` (restava sullo stato precedente), disallineata dal flag `is_renewed` e invisibile al calcolo automatico della prossima data.

## [v1.2.0] - 2026-09-14

### Security

- **Isolamento tra gruppi applicato in modo sistematico su tutta l'applicazione.** Fino a questa versione lo scoping per gruppo esisteva solo nelle liste principali del backoffice; l'accesso a un singolo record, l'API mobile, gli export, la cache e i comandi schedulati non lo applicavano affatto, permettendo — a seconda del punto — a un utente autenticato di vedere, modificare o ricevere via email dati di un gruppo diverso dal proprio conoscendo/indovinando un id.
  - **API mobile** (`Api\VehicleController/IssueController/DeadlineController/MaintenanceRecordController`): `show()`/`index()` non filtravano per gruppo.
  - **Pannello admin**: le Policies (view/update/delete) verificavano solo il ruolo, mai l'appartenenza al gruppo del record — introdotto `HasGroupScopedAccess`, applicato a 6 Policies; scoping aggiunto anche a 5 controller `index()`, export CSV, import CSV, azioni bulk sui chilometraggi.
  - **Dashboard**: quasi nessun widget era filtrato per gruppo e il risultato era cachato sotto un'unica chiave globale, condivisa da tutti i gruppi per 5 minuti.
  - **Export PDF veicolo**: nessun controllo di gruppo sulla rotta.
  - **Notifiche schedulate ed email di riepilogo** (`app:generate-notifications`, `app:send-summary-report`): girano come comandi da console, senza utente autenticato, quindi lo scoping basato su `Auth::user()` non si applicava affatto — un capo/sottocapo riceveva notifiche ed email (con allegato PDF) su scadenze, guasti, attrezzature e appuntamenti di ogni gruppo, non solo del proprio.
- Rientrare in un proprio gruppo con il codice invito poteva retrocedere silenziosamente un capo/sottocapo a membro semplice (comportamento di `syncWithoutDetaching` sul pivot ruolo).
- Il backup del database via comando/pulsante non verificava alcuna autorizzazione.

### Fixed

- Corrette diverse N+1 query nella generazione notifiche e nell'invio report.
- Colore icona veicolo incoerente, tipi nascosti nell'elenco scadenze, 404 nell'eliminazione da pagina di dettaglio.

### Added

- Scadenze "Revisione": data di rinnovo modificabile manualmente, con catena di auto-rinnovo.

### Removed

- `RegisteredUserController`, codice morto irraggiungibile (nessuna rotta di registrazione pubblica: gli account si creano solo su invito/dal backoffice).

### Docs

- README aggiornato (versione Laravel, conteggio test, endpoint API, nota sull'assenza di registrazione pubblica).

## [v1.1.0] - 2026-09-12

### Added

- **Restyle completo "Dashboard Pro"**: tutta l'interfaccia (dashboard, veicoli, scadenze, guasti, appuntamenti, fornitori, km, attrezzature, tipi veicolo/attrezzatura, gruppi, utenti, impostazioni, notifiche, registro attività, login/auth, profilo) è stata migrata da Bootstrap al nuovo design system Dashboard Pro: sidebar + topbar, tema chiaro/scuro con switch a 3 posizioni, sidebar mobile a scomparsa, breadcrumb, tabelle e form uniformati.
- Notifiche: impostazioni (`report_email`, frequenza, giorni di preavviso, toggle `notify_on_*`) rese personali per account invece che globali; i toggle sono ora letti realmente da `GenerateNotifications`/`SendSummaryReport`, riscritti per operare per-utente.
- Pagina "Utenti" rimossa (duplicava i membri del gruppo): la creazione di un account ora avviene direttamente dalla pagina del gruppo ("Crea nuovo utente").
- Profilo utente accessibile anche cliccando su nome/avatar in fondo alla sidebar.
- Login e pagine di autenticazione: nuovo layout dedicato senza sidebar admin, occhiello mostra/nascondi password su ogni campo password dell'app.
- Scadenze: possibilità di annotare il chilometraggio anche per le revisioni (ministeriale/ossigeno), campo facoltativo e indipendente dal calcolo automatico della data.
- Appuntamenti (manutenzioni): nuovo campo "Note" facoltativo.
- Registro attività: filtro/visualizzazione basati su `subject_type` invece del sempre uguale `log_name`; il dettaglio mostra ora un confronto prima/dopo leggibile invece del JSON grezzo.

### Fixed

- Aggiunti `lang/it/auth.php` e `lang/it/passwords.php`, assenti di default in Laravel 12: i messaggi di errore di login/reset password mostravano la chiave di traduzione grezza (es. "auth.failed") invece di un testo leggibile.
- `reset-password.blade.php` inviava il form alla route sbagliata (`password.update`, autenticata, invece di `password.store`, per il link via email): il reset password da email non poteva mai funzionare.
- `GroupController::update` (rinomina gruppo) non verificava che l'utente fosse capo: qualsiasi membro poteva rinominare il gruppo chiamando la route direttamente.
- `GroupController::updateRole` non impediva di rimuovere l'ultimo capo di un gruppo.
- Rimossa `auth/register.blade.php`, vista irraggiungibile (nessuna rotta di registrazione: gli account si creano solo su invito).

### Removed

- Sezione "Token API" nel profilo nascosta (nessun client la usa: l'app mobile ottiene il proprio token da `POST /api/login`); route/controller restano attivi per un uso futuro.

## [v1.0.0] - 2026-09-09

### Added

- **E1** — Rinnovo di tutte le scadenze per selezione (tagliando, cinghia, ministeriale, ossigeno, ferie): ogni rinnovo crea un nuovo record preservando lo storico.
- **E2** — La cinghia ora si rinnova per selezione (non più per `activity_type`) con chilometraggio obbligatorio, come i tagliandi.
- **E3** — Rilevamento conflitti: gli appuntamenti sovrapposti per lo stesso veicolo vengono rifiutati con messaggio dedicato.
- **E4** — Sezione guasti risolti nascosta quando non ci sono guasti risolti da collegare all'appuntamento.
- **E5** — Badge versione nell'header, alimentato da `config('app.version')`.

### Fixed

- **B1** — `syncStatusFromRules()` ora preserva lo stato delle scadenze marcate come rinnovate (`is_renewed = true`), aggiungendo un early return.
- **B2** — `getAutomaticStatusAttribute()` e `syncStatusFromRules()` ora restituiscono `STATUS_VALID` (e non `STATUS_RENEWED`) per scadenze future fuori dal periodo di warning.
- **B3** — Allineato il default di `warning_months` a **3** (come il controller) in entrambi i punti del Model (`getAutomaticStatusAttribute()` e `syncStatusFromRules()`).
- **B4** — Aggiunto accessor `getMileageAttribute()` su `Vehicle` per restituire l'ultimo chilometraggio registrato dal log.
- **B5** — `VehicleController::update()` ora gestisce il caricamento della carta di circolazione (mancava rispetto a `store()`).
- **B6** — Sostituito `type="number"` con `type="text" inputmode="numeric"` per `internal_code` in create ed edit, per evitare perdita di zeri iniziali.

### Refactoring

- **D1** — Estratta logica di sorting/grouping in trait `SortableAndGroupable`. Refactorati `DeadlineController`, `IssueController`, `MaintenanceRecordController` e relative view.
- **D2** — Estratta logica di rilevamento duplicati in trait `DetectsDuplicates`. Refactorati `IssueController`, `MaintenanceRecordController`, `ProviderController`.
- **D3** — Estratto calcolo estensione garanzia in trait `HandlesWarrantyExtension`. Refactorati `StoreVehicleRequest`, `UpdateVehicleRequest` e `VehicleController`.
- **D4** — Rimosso `resolveStatus()` dal `DeadlineController`. Ora lo stato viene calcolato da `syncStatusFromRules()` nel Model, eliminando la duplicazione di logica.

### Performance

- **M1** — `applySorting()` ora accetta mappa con colonne DB (orderBy diretto) o callable (sorting in memoria). Ordinamento DB per `status`, `event_date`, `appointment_date`. Refactorati `IssueController` e `MaintenanceRecordController`.
- **M2** — Aggiunta paginazione (20 per pagina) in VehicleController, ProviderController, EquipmentController, MileageLogController, VehicleTypeController, EquipmentTypeController. Aggiunto supporto `paginator` al componente `x-admin.index-table`.

### Migliorie

- **M3** — Aggiunta validazione `unique` su `serial_number` in `StoreEquipmentRequest` e `UpdateEquipmentRequest`.
- **M4** — Aggiunta validazione `unique` su `name` in `StoreProviderRequest` e `UpdateProviderRequest` + migration per rendere `name` unico nel DB.
- **M5** — Aggiunto SoftDeletes a Vehicle, Issue, MaintenanceRecord, Deadline. Creata migration unica `add_soft_deletes_to_related_tables`.
- **M6** — Aggiunta colonna `role` a users (default `worker`). Create 9 Policy con trait `HasRoleBasedAccess`. Aggiunto trait `AdminOnlyAccess` a tutti i 16 FormRequest. Registrate tutte le Policy in `AppServiceProvider`.
- **M7** — Aggiunta validazione `after_or_equal:immatricolation_date` su `warranty_expiration_date` in `StoreVehicleRequest` e `UpdateVehicleRequest`.
- **M8** — Aggiunta validazione `withValidator` su `mileage` in `StoreMileageLogRequest` e `UpdateMileageLogRequest`: il nuovo chilometraggio non può essere inferiore all'ultimo registrato per lo stesso veicolo.
- **M9** — Aggiunto script JavaScript per il theme toggle (chiaro/scuro) con salvataggio in localStorage.

### Feature

- **F1** — Implementata dashboard interattiva con statistiche, scadenze imminenti, guasti aperti, prossimi appuntamenti, equipaggiamento e veicoli da attenzionare. Supporto dark mode.
- **F2** — Implementato sistema di notifiche email: comando `SendSummaryReport`, Mailable `ReportMail`, scheduler configurabile (daily/weekly/monthly), model `NotificationSetting` con CRUD per impostare email destinatario, frequenza e giorni reminder.
- **F3** — Implementato export PDF scheda veicolo con DomPDF. Controller `PdfExportController`, view con anagrafica, scadenze, guasti, dotazioni, manutenzioni e storico. Bottone "Scarica PDF" nella show del veicolo. Aggiunti accessor `status_color` su Issue, Deadline, Equipment e `open_issues` su Vehicle.
- **F4** — Implementato audit log con `spatie/laravel-activitylog`. Tracciamento automatico di creazione, modifica ed eliminazione su Vehicle, Issue, MaintenanceRecord, Deadline, Equipment. Solo modifiche effettive (`logOnlyDirty`).
