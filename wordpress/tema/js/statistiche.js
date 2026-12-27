// Google Analytics parte solo dopo "Accetta". La scelta resta nel cookie tecnico ffr_cookie per 6 mesi.
(() => {
  const { codice, escluso } = window.ffrStatistiche;
  const riquadro = document.getElementById('cookie');
  const SEI_MESI = 60 * 60 * 24 * 180;
  const sicuro = location.protocol === 'https:' ? '; Secure' : '';
  let avviato = false;

  const leggi = () => (document.cookie.match(/(?:^|; )ffr_cookie=(si|no)/) || [])[1];

  const cancellaCookieGoogle = () => {
    const dominio = location.hostname.replace(/^www\./, '');
    document.cookie.split('; ').map(voce => voce.split('=')[0]).filter(nome => /^_ga(_|$)/.test(nome)).forEach(nome => {
      ['', `; domain=${location.hostname}`, `; domain=.${dominio}`].forEach(dove => {
        document.cookie = `${nome}=; path=/; max-age=0${dove}`;
      });
    });
  };

  const avvia = () => {
    window[`ga-disable-${codice}`] = false;
    if (avviato || escluso) return;
    avviato = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', {
      analytics_storage: 'granted',
      ad_storage: 'denied',
      ad_user_data: 'denied',
      ad_personalization: 'denied'
    });
    window.gtag('js', new Date());
    window.gtag('config', codice, {
      allow_google_signals: false,
      allow_ad_personalization_signals: false,
      cookie_expires: SEI_MESI
    });
    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${codice}`;
    document.head.append(script);
  };

  const ferma = () => {
    window[`ga-disable-${codice}`] = true;
    cancellaCookieGoogle();
  };

  // "Preferenze cookie" accanto alle altre voci in fondo alla pagina.
  const riapri = document.createElement('button');
  riapri.type = 'button';
  riapri.className = 'cookie-riapri';
  riapri.textContent = 'Preferenze cookie';
  riapri.addEventListener('click', () => {
    riquadro.hidden = false;
    riquadro.focus();
  });
  document.querySelector('.foot-nav').append(riapri);

  riquadro.addEventListener('click', event => {
    const pulsante = event.target.closest('[data-cookie]');
    if (!pulsante) return;
    const scelta = pulsante.dataset.cookie;
    document.cookie = `ffr_cookie=${scelta}; path=/; max-age=${SEI_MESI}; SameSite=Lax${sicuro}`;
    const conFocus = riquadro.contains(document.activeElement);
    riquadro.hidden = true;
    if (conFocus) riapri.focus({ preventScroll: true });
    if (scelta === 'si') avvia(); else ferma();
  });

  // Google conta da solo i clic verso altri siti; questi due no.
  document.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!avviato || leggi() !== 'si' || !link) return;
    if (link.protocol === 'mailto:') window.gtag('event', 'clic_email');
    if (link.closest('.date') && link.search.includes('calendario=')) window.gtag('event', 'salva_data');
  });

  const scelta = leggi();
  if (scelta === 'si') avvia(); else cancellaCookieGoogle();
  if (!scelta) riquadro.hidden = false;
})();
