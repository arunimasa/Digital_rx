/**
 * Print page helpers: draws the verification QR code in the browser when the
 * server-side QR package is not installed, and opens the print dialog when
 * the page was opened with ?autoprint=1.
 */
import QRCode from 'qrcode';

document.querySelectorAll('[data-qr]').forEach((el) => {
    QRCode.toDataURL(el.dataset.qr, { margin: 0, width: 240, errorCorrectionLevel: 'M' })
        .then((url) => {
            const img = document.createElement('img');
            img.src = url;
            img.alt = 'QR';
            img.className = el.dataset.qrClass || '';
            el.replaceWith(img);
        });
});

if (new URLSearchParams(location.search).get('autoprint')) {
    window.addEventListener('load', () => setTimeout(() => window.print(), 400));
}
