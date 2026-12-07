// Un secondo input con capture="environment" apre direttamente la
// fotocamera su mobile invece della galleria (richiesto da Mirko
// 2026-12-07): il file scattato viene copiato nell'input principale
// (data-camera-target), che gestisce già validazione e conversione HEIC
// — evita di duplicare quella logica su un secondo campo.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-camera-target]').forEach((cameraInput) => {
        const target = document.getElementById(cameraInput.dataset.cameraTarget);
        if (!target) return;

        cameraInput.addEventListener('change', () => {
            if (!cameraInput.files.length) return;

            const transfer = new DataTransfer();
            transfer.items.add(cameraInput.files[0]);
            target.files = transfer.files;
            target.dispatchEvent(new Event('change', { bubbles: false }));
        });
    });
});
