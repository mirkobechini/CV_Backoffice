@props(['equipmentMaintenanceRecord', 'disabledReason' => null])

@php
    $routeParameterValue = $equipmentMaintenanceRecord?->getRouteKey();
    $modalIdSuffix = $routeParameterValue ?? 'missing-equipment-maintenance';
    $linkedIssues = $equipmentMaintenanceRecord?->issues ?? collect();
    $linkedEquipments = $equipmentMaintenanceRecord?->equipments ?? collect();
    // Già segnate rientrate in un completamento parziale precedente: mai
    // più riproposte come checkbox, solo mostrate come promemoria (audit
    // 2026-11-30, rientro per singola attrezzatura).
    $returnedEquipments = $linkedEquipments->whereNotNull('pivot.returned_at');
    $pendingEquipments = $linkedEquipments->whereNull('pivot.returned_at');
    // Mostrata ogni volta che c'è almeno un'attrezzatura ancora in sospeso:
    // anche con una sola resta una scelta reale (è rientrata o no?), non
    // solo con più di una come prima di poter completare parzialmente
    // (audit 2026-11-30) — altrimenti l'ultima rimasta verrebbe segnata
    // rientrata automaticamente solo confermando la chiusura dei guasti.
    $showEquipmentCompletionList = $pendingEquipments->isNotEmpty();
@endphp

@if ($disabledReason)
    <button type="button" class="btn success" disabled title="{{ $disabledReason }}">
        <i class="fa-solid fa-check"></i> Completato
    </button>
@elseif ($routeParameterValue)
    <button type="button" class="btn success" data-bs-toggle="modal"
        data-bs-target="#completeEquipmentMaintenanceModal-{{ $modalIdSuffix }}">
        <i class="fa-solid fa-check"></i> Completato
    </button>

    <div class="modal fade" id="completeEquipmentMaintenanceModal-{{ $modalIdSuffix }}" tabindex="-1"
        aria-labelledby="completeEquipmentMaintenanceModalLabel-{{ $modalIdSuffix }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.equipment-maintenance-records.complete', $routeParameterValue) }}"
                    method="POST">
                    @csrf
                    @method('PATCH')

                    <div class="modal-header">
                        <h5 class="modal-title" id="completeEquipmentMaintenanceModalLabel-{{ $modalIdSuffix }}">
                            Completa intervento
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-3">Confermi il completamento in data odierna?</p>

                        @if ($returnedEquipments->isNotEmpty())
                            <p class="mb-2 mt-3"><strong>Già rientrate</strong></p>
                            @foreach ($returnedEquipments as $equipment)
                                <p class="text-muted small mb-1">
                                    ✓ {{ $equipment->name ?: ($equipment->equipmentType->name ?? 'N/A') }}
                                    — rientrata il {{ \Illuminate\Support\Carbon::parse($equipment->pivot->returned_at)->format('d/m/Y') }}
                                </p>
                            @endforeach
                        @endif

                        @foreach ($linkedIssues as $issue)
                            <p class="mb-2 mt-3"><strong>Il guasto "{{ $issue->description }}" è stato aggiustato?</strong></p>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="resolved_issues[{{ $issue->id }}]"
                                    id="resolved_issue_{{ $issue->id }}_yes_{{ $modalIdSuffix }}" value="1" required>
                                <label class="form-check-label" for="resolved_issue_{{ $issue->id }}_yes_{{ $modalIdSuffix }}">
                                    Sì
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="resolved_issues[{{ $issue->id }}]"
                                    id="resolved_issue_{{ $issue->id }}_no_{{ $modalIdSuffix }}" value="0" required>
                                <label class="form-check-label" for="resolved_issue_{{ $issue->id }}_no_{{ $modalIdSuffix }}">
                                    No
                                </label>
                            </div>
                        @endforeach

                        @if ($showEquipmentCompletionList)
                            <p class="mb-2 mt-3"><strong>Quali attrezzature sono rientrate?</strong></p>
                            <p class="text-muted small mb-2">Deseleziona quelle ancora fuori: restano collegate all'appuntamento, che resta aperto finché non rientrano anche loro — potrai segnarle in un secondo momento.</p>

                            @foreach ($pendingEquipments as $equipment)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="completed_equipment_ids[]"
                                        id="completed_equipment_{{ $equipment->id }}_{{ $modalIdSuffix }}"
                                        value="{{ $equipment->id }}" checked>
                                    <label class="form-check-label"
                                        for="completed_equipment_{{ $equipment->id }}_{{ $modalIdSuffix }}">
                                        {{ $equipment->name }}
                                        @if ($equipment->serial_number)
                                            — {{ __('matricola') }} {{ $equipment->serial_number }}
                                        @endif
                                        @if ($equipment->vehicle)
                                            — {{ $equipment->vehicle->internal_code }}
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        @else
                            @foreach ($pendingEquipments as $equipment)
                                <input type="hidden" name="completed_equipment_ids[]" value="{{ $equipment->id }}">
                            @endforeach
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-success">Conferma</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@else
    <button type="button" class="btn success" disabled>Completato</button>
@endif
