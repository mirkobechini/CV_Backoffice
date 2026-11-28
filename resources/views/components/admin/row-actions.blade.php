@props(['showUrl' => null, 'editUrl' => null, 'deleteTarget' => null])

{{--
    Modifica/elimina richiedono sempre canManageData() lato server (vedi
    HasGroupScopedAccess::update()/delete()): un membro semplice cliccava
    comunque la matita/cestino e si beccava un 403, perché qui non c'era
    alcun controllo (audit UX 2026-11-28). "Visualizza" resta sempre
    visibile: viewAny()/view() sono true per chiunque appartenga al gruppo.
--}}
@php $canManage = auth()->user()?->canManageData(); @endphp

<div class="row-actions">
    @if ($showUrl)
        <a href="{{ $showUrl }}" class="mini-btn" title="{{ __('Visualizza') }}" aria-label="{{ __('Visualizza') }}"><i
                class="fa-solid fa-eye"></i></a>
    @endif
    @if ($editUrl && $canManage)
        <a href="{{ $editUrl }}" class="mini-btn" title="{{ __('Modifica') }}" aria-label="{{ __('Modifica') }}"><i
                class="fa-solid fa-pen"></i></a>
    @endif
    {{ $slot ?? '' }}
    @if ($deleteTarget && $canManage)
        <button type="button" class="mini-btn" title="{{ __('Elimina') }}" aria-label="{{ __('Elimina') }}"
            data-bs-toggle="modal" data-bs-target="{{ $deleteTarget }}"><i class="fa-solid fa-trash"></i></button>
    @endif
</div>
