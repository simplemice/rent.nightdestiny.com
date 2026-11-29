/* GA4 bootstrap (external file so the Content-Security-Policy needs no 'unsafe-inline'). */
window.dataLayer = window.dataLayer || [];
window.gtag = function () { window.dataLayer.push(arguments); };
window.gtag('js', new Date());
window.gtag('config', document.currentScript.getAttribute('data-ga'));
