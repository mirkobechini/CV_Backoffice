<?php

namespace Tests\Unit;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserGroupScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_permissions_follow_the_active_group_not_any_group(): void
    {
        // Audit sicurezza 2026-10-22 (SH1): un utente capo nel gruppo A che
        // si unisce anche al gruppo B come membro base non deve ereditare
        // i permessi di gestione dati mentre opera nel gruppo B.
        $groupA = Group::create(['name' => 'Gruppo A', 'invite_code' => 'AAAA1111']);
        $groupB = Group::create(['name' => 'Gruppo B', 'invite_code' => 'BBBB2222']);

        $user = User::factory()->create();
        $groupA->addUser($user, Group::ROLE_CAPO);
        $groupB->addUser($user, Group::ROLE_MEMBER);

        $this->assertTrue($user->activeGroup()->is($groupA));
        $this->assertTrue($user->isCapo());
        $this->assertTrue($user->isManager());
        $this->assertTrue($user->canManageData());
    }

    public function test_active_group_is_deterministically_the_first_joined(): void
    {
        $groupA = Group::create(['name' => 'Gruppo A', 'invite_code' => 'CCCC3333']);
        $groupB = Group::create(['name' => 'Gruppo B', 'invite_code' => 'DDDD4444']);

        $user = User::factory()->create();
        $groupA->addUser($user, Group::ROLE_MEMBER);
        $groupB->addUser($user, Group::ROLE_CAPO);

        // Entrato prima in A (come membro): A resta il gruppo attivo anche
        // se il ruolo "forte" è in B, e i permessi seguono A, non B.
        $this->assertTrue($user->activeGroup()->is($groupA));
        $this->assertFalse($user->isCapo());
        $this->assertFalse($user->canManageData());
    }

    /**
     * Una pagina con più controlli @can di riga richiama activeGroup()/
     * roleIn() decine di volte sulla stessa istanza User nel corso di
     * un'unica richiesta: senza memoizzazione, ciascuna chiamata era una
     * query separata (segnalato da Mirko 2026-12-10, lentezza diffusa
     * nelle pagine admin).
     */
    public function test_active_group_and_role_in_are_memoized_per_instance(): void
    {
        $group = Group::create(['name' => 'Gruppo A', 'invite_code' => 'EEEE5555']);
        $user = User::factory()->create();
        $group->addUser($user, Group::ROLE_CAPO);

        DB::enableQueryLog();

        for ($i = 0; $i < 5; $i++) {
            $user->activeGroup();
            $user->isCapo();
            $user->isManager();
            $user->canManageData();
        }

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Una sola query per activeGroup() e una per roleIn(), indipendentemente
        // da quante volte vengono richiamati sopra.
        $this->assertSame(2, $queryCount);
    }
}
