const menu = document.getElementById('menu');
const burger = document.getElementById('burger');

if (menu && burger) {
  burger.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  menu.addEventListener('click', event => {
    if (event.target.closest('a')) {
      menu.classList.remove('open');
      burger.setAttribute('aria-expanded', 'false');
    }
  });
}

// Post-it in home: una parola diversa a ogni caricamento della pagina.
// Per cambiare le parole basta modificare questa lista.
const postitWords = [
  'Meraviglia!', 'Curiosità!', 'Stupore!', 'Scoperta!', 'Sorpresa!',
  'Incanto!', 'Spettacolo!', 'Scienza!', 'Magia!', 'Wow!'
];
const postitWord = document.getElementById('postit-word');
if (postitWord) {
  postitWord.textContent = postitWords[Math.floor(Math.random() * postitWords.length)];
}

// Newsletter (Home e pagina Blog): il modulo di EmailOctopus ha alcuni testi solo in inglese.
// Qui vengono mostrati in italiano.
const newsletterForm = document.querySelector('.newsletter-form');
if (newsletterForm) {
  const testi = {
    'Your email address is required.': 'Scrivi la tua email.',
    'Your email address looks incorrect, please try again.': 'Questa email non sembra corretta, riprova.',
    'Please check the checkbox to indicate your consent.': 'Per iscriverti devi spuntare la casella del consenso.',
    'This doesn\'t look like a human submission.': 'L\'invio non è riuscito, riprova.',
    'This form has missing or invalid fields.': 'Controlla i dati inseriti e riprova.',
    'This form is not connected to a list.': 'L\'iscrizione non è disponibile in questo momento.',
    'Sorry, an unknown error has occurred. Please try again later.': 'Qualcosa è andato storto, riprova più tardi.'
  };
  const traduci = () => {
    const email = newsletterForm.querySelector('input[type=email]');
    if (email && email.placeholder === 'Email address') {
      email.placeholder = 'La tua email';
      email.setAttribute('aria-label', 'La tua email');
    }
    const errore = newsletterForm.querySelector('.emailoctopus-error-message');
    if (errore && testi[errore.textContent]) errore.textContent = testi[errore.textContent];
  };
  new MutationObserver(traduci).observe(newsletterForm, { childList: true, subtree: true });
  traduci();
}

// Galleria (pagina Chi sono): un clic su una foto la apre ingrandita.
const lightbox = document.getElementById('lightbox');
const galleryLinks = [...document.querySelectorAll('.gallery-grid a')];
if (lightbox && lightbox.showModal && galleryLinks.length) {
  const foto = lightbox.querySelector('img');
  const didascalia = lightbox.querySelector('figcaption');
  let corrente = 0;
  const mostra = i => {
    corrente = (i + galleryLinks.length) % galleryLinks.length;
    foto.src = galleryLinks[corrente].href;
    foto.alt = galleryLinks[corrente].querySelector('img').alt;
    const testo = galleryLinks[corrente].parentElement.querySelector('figcaption');
    didascalia.textContent = testo ? testo.textContent : '';
  };
  galleryLinks.forEach((link, i) => link.addEventListener('click', event => {
    event.preventDefault();
    mostra(i);
    lightbox.showModal();
  }));
  lightbox.querySelector('.lightbox-prev').addEventListener('click', () => mostra(corrente - 1));
  lightbox.querySelector('.lightbox-next').addEventListener('click', () => mostra(corrente + 1));
  lightbox.addEventListener('click', event => {
    if (event.target === lightbox || event.target.tagName === 'FIGURE' || event.target.closest('.lightbox-close')) lightbox.close();
  });
  lightbox.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft') mostra(corrente - 1);
    if (event.key === 'ArrowRight') mostra(corrente + 1);
  });
}

// Foto che scorrono (pagina di uno spettacolo): avanzano da sole ogni 4 secondi, in cerchio.
// Con le freccette si va avanti e indietro; si fermano finché il mouse è sopra la foto.
const carousel = document.querySelector('.carousel');
if (carousel) {
  const track = carousel.querySelector('.carousel-track');
  const totale = track.children.length;
  const fermo = matchMedia('(prefers-reduced-motion: reduce)').matches;
  // copia della prima foto in fondo: dall'ultima si torna alla prima senza riavvolgere tutto
  const copia = track.children[0].cloneNode();
  copia.alt = '';
  track.append(copia);
  let i = 0;
  let timer = null;
  let attesa = null;
  const sposta = behavior => track.scrollTo({ left: i * track.clientWidth, behavior });
  const vai = passo => {
    if (i >= totale && passo > 0) { i = 0; sposta('instant'); }
    if (i <= 0 && passo < 0) { i = totale; sposta('instant'); }
    i += passo;
    sposta(fermo ? 'instant' : 'smooth');
  };
  const ferma = () => clearInterval(timer);
  const parti = () => {
    ferma();
    if (!fermo) timer = setInterval(() => { if (!document.hidden) vai(1); }, 4000);
  };
  const premi = passo => { vai(passo); if (!carousel.matches(':hover')) parti(); };
  carousel.querySelector('.carousel-prev').addEventListener('click', () => premi(-1));
  carousel.querySelector('.carousel-next').addEventListener('click', () => premi(1));
  track.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    premi(event.key === 'ArrowLeft' ? -1 : 1);
  });
  // scorrendo con il dito, si riparte dalla foto su cui ci si ferma
  track.addEventListener('scroll', () => {
    clearTimeout(attesa);
    attesa = setTimeout(() => { i = Math.round(track.scrollLeft / track.clientWidth); }, 150);
  }, { passive: true });
  carousel.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') ferma(); });
  carousel.addEventListener('pointerleave', parti);
  carousel.addEventListener('focusin', event => { if (event.target.matches(':focus-visible')) ferma(); });
  carousel.addEventListener('focusout', parti);
  parti();
}

// Prossime date (pagina Spettacoli): dal giorno dopo lo spettacolo la data sparisce da sola.
const dateSpettacoli = [...document.querySelectorAll('.date[data-giorno]')];
if (dateSpettacoli.length) {
  const adesso = new Date();
  dateSpettacoli.forEach(voce => {
    const [anno, mese, giorno] = voce.dataset.giorno.split('-').map(Number);
    voce.hidden = adesso >= new Date(anno, mese - 1, giorno + 1);
  });
  document.querySelector('.dates-empty').hidden = dateSpettacoli.some(voce => !voce.hidden);
}
