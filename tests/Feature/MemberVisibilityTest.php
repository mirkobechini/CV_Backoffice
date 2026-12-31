<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Equipment;
use App\Models\EquipmentIssue;
use App\Models\EquipmentType;
use App\Models\Group;
use App\Models\Issue;
use App\Models\RolePermission;
use App\Models\Tire;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Con i permessi di default un membro vede solo veicoli, guasti e
 * attrezzature in forma ridotta (vedi App\Support\Permissions).
 */
class MemberVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function capo(): User
    {
        return User::factory()->withRole('admin')->create();
    }

    private function member(): User
    {
        return User::factory()->withRole('worker')->create();
    }

    private function defaultGroup(): Group
    {
        return Group::firstOrCreate(['name' => 'Associazione di default'], ['invite_code' => Group::generateInviteCode()]);
    }

    private function grant(string $area, string $level): void
    {
        RolePermission::create([
            'group_id' => $this->defaultGroup()->id, 'role' => Group::ROLE_MEMBER, 'area' => $area, 'level' => $level,
        ]);
    }

    private function vehicle(): Vehicle
    {
        $group = Group::firstOrCreate(
            ['name' => 'Associazione di default'],
            ['invite_code' => Group::generateInviteCode()]
        );
        $brand = Brand::create(['name' => 'Fiat']);
        $carModel = CarModel::create(['name' => 'Ducato', 'brand_id' => $brand->id]);
        $vehicleType = VehicleType::create(['name' => 'Ambulanza', 'needs_oxygen_check' => true]);

        return Vehicle::create([
            'license_plate' => 'AB123CD',
            'internal_code' => '0001',
            'vehicle_type_id' => $vehicleType->id,
            'brand_id' => $brand->id,
            'car_model_id' => $carModel->id,
            'fuel_type' => 'diesel',
            'immatricolation_date' => '2024-01-01',
            'group_id' => $group->id,
        ]);
    }

    public function test_member_sidebar_hides_management_sections(): void
    {
        // La sidebar è un partial condiviso incluso in ogni pagina admin:
        // usiamo Veicoli invece della dashboard, che ha anche riquadri
        // KPI propri con link verso /admin/issues, /admin/deadlines ecc.
        // indipendenti dalla sidebar e non toccati da questo fix.
        $capo = $this->capo();
        $member = $this->member();
        $this->vehicle();

        $capoSidebar = $this->extractSidebar($this->actingAs($capo)->get(route('admin.vehicles.index'))->getContent());
        $memberSidebar = $this->extractSidebar($this->actingAs($member)->get(route('admin.vehicles.index'))->getContent());

        foreach (['admin.deadlines.index', 'admin.settings.index', 'admin.activity-log.index', 'admin.providers.index', 'admin.mileage-logs.index', 'admin.vehicle-types.index', 'admin.equipment-types.index', 'admin.fuel-logs.index', 'admin.tires.index', 'admin.documents.index', 'admin.equipment-issues.index', 'admin.maintenance-records.index', 'admin.permissions.index'] as $route) {
            $url = route($route);
            $this->assertStringContainsString($url, $capoSidebar, "il capo dovrebbe vedere {$route} in sidebar");
            $this->assertStringNotContainsString($url, $memberSidebar, "il membro non dovrebbe vedere {$route} in sidebar");
        }

        foreach (['admin.vehicles.index', 'admin.issues.index', 'admin.equipments.index', 'admin.groups.index', 'admin.notifications.edit'] as $route) {
            $url = route($route);
            $this->assertStringContainsString($url, $memberSidebar, "il membro dovrebbe vedere {$route} in sidebar");
        }
    }

    public function test_member_does_not_see_dashboard_kpi_tiles_linking_to_hidden_pages(): void
    {
        // Linkavano a pagine ormai fuori dal menu del membro (Guasti,
        // Scadenze, Appuntamenti/officina), restando un punto cieco
        // incoerente — segnalato da Mirko 2026-11-28.
        $capo = $this->capo();
        $member = $this->member();

        $capoKpiRow = $this->extractBetween($this->actingAs($capo)->get(route('dashboard'))->getContent(), '<div class="dash-kpis', '<div class="dash-columns">');
        $memberKpiRow = $this->extractBetween($this->actingAs($member)->get(route('dashboard'))->getContent(), '<div class="dash-kpis', '<div class="dash-columns">');

        foreach (['Scadenze imminenti', 'Scadenze scadute', 'In officina', 'Premio assicurativo annuo', 'Attrez. in scadenza'] as $label) {
            $this->assertStringContainsString($label, $capoKpiRow);
            $this->assertStringNotContainsString($label, $memberKpiRow);
        }

        $this->assertStringContainsString('Veicoli totali', $memberKpiRow);
        $this->assertStringContainsString('Guasti aperti', $memberKpiRow);
    }

    public function test_member_does_not_see_dashboard_cards_outside_vehicles_and_equipment(): void
    {
        $capo = $this->capo();
        $member = $this->member();

        $capoContent = $this->actingAs($capo)->get(route('dashboard'))->getContent();
        $memberContent = $this->actingAs($member)->get(route('dashboard'))->getContent();

        // Scadenze imminenti/scadute si renderizzano sempre (anche vuote);
        // in officina/cambio gomme/lavaggi solo con dati non vuoti, non
        // creati qui — per il membro restano comunque assenti a priori,
        // indipendentemente dai dati, perché la card è dietro @if($isManager).
        foreach (['Scadenze imminenti', 'Scadenze scadute e non rinnovate'] as $cardTitle) {
            $this->assertStringContainsString($cardTitle, $capoContent);
        }
        foreach (['Scadenze imminenti', 'Scadenze scadute e non rinnovate', 'Veicoli in officina', 'Cambio gomme stagionale', 'Lavaggi del mese'] as $cardTitle) {
            $this->assertStringNotContainsString($cardTitle, $memberContent);
        }

        foreach (['Guasti aperti', 'Guasti attrezzature aperti'] as $cardTitle) {
            $this->assertStringContainsString($cardTitle, $memberContent);
        }
    }

    private function extractBetween(string $html, string $startMarker, string $endMarker): string
    {
        $start = strpos($html, $startMarker);
        $end = strpos($html, $endMarker, $start);

        return substr($html, $start, $end - $start);
    }

    private function extractSidebar(string $html): string
    {
        $start = strpos($html, '<aside class="sidebar-dp">');
        $end = strpos($html, '</aside>', $start);

        return substr($html, $start, $end - $start);
    }

    public function test_member_sees_only_open_issues_on_vehicle_show_page(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $vehicle = $this->vehicle();
        Issue::create(['vehicle_id' => $vehicle->id, 'description' => 'Guasto aperto XYZ', 'status' => 'open']);
        Issue::create(['vehicle_id' => $vehicle->id, 'description' => 'Guasto chiuso XYZ', 'status' => 'closed']);

        $capoResponse = $this->actingAs($capo)->get(route('admin.vehicles.show', $vehicle));
        $memberResponse = $this->actingAs($member)->get(route('admin.vehicles.show', $vehicle));

        $capoResponse->assertSee('Guasto aperto XYZ');
        $capoResponse->assertSee('Guasto chiuso XYZ');
        $memberResponse->assertSee('Guasto aperto XYZ');
        $memberResponse->assertDontSee('Guasto chiuso XYZ');
    }

    public function test_member_sees_only_mounted_tires_on_vehicle_show_page(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $vehicle = $this->vehicle();
        $this->grant('vehicles', 'view');
        $this->grant('tires', 'view');
        Tire::create(['vehicle_id' => $vehicle->id, 'status' => 'mounted', 'season' => 'winter', 'position' => 'front', 'brand' => 'MontataXYZ']);
        Tire::create(['vehicle_id' => $vehicle->id, 'status' => 'stored', 'season' => 'summer', 'position' => 'front', 'brand' => 'MagazzinoXYZ']);

        $capoResponse = $this->actingAs($capo)->get(route('admin.vehicles.show', $vehicle));
        $memberResponse = $this->actingAs($member)->get(route('admin.vehicles.show', $vehicle));

        $capoResponse->assertSee('MontataXYZ');
        $capoResponse->assertSee('MagazzinoXYZ');
        $memberResponse->assertSee('MontataXYZ');
        $memberResponse->assertDontSee('MagazzinoXYZ');
    }

    public function test_member_does_not_see_scadenze_or_storico_tabs_on_vehicle_show_page(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $vehicle = $this->vehicle();

        $capoResponse = $this->actingAs($capo)->get(route('admin.vehicles.show', $vehicle));
        $memberResponse = $this->actingAs($member)->get(route('admin.vehicles.show', $vehicle));

        $capoResponse->assertSee('veh-tab-scadenze-btn', false);
        $capoResponse->assertSee('veh-tab-storico-btn', false);
        $memberResponse->assertDontSee('veh-tab-scadenze-btn', false);
        $memberResponse->assertDontSee('veh-tab-storico-btn', false);
    }

    public function test_member_does_not_see_closed_equipment_issues_even_with_explicit_status_filter(): void
    {
        $capo = $this->capo();
        $member = $this->member();
        $this->grant('equipment', 'view');
        $equipmentType = EquipmentType::create(['name' => 'Defibrillatore']);
        $equipment = Equipment::create(['equipment_type_id' => $equipmentType->id, 'name' => 'Defibrillatore 1']);
        EquipmentIssue::create(['equipment_id' => $equipment->id, 'description' => 'Guasto aperto ABC', 'status' => 'open', 'event_date' => now()]);
        EquipmentIssue::create(['equipment_id' => $equipment->id, 'description' => 'Guasto chiuso ABC', 'status' => 'closed', 'event_date' => now()]);

        $capoResponse = $this->actingAs($capo)->get(route('admin.equipment-issues.index', ['status_filter' => 'all']));
        $memberResponse = $this->actingAs($member)->get(route('admin.equipment-issues.index', ['status_filter' => 'all']));

        $capoResponse->assertSee('Guasto aperto ABC');
        $capoResponse->assertSee('Guasto chiuso ABC');
        $memberResponse->assertSee('Guasto aperto ABC');
        $memberResponse->assertDontSee('Guasto chiuso ABC');

        // Anche forzando esplicitamente status_filter=closed, non deve vederli.
        $memberClosedAttempt = $this->actingAs($member)->get(route('admin.equipment-issues.index', ['status_filter' => 'closed']));
        $memberClosedAttempt->assertDontSee('Guasto chiuso ABC');
    }
}
