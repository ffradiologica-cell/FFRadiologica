// Prepara l'HTML dei blocchi di WordPress per lo script del sito (sito/script.js).

// Gallerie con classe "carousel": diventano foto che scorrono.
document.querySelectorAll('figure.wp-block-gallery.carousel').forEach(galleria => {
  const foto = [...galleria.querySelectorAll('img')];
  if (!foto.length) return;
  const giostra = document.createElement('div');
  giostra.className = 'carousel';
  giostra.setAttribute('role', 'region');
  giostra.setAttribute('aria-label', 'Foto dello spettacolo');
  const pista = document.createElement('div');
  pista.className = 'carousel-track';
  pista.tabIndex = 0;
  pista.append(...foto);
  const pulsante = (classe, nome, segno) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = classe;
    b.setAttribute('aria-label', nome);
    b.textContent = segno;
    return b;
  };
  giostra.append(pista, pulsante('carousel-prev', 'Foto precedente', '‹'), pulsante('carousel-next', 'Foto successiva', '›'));
  galleria.replaceWith(giostra);
});

// Finestra delle foto ingrandite, solo dove c'è una galleria.
if (document.querySelector('.gallery-grid a')) {
  document.body.insertAdjacentHTML('beforeend', `
    <dialog class="lightbox" id="lightbox" aria-label="Foto ingrandita">
      <figure><img src="data:," alt=""><figcaption></figcaption></figure>
      <button type="button" class="lightbox-close" aria-label="Chiudi">×</button>
      <button type="button" class="lightbox-prev" aria-label="Foto precedente">‹</button>
      <button type="button" class="lightbox-next" aria-label="Foto successiva">›</button>
    </dialog>`);
}
