<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AppointmentPresetController;
use App\Http\Controllers\Admin\DeadlineController;
use App\Http\Controllers\Admin\DocumentStatusController;
use App\Http\Controllers\Admin\EquipmentCollaudoController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\EquipmentIssueController;
use App\Http\Controllers\Admin\EquipmentMaintenanceRecordController;
use App\Http\Controllers\Admin\EquipmentTypeController;
use App\Http\Controllers\Admin\FleetDeviceController;
use App\Http\Controllers\Admin\FuelCardController;
use App\Http\Controllers\Admin\FuelLogController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\IssueController;
use App\Http\Controllers\Admin\IssuePartBackfillController;
use App\Http\Controllers\Admin\IssueSparePartController;
use App\Http\Controllers\Admin\MaintenanceCalendarController;
use App\Http\Controllers\Admin\MaintenanceRecordController;
use App\Http\Controllers\Admin\MileageLogController;
use App\Http\Controllers\Admin\NotificationSettingController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\RecurringTaskController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\TireController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\VehicleScanController;
use App\Http\Controllers\Admin\VehicleTypeController;
use App\Http\Controllers\CsvExportController;
use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PdfExportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicFleetStatusController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\DiscountCodeController;
use App\Http\Controllers\Superadmin\GroupController as SuperadminGroupController;
use App\Http\Controllers\Superadmin\LicenseController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\TwoFactorAuthenticationController;
use App\Http\Middleware\EnforceAreaPermission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('welcome');

Route::view('/privacy', 'privacy')->name('privacy');

Route::get('/status/{token}', [PublicFleetStatusController::class, 'show'])
    ->middleware('throttle:public-fleet-status')
    ->name('public.fleet-status');

// Webhook del bot Telegram (vedi TelegramWebhookController): nessuna auth,
// l'identità della richiesta è verificata internamente via header segreto.
Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->middleware('throttle:telegram-webhook')
    ->name('telegram.webhook');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// 'verified' qui (non solo 'auth'): senza, un utente che ha impostato la
// password dal link di reset ma non ha mai cliccato il link di verifica
// email separato poteva comunque attivare il 2FA da /profile, saltando
// la verifica dell'indirizzo prima ancora di proteggere l'account con un
// secondo fattore.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Gestione token API
    Route::post('/profile/tokens', [ProfileController::class, 'createToken'])->name('profile.tokens.create');
    Route::delete('/profile/tokens/{token}', [ProfileController::class, 'revokeToken'])->name('profile.tokens.revoke');

    // Export dati personali (GDPR)
    Route::get('/profile/export', [ProfileController::class, 'exportData'])->name('profile.export');

    // Autenticazione a due fattori (opzionale, vedi TwoFactorAuthenticationController)
    Route::post('/profile/two-factor', [TwoFactorAuthenticationController::class, 'store'])->name('two-factor.store');
    Route::post('/profile/two-factor/confirm', [TwoFactorAuthenticationController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/profile/two-factor', [TwoFactorAuthenticationController::class, 'destroy'])->name('two-factor.destroy');
    Route::post('/profile/two-factor/recovery-codes', [TwoFactorAuthenticationController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery-codes');

    // Notifiche in-app (ogni utente vede le proprie)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
});

Route::middleware(['auth', 'verified', 'throttle:admin-mutations', EnforceAreaPermission::class])
    ->name('admin.')
    ->prefix('admin')
    ->group(function () {
        Route::resource('vehicles', VehicleController::class);
        Route::resource('providers', ProviderController::class);
        Route::get('issues/backfill-parts', [IssuePartBackfillController::class, 'index'])
            ->name('issues.backfill-parts.index');
        Route::post('issues/backfill-parts/suggest', [IssuePartBackfillController::class, 'suggest'])
            ->name('issues.backfill-parts.suggest');
        Route::post('issues/backfill-parts', [IssuePartBackfillController::class, 'store'])
            ->name('issues.backfill-parts.store');
        Route::resource('issues', IssueController::class);
        Route::post('issues/{issue}/spare-parts', [IssueSparePartController::class, 'store'])
            ->name('issues.spare-parts.store');
        Route::patch('issues/{issue}/spare-parts/{sparePart}', [IssueSparePartController::class, 'update'])
            ->name('issues.spare-parts.update');
        Route::delete('issues/{issue}/spare-parts/{sparePart}', [IssueSparePartController::class, 'destroy'])
            ->name('issues.spare-parts.destroy');
        Route::get('deadlines/insurances', [DeadlineController::class, 'insurances'])
            ->name('deadlines.insurances');
        Route::get('documents', [DocumentStatusController::class, 'index'])
            ->name('documents.index');
        Route::get('documents/export/pdf', [DocumentStatusController::class, 'exportPdf'])
            ->name('documents.export-pdf');
        Route::get('documents/export/csv', [DocumentStatusController::class, 'exportCsv'])
            ->name('documents.export-csv');
        Route::get('statistics', [StatisticsController::class, 'index'])
            ->name('statistics.index');
        Route::resource('deadlines', DeadlineController::class);
        Route::patch('deadlines/{deadline}/renew', [DeadlineController::class, 'renew'])
            ->name('deadlines.renew');
        Route::resource('equipments', EquipmentController::class);
        Route::post('equipments/{equipment}/record-revision', [EquipmentCollaudoController::class, 'recordRevision'])
            ->name('equipments.record-revision');
        Route::post('equipments/bulk-record-revision', [EquipmentCollaudoController::class, 'bulkRecordRevision'])
            ->name('equipments.bulk-record-revision');
        Route::resource('equipment-issues', EquipmentIssueController::class)
            ->parameters(['equipment-issues' => 'equipmentIssue']);
        Route::resource('equipment-maintenance-records', EquipmentMaintenanceRecordController::class)
            ->parameters(['equipment-maintenance-records' => 'equipmentMaintenanceRecord']);
        Route::patch('equipment-maintenance-records/{equipmentMaintenanceRecord}/complete', [EquipmentMaintenanceRecordController::class, 'complete'])
            ->name('equipment-maintenance-records.complete');
        // Prima della resource route: "tires/{tire}" (PATCH) altrimenti
        // intercetterebbe "tires/bulk-update" risolvendo {tire} come
        // "bulk-update" e fallendo il model binding.
        Route::patch('tires/bulk-update', [TireController::class, 'bulkUpdate'])
            ->name('tires.bulk-update');
        Route::resource('tires', TireController::class);
        Route::post('tires/{tire}/record-change', [TireController::class, 'recordChange'])
            ->name('tires.record-change');

        // Gestione gruppi
        Route::post('groups/join', [GroupController::class, 'join'])->name('groups.join');
        Route::post('groups/{group}/invite', [GroupController::class, 'invite'])->name('groups.invite');
        Route::patch('groups/{group}/invite-code', [GroupController::class, 'regenerateInviteCode'])->name('groups.invite-code');
        Route::patch('groups/{group}/invite-permission', [GroupController::class, 'updateInvitePermission'])->name('groups.invite-permission.update');
        Route::patch('groups/{group}/public-status-token', [GroupController::class, 'generatePublicStatusToken'])->name('groups.public-status-token.generate');
        Route::delete('groups/{group}/public-status-token', [GroupController::class, 'revokePublicStatusToken'])->name('groups.public-status-token.revoke');
        Route::patch('groups/{group}/tire-season', [GroupController::class, 'updateTireSeason'])->name('groups.tire-season.update');
        Route::patch('groups/{group}/role/{user}', [GroupController::class, 'updateRole'])->name('groups.role');
        Route::delete('groups/{group}/member/{user}', [GroupController::class, 'removeMember'])->name('groups.remove-member');
        // Creazione di un account utente direttamente in un gruppo (in
        // alternativa all'invito via codice/email); la gestione dei membri
        // già esistenti vive interamente nella pagina del gruppo.
        Route::get('groups/{group}/users/create', [UserController::class, 'create'])->name('groups.users.create');
        Route::post('groups/{group}/users', [UserController::class, 'store'])->name('groups.users.store');
        Route::delete('groups/{group}/users/{user}', [UserController::class, 'destroy'])->name('groups.users.destroy');
        // Niente create/store/destroy qui: un gruppo si crea o si elimina
        // solo da /superadmin (vedi ADR §16), altrimenti il sistema di
        // licenze è bypassabile da chiunque abbia un account.
        Route::resource('groups', GroupController::class)->only(['index', 'show', 'update']);
        Route::get('mileage-logs/pivot', [MileageLogController::class, 'pivot'])
            ->name('mileage-logs.pivot');
        Route::post('mileage-logs/pivot/save', [MileageLogController::class, 'pivotSave'])
            ->name('mileage-logs.pivot-save');
        Route::get('mileage-logs/bulk/create', [MileageLogController::class, 'bulkCreate'])
            ->name('mileage-logs.bulk');
        Route::post('mileage-logs/bulk/store', [MileageLogController::class, 'bulkStore'])
            ->name('mileage-logs.bulk-store');
        Route::resource('mileage-logs', MileageLogController::class)
            ->parameters(['mileage-logs' => 'mileageLog']);
        Route::delete('mileage-logs/bulk/delete', [MileageLogController::class, 'bulkDelete'])
            ->name('mileage-logs.bulk-delete');
        Route::resource('fuel-logs', FuelLogController::class)
            ->parameters(['fuel-logs' => 'fuelLog']);
        Route::post('fleet-devices/{fleetDevice}/reassign', [FleetDeviceController::class, 'reassign'])
            ->name('fleet-devices.reassign');
        Route::patch('fleet-devices/{fleetDevice}/unassign', [FleetDeviceController::class, 'unassign'])
            ->name('fleet-devices.unassign');
        Route::resource('fleet-devices', FleetDeviceController::class)
            ->parameters(['fleet-devices' => 'fleetDevice']);
        Route::resource('fuel-cards', FuelCardController::class)
            ->parameters(['fuel-cards' => 'fuelCard']);

        // Route statiche PRIMA del resource: altrimenti {maintenanceRecord}
        // catturerebbe /calendar e /events come parametro (404).
        Route::get('maintenance-records/calendar', [MaintenanceCalendarController::class, 'index'])
            ->name('maintenance-records.calendar');
        Route::get('maintenance-records/events', [MaintenanceCalendarController::class, 'events'])
            ->name('maintenance-records.events');
        Route::get('maintenance-records/lavaggi', [MaintenanceRecordController::class, 'carWashes'])
            ->name('maintenance-records.car-washes');

        Route::resource('maintenance-records', MaintenanceRecordController::class)
            ->parameters(['maintenance-records' => 'maintenanceRecord']);
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::put('permissions', [PermissionController::class, 'update'])->name('permissions.update');
        Route::get('recurring-tasks', [RecurringTaskController::class, 'index'])->name('recurring-tasks.index');
        Route::put('recurring-tasks', [RecurringTaskController::class, 'update'])->name('recurring-tasks.update');
        Route::get('recurring-tasks/{task}', [RecurringTaskController::class, 'show'])->name('recurring-tasks.show');
        Route::post('recurring-tasks/{task}', [RecurringTaskController::class, 'check'])->name('recurring-tasks.check');
        Route::resource('appointment-presets', AppointmentPresetController::class)
            ->parameters(['appointment-presets' => 'appointmentPreset'])
            ->except('show');
        Route::resource('vehicle-types', VehicleTypeController::class)
            ->parameters(['vehicle-types' => 'vehicleType']);
        Route::resource('equipment-types', EquipmentTypeController::class)
            ->parameters(['equipment-types' => 'equipmentType']);
        Route::patch('maintenance-records/{maintenanceRecord}/complete', [MaintenanceRecordController::class, 'complete'])
            ->name('maintenance-records.complete');

        Route::get('/notifications', [NotificationSettingController::class, 'edit'])
            ->name('notifications.edit');
        Route::patch('/notifications', [NotificationSettingController::class, 'update'])
            ->name('notifications.update');
        Route::post('/notifications/telegram-link', [NotificationSettingController::class, 'telegramLink'])
            ->name('notifications.telegram-link');
        Route::delete('/notifications/telegram-link', [NotificationSettingController::class, 'telegramUnlink'])
            ->name('notifications.telegram-unlink');

        Route::get('vehicles/{vehicle}/pdf', [PdfExportController::class, 'vehiclePdf'])
            ->name('vehicles.pdf');
        Route::get('vehicles/{vehicle}/qr-label', [VehicleController::class, 'qrLabel'])
            ->name('vehicles.qr-label');
        Route::get('equipments/{equipment}/qr-label', [EquipmentController::class, 'qrLabel'])
            ->name('equipments.qr-label');
        Route::get('vehicles-pdf/fleet-overview', [PdfExportController::class, 'fleetOverview'])
            ->name('vehicles.pdf.fleet-overview');

        Route::post('vehicles/scan-libretto', [VehicleScanController::class, 'scanRegistrationCard'])
            ->middleware('throttle:vehicle-scan')
            ->name('vehicles.scan-libretto');

        Route::post('vehicles/{vehicle}/timing-belt-deadline', [VehicleController::class, 'createTimingBeltDeadline'])
            ->name('vehicles.timing-belt-deadline.create');

        Route::post('vehicles/{vehicle}/equipment/assign', [VehicleController::class, 'assignEquipment'])
            ->name('vehicles.equipment.assign');
        Route::get('vehicles/{vehicle}/equipment/scan', [VehicleController::class, 'equipmentScan'])
            ->name('vehicles.equipment.scan');
        Route::patch('equipments/{equipment}/unassign', [EquipmentController::class, 'unassign'])
            ->name('equipments.unassign');

        Route::get('activity-log', [ActivityLogController::class, 'index'])
            ->name('activity-log.index');

        // Impostazioni generali
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings/backup', [SettingsController::class, 'backup'])->name('settings.backup');

        // Export CSV
        Route::get('csv/{entity}', [CsvExportController::class, 'export'])
            ->name('csv.export')
            ->whereIn('entity', ['vehicles', 'issues', 'deadlines', 'equipments', 'maintenance-records', 'mileage-logs', 'fuel-logs', 'fleet-devices', 'fuel-cards', 'providers']);

        // Import CSV
        Route::get('csv-import', [CsvImportController::class, 'index'])
            ->name('csv-import.index');
        Route::post('csv-import/preview', [CsvImportController::class, 'preview'])
            ->name('csv-import.preview');
        Route::post('csv-import/confirm', [CsvImportController::class, 'confirm'])
            ->name('csv-import.confirm');
    });

// Pannello superadmin: gestione licenze/codici sconto di tutte le
// associazioni, namespace separato da admin.* (vedi ADR §13) — nessuna
// Policy per-record qui, l'autorizzazione è solo il middleware 'superadmin'.
Route::middleware(['auth', 'verified', 'superadmin'])
    ->name('superadmin.')
    ->prefix('superadmin')
    ->group(function () {
        Route::get('/', [SuperadminDashboardController::class, 'index'])->name('dashboard');

        Route::get('groups/create', [SuperadminGroupController::class, 'create'])->name('groups.create');
        Route::post('groups', [SuperadminGroupController::class, 'store'])->name('groups.store');
        Route::get('groups/{group}/edit', [SuperadminGroupController::class, 'edit'])->name('groups.edit');
        Route::put('groups/{group}', [SuperadminGroupController::class, 'update'])->name('groups.update');
        Route::put('groups/{group}/capo', [SuperadminGroupController::class, 'updateCapo'])->name('groups.capo.update');
        Route::post('groups/{group}/capo/resend-password-link', [SuperadminGroupController::class, 'resendCapoPasswordLink'])
            ->name('groups.capo.resend-password-link');
        Route::delete('groups/{group}', [SuperadminGroupController::class, 'destroy'])->name('groups.destroy');

        Route::get('groups/{group}/licenses/create', [LicenseController::class, 'create'])
            ->name('licenses.create');
        Route::post('groups/{group}/licenses', [LicenseController::class, 'store'])
            ->name('licenses.store');

        Route::get('discount-codes', [DiscountCodeController::class, 'index'])->name('discount-codes.index');
        Route::get('discount-codes/create', [DiscountCodeController::class, 'create'])->name('discount-codes.create');
        Route::post('discount-codes', [DiscountCodeController::class, 'store'])->name('discount-codes.store');
        Route::patch('discount-codes/{discountCode}/toggle', [DiscountCodeController::class, 'toggle'])
            ->name('discount-codes.toggle');
    });

require __DIR__.'/auth.php';

// ⚠️ Dev only: login rapido per sviluppo.
// Attivo SOLO in ambiente local E con debug abilitato (doppia guardia):
// se APP_ENV=local venisse impostato per errore in produzione, APP_DEBUG=false
// blocca comunque questa backdoor.
if (app()->environment('local') && config('app.debug')) {
    Route::get('/dev-login', function () {
        $user = User::first();
        if ($user) {
            Auth::login($user);

            return redirect('/dashboard');
        }

        return redirect('/login');
    });
}
