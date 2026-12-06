import { initRallyUi } from './rally-ui';

document.addEventListener('DOMContentLoaded', () => {
    initRallyUi();

    if (document.querySelector('[data-qr-scanner]')) {
        import('./qr-scanner').then(({ initQrScanners }) => {
            initQrScanners();
        });
    }
});
