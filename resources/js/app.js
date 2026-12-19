import { initMyresUi } from './myres-ui';

document.addEventListener('DOMContentLoaded', () => {
    initMyresUi();

    if (document.querySelector('[data-qr-scanner]')) {
        import('./qr-scanner').then(({ initQrScanners }) => {
            initQrScanners();
        });
    }
});
