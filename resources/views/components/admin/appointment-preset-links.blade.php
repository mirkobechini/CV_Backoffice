@props(['variant' => 'dropdown'])
@can('create', \App\Models\MaintenanceRecord::class)
    @foreach (\App\Models\AppointmentPreset::ordered()->get() as $preset)
        @php $url = route('admin.maintenance-records.create', ['preset' => $preset->id]); @endphp
        @if ($variant === 'bottom-nav')
            <a href="{{ $url }}"><i class="fa-solid fa-bolt"></i> {{ $preset->name }}</a>
        @else
            <li><a class="dropdown-item" href="{{ $url }}" style="display:flex;align-items:center;gap:10px;">
                    <span class="dropdown-item-icon" style="background:var(--amber-soft);color:var(--amber);"><i
                            class="fa-solid fa-bolt"></i></span>
                    {{ $preset->name }}</a></li>
        @endif
    @endforeach
@endcan
