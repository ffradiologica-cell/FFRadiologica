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

// Newsletter: modulo provvisorio della pagina Blog. Non invia e non salva nulla.
// Da togliere quando si inserisce il modulo vero di EmailOctopus.
const newsletterForm = document.getElementById('newsletter-form');
if (newsletterForm) {
  newsletterForm.addEventListener('submit', event => {
    event.preventDefault();
    document.getElementById('newsletter-msg').textContent =
      'Modulo di prova: non è ancora collegato, la tua email non è stata inviata.';
  });
}
