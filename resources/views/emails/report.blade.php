<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report giornaliero</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f5f7fa;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: #0d6efd;
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            color: white;
            padding: 24px 20px;
            border-radius: 12px 12px 0 0;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 22px;
            color: #ffffff;
        }

        .header p {
            margin: 4px 0 0;
            color: #ffffff;
            font-size: 14px;
        }

        .body {
            background: #ffffff;
            padding: 20px;
            border-radius: 0 0 12px 12px;
        }

        .stat-box {
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            font-size: 13px;
        }

        .stat-box .number {
            font-size: 24px;
            font-weight: bold;
            display: block;
        }

        .stat-red {
            background-color: #f8d7da;
            color: #721c24;
        }

        .stat-yellow {
            background-color: #fff3cd;
            color: #856404;
        }

        .stat-blue {
            background-color: #cce5ff;
            color: #004085;
        }

        .section {
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }

        .section-header {
            padding: 10px 16px;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 1px solid #e9ecef;
        }

        .section-header.red {
            background-color: #fef2f2;
            color: #dc2626;
        }

        .section-header.yellow {
            background-color: #fffbeb;
            color: #d97706;
        }

        .section-header.blue {
            background-color: #eff6ff;
            color: #2563eb;
        }

        .section-header.gray {
            background-color: #f9fafb;
            color: #374151;
        }

        .section-item {
            padding: 10px 16px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 13px;
        }

        .section-item .label {
            color: #374151;
        }

        .section-item .meta {
            color: #6b7280;
            font-size: 12px;
        }

        .badge {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 6px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-red {
            background-color: #fef2f2;
            color: #dc2626;
        }

        .badge-yellow {
            background-color: #fffbeb;
            color: #d97706;
        }

        .badge-green {
            background-color: #dcfce7;
            color: #16a34a;
        }

        .badge-blue {
            background-color: #eff6ff;
            color: #2563eb;
        }

        .footer {
            text-align: center;
            padding: 16px;
            font-size: 12px;
            color: #9ca3af;
        }

        .progress-bar {
            height: 10px;
            background-color: #e9ecef;
            border-radius: 5px;
            margin: 6px 0;
        }

        .empty-state {
            padding: 16px;
            text-align: center;
            color: #9ca3af;
            font-size: 13px;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>📋 Report giornaliero</h1>
            <p>{{ now()->locale('it')->translatedFormat('d F Y') }}</p>
        </div>

        <div class="body">

            <!-- VEICOLI OK -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
                <tr>
                    <td align="center">
                        <div style="color:#6b7280; font-size:13px;">Veicoli a posto</div>
                        <div style="font-size:28px; font-weight:bold; color:#16a34a;">
                            {{ $data['vehiclesOk'] }}/{{ $data['totalVehicles'] }}</div>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                            style="max-width:300px; margin: 8px auto;">
                            <tr>
                                <td class="progress-bar" style="padding:0;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                        height="10">
                                        <tr>
                                            <td width="{{ (int) (($data['vehiclesOk'] / max($data['totalVehicles'], 1)) * 100) }}%"
                                                bgcolor="#22c55e" style="background-color:#22c55e; height:10px; border-radius:5px; font-size:1px; line-height:1px;">&nbsp;</td>
                                            <td style="font-size:1px; line-height:1px;">&nbsp;</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <!-- STATISTICHE RAPIDE -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
                <tr>
                    <td width="33%" style="padding-right:5px;">
                        <div class="stat-box stat-red">
                            <span class="number">{{ $data['openIssues']->count() }}</span>
                            Guasti aperti
                        </div>
                    </td>
                    <td width="34%" style="padding:0 5px;">
                        <div class="stat-box stat-yellow">
                            <span
                                class="number">{{ $data['expiredDeadlines']->count() + $data['upcomingDeadlines']->count() }}</span>
                            Scadenze in arrivo
                        </div>
                    </td>
                    <td width="33%" style="padding-left:5px;">
                        <div class="stat-box stat-blue">
                            <span class="number">{{ $data['vehiclesInMaintenance'] }}</span>
                            In officina
                        </div>
                    </td>
                </tr>
            </table>

            <!-- SCADENZE -->
            <div class="section">
                <div class="section-header gray">📅 Scadenze</div>
                @if ($data['expiredDeadlines']->isNotEmpty())
                    <!-- SCADENZE DA RINNOVARE -->
                    <div class="section-header red">🔴 Da rinnovare</div>
                    @foreach ($data['expiredDeadlines'] as $deadline)
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="section-item">
                            <tr>
                                <td class="label">{{ $deadline->type }}
                                    <div class="meta">{{ $deadline->vehicle->internal_code }} — Scadeva il
                                        {{ $deadline->due_date?->format('d/m/Y') ?? $deadline->km_remaining_label ?? '—' }}
                                    </div>
                                </td>
                                <td align="right" width="80"><span class="badge badge-red">Scaduta</span></td>
                            </tr>
                        </table>
                    @endforeach
                @endif

                <!-- SCADENZE IN ARRIVO -->
                @if ($data['upcomingDeadlines']->isNotEmpty())
                    <div class="section-header yellow">🟡 In arrivo</div>
                    @foreach ($data['upcomingDeadlines'] as $deadline)
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="section-item">
                            <tr>
                                <td class="label">{{ $deadline->type }}
                                    <div class="meta">{{ $deadline->vehicle->internal_code }} — Tra
                                        {{ \Illuminate\Support\Carbon::today()->diffInDays($deadline->due_date, false) }}
                                        giorni ({{ $deadline->due_date->format('d/m') }})
                                    </div>
                                </td>
                                <td align="right" width="80"><span class="badge badge-yellow">Imminente</span></td>
                            </tr>
                        </table>
                    @endforeach
                @endif
            </div>

            <!-- GUASTI APERTI -->
            <div class="section">
                <div class="section-header red">🔧 Guasti aperti</div>
                @if ($data['openIssues']->isEmpty())
                    <div class="empty-state">
                        <span>Nessun guasto aperto ✅</span>
                    </div>
                @else
                    @foreach ($data['openIssues'] as $issue)
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="section-item">
                            <tr>
                                <td class="label">{{ $issue->description }}
                                    <div class="meta">{{ $issue->vehicle->internal_code }} —
                                        {{ $issue->event_date_formatted }}</div>
                                </td>
                                <td align="right" width="90"><span
                                        class="badge badge-{{ $issue->status_color }}">{{ $issue->status_label }}</span>
                                </td>
                            </tr>
                        </table>
                    @endforeach
                @endif
            </div>

            <!-- APPUNTAMENTI IN OFFICINA -->
            <div class="section">
                <div class="section-header blue">🏪 In officina</div>
                @if ($data['upcomingAppointments']->isNotEmpty())
                    @foreach ($data['upcomingAppointments'] as $appointment)
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="section-item">
                            <tr>
                                <td class="label">
                                    {{ $appointment->items->where('itemable_type', 'App\Models\Issue')->map(fn($item) => $item->itemable?->description)->filter()->implode(', ') ?: $appointment->activity_type }}
                                    <div class="meta">{{ $appointment->vehicle->internal_code }} @
                                        {{ $appointment->provider->name }}</div>
                                </td>
                                <td align="right" width="60"><span
                                        class="badge badge-blue">{{ $appointment->appointment_date->format('d/m') }}</span>
                                </td>
                            </tr>
                        </table>
                    @endforeach
                @else
                    <div class="empty-state">
                        <span>Nessun appuntamento in programma</span>
                    </div>
                @endif
            </div>

            <!-- ATTREZZATURE IN SCADENZA -->
            <div class="section">
                <div class="section-header gray">🔧 Attrezzature in scadenza</div>
                @if (!empty($data['expiringEquipment']) && $data['expiringEquipment']->isNotEmpty())
                    @foreach ($data['expiringEquipment'] as $equipment)
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="section-item">
                            <tr>
                                <td class="label">{{ $equipment->name }} ({{ $equipment->next_due_label }})
                                    <div class="meta">{{ $equipment->vehicle->internal_code }} —
                                        {{ $equipment->next_due_date?->format('d/m/Y') ?? 'N/A' }}</div>
                                </td>
                                <td align="right" width="90">
                                    <span
                                        class="badge {{ $equipment->next_due_date?->isPast() ? 'badge-red' : 'badge-yellow' }}">
                                        {{ $equipment->next_due_date?->isPast() ? 'Scaduta' : 'In scadenza' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    @endforeach
                @else
                    <div class="empty-state">
                        <span>Tutte le attrezzature in regola ✅</span>
                    </div>
                @endif
            </div>

            <!-- INTERVENTI NECESSARI -->
            <div class="section">
                <div class="section-header gray">⚠️ Interventi necessari</div>
                @if ($data['incompleteVehicles']->isNotEmpty())
                    @foreach ($data['incompleteVehicles'] as $vehicle)
                        @php($missingEquipment = $vehicle->missingRequiredEquipment())
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="section-item">
                            <tr>
                                <td class="label">{{ $vehicle->internal_code }}
                                    <div class="meta">Manca: {{ $missingEquipment->pluck('name')->join(', ') }}</div>
                                </td>
                                <td align="right" width="90"><span class="badge badge-yellow">Da integrare</span>
                                </td>
                            </tr>
                        </table>
                    @endforeach
                @else
                    <div class="empty-state">
                        <span>Nessun intervento necessario ✅</span>
                    </div>
                @endif
            </div>

        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>Questa mail è generata automaticamente da {{ config('app.name') }}.</p>
        </div>
    </div>
</body>

</html>
