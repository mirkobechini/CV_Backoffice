<?php

namespace App\Models;

use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use PragmaRX\Google2FA\Google2FA;

class User extends Authenticatable implements MustVerifyEmail
{
    private array $areaLevels = [];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            // Cifrati: il segreto TOTP e i codici di recupero sono
            // equivalenti a credenziali, non devono essere leggibili in
            // chiaro da un dump del database (vedi anche VerifyBackup).
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'is_superadmin' => 'boolean',
        ];
    }

    /**
     * True se l'utente è il proprietario della piattaforma (gestisce
     * licenze/gruppi di tutte le associazioni). Ortogonale ai ruoli di
     * gruppo (capo/sottocapo/member): un superadmin può anche essere capo
     * del proprio gruppo, le due cose non si escludono. Impostabile solo
     * da CLI (comando make:superadmin), mai da una rotta o un form.
     */
    public function isSuperadmin(): bool
    {
        return (bool) $this->is_superadmin;
    }

    /**
     * Nessuna licenza assegnata al gruppo attivo = feature consentita
     * (fail-open, vedi ADR §16): il blocco si applica solo quando esiste
     * una licenza che esplicitamente non la include.
     */
    public function canUseLicenseFeature(string $feature): bool
    {
        $license = $this->activeGroup()?->currentLicense();

        return ! $license || $license->hasFeature($feature);
    }

    /**
     * True se l'utente ha confermato l'attivazione del 2FA (un segreto
     * generato ma non ancora confermato con un codice non conta).
     */
    public function hasTwoFactorEnabled(): bool
    {
        return ! is_null($this->two_factor_confirmed_at);
    }

    /**
     * Genera un nuovo set di codici di recupero (8, uso singolo ciascuno),
     * sostituendo quelli esistenti. Usata sia alla prima conferma del 2FA
     * sia per una rigenerazione manuale.
     *
     * @return array<int, string> i codici in chiaro, da mostrare una sola
     *                            volta all'utente
     */
    public function generateRecoveryCodes(): array
    {
        $codes = Collection::times(8, fn () => Str::random(10).'-'.Str::random(10))->all();

        $this->two_factor_recovery_codes = $codes;
        $this->save();

        return $codes;
    }

    /**
     * Verifica e consuma un codice di recupero (uso singolo): se valido,
     * lo rimuove dalla lista e salva, per non poterlo riusare.
     */
    public function redeemRecoveryCode(string $code): bool
    {
        $codes = $this->two_factor_recovery_codes ?? [];
        $index = array_search($code, $codes, true);

        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $this->two_factor_recovery_codes = array_values($codes);
        $this->save();

        return true;
    }

    /**
     * Verifica un codice TOTP contro il segreto dell'utente, rifiutando un
     * codice già usato finché resta nella sua finestra di validità
     * (Google2FA::verifyKeyNewer() invece di verifyKey() — senza, lo stesso
     * codice a 6 cifre intercettato resterebbe riutilizzabile per
     * ~30-90 secondi dopo il primo uso legittimo, audit sicurezza SL3).
     * Condivisa tra login web (TwoFactorChallengeController) e API
     * (Api\AuthController), prima duplicata quasi identica tra i due.
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        // oldTimestamp=null farebbe tornare il booleano true invece del
        // contatore reale (comportamento di Google2FA quando non c'è nulla
        // da confrontare) — 0 al primo utilizzo in assoluto garantisce
        // sempre un contatore vero da salvare, senza mai rifiutare un primo
        // codice legittimo (ogni contatore reale è enormemente maggiore di 0).
        $matchedCounter = (new Google2FA)->verifyKeyNewer(
            $this->two_factor_secret,
            $code,
            $this->two_factor_last_used_counter ?? 0
        );

        if ($matchedCounter === false) {
            return false;
        }

        $this->forceFill(['two_factor_last_used_counter' => $matchedCounter])->save();

        return true;
    }

    /**
     * Disattiva il 2FA e rimuove tutti i dati collegati.
     */
    public function disableTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Gruppi a cui l'utente appartiene (con ruolo nel pivot).
     */
    public function groups()
    {
        return $this->belongsToMany(Group::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Il gruppo attivo dell'utente (il primo a cui è entrato).
     *
     * Query esplicitamente ordinata (audit sicurezza 2026-10-22): senza un
     * ORDER BY, "il primo a cui appartiene" non è deterministico — per un
     * utente in più gruppi (es. capo nel gruppo A, membro nel gruppo B
     * dopo essersi unito con un codice invito) quale dei due risultasse
     * "attivo" dipendeva dall'ordine di lettura del DB, non da una scelta
     * esplicita. Vedi anche isManager()/canManageData() sotto, che prima
     * di questo audit NON dipendevano affatto dal gruppo attivo.
     */
    private bool $activeGroupResolved = false;

    private ?Group $activeGroupCache = null;

    /**
     * Memoizzato sull'istanza: chiamato più volte nella stessa richiesta
     * (ogni scopeForCurrentUser()/policy di gruppo lo richiama da capo),
     * senza cache era una query SELECT separata ogni volta — su una pagina
     * con più controlli @can per riga, decine di query identiche solo per
     * ritrovare sempre lo stesso gruppo (segnalato da Mirko 2026-12-10,
     * lentezza diffusa nel caricamento delle pagine admin).
     */
    public function activeGroup(): ?Group
    {
        if (! $this->activeGroupResolved) {
            $this->activeGroupCache = $this->groups()->orderBy('group_user.id')->first();
            $this->activeGroupResolved = true;
        }

        return $this->activeGroupCache;
    }

    /**
     * Impostazioni di notifica personali dell'utente (report email,
     * frequenza, promemoria, tipi di evento da notificare).
     */
    public function notificationSettings()
    {
        return $this->hasMany(NotificationSetting::class);
    }

    /**
     * Legge una singola impostazione di notifica dell'utente, con un
     * valore di default se non è mai stata impostata.
     *
     * Usa la relazione (proprietà, non metodo) invece di una query diretta:
     * se il chiamante ha già fatto with('notificationSettings') su più
     * utenti (es. un comando schedulato che itera su tutti gli admin), le
     * chiamate successive per lo stesso utente non generano query
     * aggiuntive — altrimenti la relazione viene caricata una volta sola e
     * riusata per le chiamate successive con chiavi diverse sullo stesso
     * utente. Il cast booleano è già gestito da
     * NotificationSetting::getValueAttribute().
     */
    public function notificationSetting(string $key, mixed $default = null): mixed
    {
        $setting = $this->notificationSettings->firstWhere('key', $key);

        return $setting?->value ?? $default;
    }

    /**
     * @var array<int, string|null>
     */
    private array $roleInCache = [];

    /**
     * Il ruolo dell'utente in un determinato gruppo.
     *
     * Memoizzato per gruppo sull'istanza, stesso motivo di activeGroup()
     * qui sopra: isCapo()/isManager()/canManageData() lo richiamano tutti
     * passando lo stesso gruppo attivo, e sono a loro volta richiamati per
     * ogni @can di riga in una lista — senza cache, una query identica per
     * ciascuna di quelle chiamate.
     */
    public function roleIn(?Group $group): ?string
    {
        if (! $group) {
            return null;
        }

        if (! array_key_exists($group->id, $this->roleInCache)) {
            $membership = $this->groups()->where('groups.id', $group->id)->first();
            $this->roleInCache[$group->id] = $membership?->pivot->role;
        }

        return $this->roleInCache[$group->id];
    }

    /**
     * True se l'utente è capo nel gruppo attivo.
     *
     * Scoperto durante l'audit 2026-10-22: questo metodo (e isManager()/
     * canManageData() sotto) controllava il ruolo in QUALSIASI gruppo
     * dell'utente, non in quello attivo. Un utente capo nel gruppo A che
     * si univa anche al gruppo B come semplice membro (nessuna regola lo
     * impedisce, vedi GroupController::join()) restava "manager" anche
     * mentre operava nel contesto del gruppo B, con permessi di
     * modifica/cancellazione sui dati di un'associazione in cui aveva solo
     * un ruolo base. Ora scoperto esplicitamente sul gruppo attivo.
     */
    public function isCapo(): bool
    {
        return $this->roleIn($this->activeGroup()) === Group::ROLE_CAPO;
    }

    /**
     * True se l'utente è capo o sottocapo nel gruppo attivo.
     */
    public function isManager(): bool
    {
        return in_array($this->roleIn($this->activeGroup()), [Group::ROLE_CAPO, Group::ROLE_SOTTOCAPO], true);
    }

    /** Livello di permesso nel gruppo attivo (vedi App\Support\Permissions). */
    public function level(string $area): string
    {
        $group = $this->activeGroup();
        $role = $group ? $this->roleIn($group) : null;

        if (! $role) {
            return Permissions::NONE;
        }
        if ($role === Group::ROLE_CAPO) {
            return $area === 'statistics' ? Permissions::VIEW : Permissions::EDIT;
        }

        $this->areaLevels[$group->id] ??= RolePermission::where('group_id', $group->id)
            ->where('role', $role)
            ->pluck('level', 'area')
            ->all();

        return $this->areaLevels[$group->id][$area] ?? Permissions::default($role, $area);
    }

    public function canView(string $area): bool
    {
        return in_array($this->level($area), [Permissions::VIEW, Permissions::EDIT], true);
    }

    public function canEdit(string $area): bool
    {
        return $this->level($area) === Permissions::EDIT;
    }

    public function isLimited(string $area): bool
    {
        return $this->level($area) === Permissions::LIMITED;
    }

    /**
     * True se l'utente può modificare i dati della pagina corrente: nelle
     * rotte di un'area vale il permesso di quell'area, altrove il ruolo
     * (capo/sottocapo).
     */
    public function canManageData(): bool
    {
        $area = Permissions::routeArea(request());

        return $area ? $this->canEdit($area) : $this->isManager();
    }
}
