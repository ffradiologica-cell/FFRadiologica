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

// Newsletter (pagina Blog): il modulo di EmailOctopus ha alcuni testi solo in inglese.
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

// Foto che scorrono (pagina di uno spettacolo): avanzano da sole ogni 4 secondi.
// Si fermano con il pulsante, o quando si usano le frecce o si scorre con il dito.
const carousel = document.querySelector('.carousel');
if (carousel) {
  const track = carousel.querySelector('.carousel-track');
  const play = carousel.querySelector('.carousel-play');
  const fermo = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let timer = null;
  const vai = passo => {
    const totale = track.children.length;
    const i = (Math.round(track.scrollLeft / track.clientWidth) + passo + totale) % totale;
    track.scrollTo({ left: i * track.clientWidth, behavior: fermo ? 'auto' : 'smooth' });
  };
  const scorri = attivo => {
    clearInterval(timer);
    timer = attivo ? setInterval(() => { if (!document.hidden) vai(1); }, 4000) : null;
    play.textContent = attivo ? '❚❚' : '▶';
    play.setAttribute('aria-label', attivo ? 'Ferma lo scorrimento' : 'Fai scorrere le foto');
  };
  play.addEventListener('click', () => scorri(!timer));
  carousel.querySelector('.carousel-prev').addEventListener('click', () => { scorri(false); vai(-1); });
  carousel.querySelector('.carousel-next').addEventListener('click', () => { scorri(false); vai(1); });
  track.addEventListener('pointerdown', () => scorri(false));
  track.addEventListener('wheel', event => { if (event.deltaX) scorri(false); }, { passive: true });
  track.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    scorri(false);
    vai(event.key === 'ArrowLeft' ? -1 : 1);
  });
  scorri(!fermo);
}
