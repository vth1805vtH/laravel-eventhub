import QRCode from 'qrcode';

document.querySelectorAll('[data-qr]').forEach((canvas) => {
    QRCode.toCanvas(canvas, canvas.dataset.qr, {
        width: 152,
        margin: 1,
        color: { dark: '#201e2c', light: '#ffffff' },
        errorCorrectionLevel: 'M',
    });
});
