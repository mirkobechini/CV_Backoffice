<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use App\Services\AccountMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creazione di un nuovo account utente, aggiunto direttamente a un gruppo.
 *
 * La gestione dei membri già esistenti (ruoli, rimozione) vive interamente
 * nella pagina del gruppo (GroupController); qui resta solo la creazione di
 * un account nuovo, alternativa all'invito via codice/email quando la
 * persona non può registrarsi da sola.
 */
class UserController extends Controller
{
    /**
     * Mostra il form per creare un utente e aggiungerlo al gruppo indicato.
     */
    public function create(Group $group)
    {
        $this->authorize('manageInvites', $group);

        return view('admin.users.create', compact('group'));
    }

    /**
     * Crea un nuovo utente e lo aggiunge al gruppo indicato.
     */
    public function store(Request $request, Group $group, AccountMailer $accountMailer)
    {
        $this->authorize('manageInvites', $group);

        if (! $group->canAddUser()) {
            return back()->withErrors([
                'license' => 'Hai raggiunto il limite di utenti della tua licenza. Contatta l\'amministratore per aumentarlo.',
            ])->withInput();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:capo,sottocapo,member'],
        ]);

        // Un sottocapo con permesso di gestire inviti non può comunque
        // creare un nuovo capo: solo il capo stesso può farlo.
        if ($data['role'] === Group::ROLE_CAPO && auth()->user()->roleIn($group) !== Group::ROLE_CAPO) {
            abort(403, 'Solo il capo può creare un altro capo.');
        }

        // Password casuale e inutilizzabile: chi crea l'account non deve
        // conoscerla. Il nuovo utente la imposta da solo dal link che
        // riceve via email (stessa notifica del "password dimenticata",
        // vedi AppServiceProvider::boot()).
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(Str::random(40)),
        ]);

        $group->addUser($user, $data['role']);

        $passwordLinkSent = $accountMailer->sendPasswordSetupLink($user);
        // Inviata subito, non al primo tentativo di accesso bloccato dal
        // middleware 'verified': il nuovo utente la trova già pronta
        // insieme a quella per impostare la password.
        $accountMailer->sendEmailVerification($user);

        // L'utente è comunque creato: un'email non partita (SMTP/Resend
        // irraggiungibile) non deve risultare in un 500 che nasconde che
        // l'account esiste già, ma va segnalato chiaramente — altrimenti
        // resta un account senza modo di accedere e nessuno se ne accorge.
        $status = $passwordLinkSent
            ? 'Utente creato con successo. Gli è stata inviata un\'email per impostare la password.'
            : 'Utente creato, ma l\'invio dell\'email per impostare la password è fallito. Usa "Password dimenticata" dalla pagina di login per reinviarla, o riprova più tardi.';

        return redirect()->route('admin.groups.show', $group)->with('status', $status);
    }

    /**
     * Elimina definitivamente l'account di un membro/sottocapo del gruppo.
     *
     * Complemento di GroupController::removeMember(), che si rifiuta di
     * rimuovere un utente dal suo unico gruppo (ogni utente reale deve
     * appartenere ad almeno un gruppo, vedi audit sicurezza 2026-10-09) e
     * suggeriva "elimina l'account invece" senza che quella funzione
     * esistesse mai (segnalato da Mirko 2026-11-28). Per lo stesso motivo
     * qui vale il contrario: solo se questo è il SUO UNICO gruppo, per non
     * cancellare anche la sua appartenenza ad altri gruppi che non
     * riguardano chi esegue l'azione — se ne ha altri, va prima rimosso da
     * questo con removeMember().
     */
    public function destroy(Group $group, User $user)
    {
        $this->authorize('deleteUser', $group);

        if (! $user->roleIn($group)) {
            abort(404, 'Utente non trovato in questo gruppo.');
        }

        if ($user->roleIn($group) === Group::ROLE_CAPO) {
            abort(403, 'Non puoi eliminare il capo del gruppo.');
        }

        if ($user->groups()->count() > 1) {
            abort(403, 'Questo utente appartiene anche ad altri gruppi: rimuovilo prima da questo gruppo invece di eliminare l\'intero account.');
        }

        $user->delete();

        return redirect()->route('admin.groups.show', $group)->with('status', 'Account eliminato definitivamente.');
    }
}
