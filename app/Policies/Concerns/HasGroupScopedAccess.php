<?php

namespace App\Policies\Concerns;

use App\Models\User;
use App\Support\Permissions;

/**
 * Come HasRoleBasedAccess (capo/sottocapo gestiscono, i membri solo
 * vedono), ma per i modelli legati a un veicolo (o il veicolo stesso):
 * verifica anche che il record appartenga al gruppo attivo dell'utente.
 *
 * Senza questo controllo, l'isolamento tra gruppi esisteva solo a livello
 * di query nelle liste/tendine (Vehicle::forCurrentUser()), mai
 * nell'autorizzazione sul singolo record: un utente autenticato in un
 * gruppo poteva vedere, e se capo/sottocapo modificare o eliminare, i dati
 * di qualsiasi altro gruppo semplicemente conoscendone l'id.
 *
 * Non si può decidere nel before(): prima approvava sempre chi può gestire
 * i dati (canManageData()) a prescindere dal modello, che è proprio la
 * falla da chiudere. before() qui interviene solo per "create", l'unica
 * abilità senza un record esistente da verificare.
 */
trait HasGroupScopedAccess
{
    public function before(User $user, string $ability): ?bool
    {
        if ($ability === 'create') {
            return $this->edits($user) ?: null;
        }

        return null;
    }

    private function edits(User $user): bool
    {
        return $user->canEdit(Permissions::forPolicy(static::class));
    }

    public function viewAny(User $user): bool
    {
        return true; // le liste sono già filtrate per gruppo dalle query dei controller
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $this->belongsToUserGroup($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->edits($user);
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $this->edits($user) && $this->belongsToUserGroup($user, $model);
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $this->edits($user) && $this->belongsToUserGroup($user, $model);
    }

    public function restore(User $user, mixed $model = null): bool
    {
        return $this->delete($user, $model);
    }

    public function forceDelete(User $user, mixed $model = null): bool
    {
        return $this->delete($user, $model);
    }

    /**
     * Stessa regola di Vehicle::scopeForGroup(): un utente senza gruppo
     * attivo non ha accesso (vedi sotto), un utente con un gruppo attivo può
     * accedere solo ai record il cui gruppo (diretto, o tramite il veicolo
     * collegato) corrisponde. Un record senza veicolo collegato e senza una
     * colonna group_id propria (es. un'attrezzatura non ancora assegnata)
     * non appartiene a nessun gruppo specifico e resta visibile a tutti,
     * coerentemente con come i controller filtrano le rispettive liste.
     */
    protected function belongsToUserGroup(User $user, mixed $model): bool
    {
        // Un'autorizzazione "di classe" (es. authorize('delete',
        // MileageLog::class) per un'azione collettiva/di massa) non ha
        // un'istanza specifica da verificare: Laravel in questo caso invoca
        // il metodo della policy con il solo $user (né istanza né stringa
        // di classe come secondo argomento, da cui il default null sopra).
        // Il controllo di gruppo sui singoli record coinvolti resta
        // responsabilità del controller.
        if ($model === null || is_string($model)) {
            return true;
        }

        $groupId = $user->activeGroup()?->id;

        // Nessun gruppo attivo = nessun accesso, non accesso illimitato:
        // ogni utente reale appartiene sempre ad almeno un gruppo (creato
        // già agganciato); null qui è uno stato anomalo (es. rimosso dal
        // suo unico gruppo), non un segnale di "utente senza restrizioni".
        // Prima del fix (audit sicurezza 2026-10-09) restituiva true,
        // concedendo a quell'utente accesso a qualunque record di
        // qualunque gruppo.
        if (! $groupId) {
            return false;
        }

        // Un modello con una colonna group_id propria (Vehicle, e ora
        // FleetDevice/FuelCard) la verifica direttamente, invece di
        // dedurla da un veicolo collegato che potrebbe non esserci
        // (dispositivo non assegnato, tessera jolly): a differenza di
        // Equipment, queste risorse appartengono comunque a UN gruppo
        // preciso anche senza veicolo, e non vanno rese visibili ad altri
        // gruppi solo perché momentaneamente non assegnate.
        if (isset($model->group_id)) {
            return $model->group_id === $groupId;
        }

        $vehicle = $model->vehicle;

        if ($vehicle) {
            return $vehicle->group_id === $groupId;
        }

        // "Nessun veicolo" può significare due cose diverse per un modello
        // che coinvolge più attrezzature insieme
        // (EquipmentMaintenanceRecord): nessuna attrezzatura assegnata
        // (nessun gruppo coinvolto, visibile a tutti, voluto) oppure
        // attrezzature di PIÙ gruppi reali diversi (ambiguo per
        // getVehicleAttribute(), che torna null anche in questo caso, ma
        // qui l'accesso NON deve diventare universale) — audit sicurezza
        // 2026-11-25 (A2). I modelli che possono finire in questo secondo
        // caso espongono involvedGroupIds(); gli altri (es. EquipmentIssue,
        // una sola attrezzatura = ambiguità impossibile) restano permissivi
        // come prima.
        if (method_exists($model, 'involvedGroupIds')) {
            $involvedGroupIds = $model->involvedGroupIds();

            return $involvedGroupIds->isEmpty() || $involvedGroupIds->contains($groupId);
        }

        return true;
    }
}
