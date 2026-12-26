// Trasforma le pagine del sito attuale in blocchi di WordPress (tema/contenuti/pagine.json).
// I blocchi li crea l'editor stesso, dentro un WordPress di prova: così sono sempre validi.
// Uso: WP=http://127.0.0.1:8080 UTENTE=admin PAROLA=... node converti.mjs
import { createRequire } from 'node:module';
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
const { chromium } = createRequire(import.meta.url)('playwright');

const qui = dirname(fileURLToPath(import.meta.url));
const sito = join(qui, '../..');
const { WP, UTENTE, PAROLA } = process.env;
const pagine = {
  home: ['index.html', 'Home'],
  'chi-sono': ['chi-sono.html', 'Chi sono'],
  spettacoli: ['spettacoli.html', 'Spettacoli'],
  'piccolo-circo-degli-errori': ['piccolo-circo-degli-errori.html', 'Il Piccolo Circo degli Errori'],
  sensi: ['sensi.html', 'SENSI: a Science Show'],
  'prossime-date': ['prossime-date.html', 'Tutte le prossime date'],
  blog: ['blog.html', 'Blog'],
  contatti: ['contatti.html', 'Contattami'],
  privacy: ['privacy.html', 'Privacy e cookie'],
};
const indirizzi = Object.fromEntries(Object.entries(pagine).map(([slug, [file]]) => [file, slug === 'home' ? '' : slug + '/']));

const browser = await chromium.launch();
const page = await browser.newPage();
await page.goto(`${WP}/wp-login.php`);
await page.fill('#user_login', UTENTE);
await page.fill('#user_pass', PAROLA);
await page.click('#wp-submit');
await page.goto(`${WP}/wp-admin/post-new.php?post_type=page`);
await page.waitForFunction(() => window.wp?.blocks?.getBlockType('core/paragraph'));

const foto = {};
const uscita = {};
for (const [slug, [file, titolo]] of Object.entries(pagine)) {
  const html = readFileSync(join(sito, file), 'utf8');
  const esito = await page.evaluate(({ html, indirizzi, foto, slug }) => {
    const { createBlock: crea, serialize } = wp.blocks;
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const stili = { 'margin-top:24px': 'mt-24', 'margin-top:26px': 'mt-26', 'margin-top:28px': 'mt-28', 'margin-top:0': 'mt-0', 'text-wrap:balance': 'bilanciato', 'position:relative': '' };
    const sconosciuti = [];
    const link = href => {
      const [base, ancora] = href.split('#');
      return base in indirizzi ? 'http://sito.invalid/' + indirizzi[base] + (ancora ? '#' + ancora : '') : href;
    };
    const classi = (el, ...altre) => {
      const stile = (el.getAttribute('style') || '').trim();
      if (stile && !stile.startsWith('object-position') && !(stile in stili)) sconosciuti.push('stile ' + stile);
      return [...el.classList, stili[stile], ...altre].filter(Boolean).join(' ') || undefined;
    };
    const media = src => {
      const file = src.replace(/^image\//, '');
      const gia = Object.entries(foto).find(([, v]) => v.file === file);
      if (gia) return +gia[0];
      const n = 90000001 + Object.keys(foto).length;
      foto[n] = { file, alt: '' };
      return n;
    };
    const interno = el => {
      const c = el.cloneNode(true);
      c.querySelectorAll('svg').forEach(s => s.remove());
      c.querySelectorAll('a[href]').forEach(a => a.setAttribute('href', link(a.getAttribute('href'))));
      return c.innerHTML.replace(/\s*\n\s*/g, ' ').trim();
    };
    const immagine = (img, altre = {}) => {
      const id = media(img.getAttribute('src'));
      const alt = img.getAttribute('alt') || '';
      if (alt) foto[id].alt = alt;
      return crea('core/image', { id, url: 'http://foto.invalid/' + id, alt, sizeSlug: 'full', linkDestination: 'none', className: classi(img), ...altre });
    };
    const pulsante = a => {
      const tipo = [...a.classList].filter(c => /^btn-(primary|donate|ghost)$/.test(c));
      const svg = a.querySelector('svg');
      if (svg) tipo.push(svg.innerHTML.includes('M5 12h14') ? 'freccia' : 'caffe');
      const esterno = a.target === '_blank';
      return crea('core/button', { text: interno(a), url: link(a.getAttribute('href')), className: tipo.join(' '), ...(esterno ? { linkTarget: '_blank', rel: 'noopener' } : {}) });
    };
    const figli = el => {
      const blocchi = [];
      for (const f of el.childNodes) {
        if (f.nodeType === 3 && f.textContent.trim()) sconosciuti.push('testo ' + f.textContent.trim());
        if (f.nodeType !== 1) continue;
        const b = converti(f);
        if (b) blocchi.push(...[b].flat());
      }
      return blocchi;
    };
    const breve = testo => crea('core/shortcode', { text: testo });
    const collega = (a, testo) => `<a href="${link(a.getAttribute('href'))}"${a.target ? ' target="_blank" rel="noopener"' : ''}>${testo}</a>`;

    function converti(el) {
      const c = el.classList;
      const nome = el.tagName.toLowerCase();
      if (nome === 'script' || c.contains('cta-break')) return null;
      if (c.contains('newsletter')) return breve('[newsletter]' + el.querySelector('.newsletter-body > p').textContent.trim() + '[/newsletter]');
      if (c.contains('dates')) return breve(el.querySelector('.latest-head') ? '[prossime_date massimo="3" titolo="Prossime date"]' : '[prossime_date]');
      if (c.contains('gallery-grid')) {
        return crea('core/gallery', { linkTo: 'media', sizeSlug: 'full', className: 'gallery-grid' }, [...el.children].map(f => {
          const img = f.querySelector('img');
          const [x, y] = img.style.objectPosition.split(' ').map(v => parseInt(v));
          const id = media(img.getAttribute('src'));
          return immagine(img, { linkDestination: 'media', href: 'http://foto.invalid/' + id, caption: f.querySelector('figcaption').innerHTML, className: [...f.classList, `guarda-${x}-${y}`].join(' ') });
        }));
      }
      if (c.contains('carousel')) return crea('core/gallery', { linkTo: 'none', sizeSlug: 'full', className: 'carousel' }, [...el.querySelectorAll('img')].map(i => immagine(i)));
      if (c.contains('postit')) return crea('core/paragraph', { content: el.innerHTML, className: 'postit' });
      if (c.contains('ic')) return null;
      if (c.contains('cta-row')) return crea('core/buttons', { className: classi(el) }, [...el.querySelectorAll('.btn')].map(pulsante));
      if (c.contains('btn')) return crea('core/buttons', {}, [pulsante(el)]);
      if (c.contains('taglist')) return crea('core/paragraph', { content: interno(el), className: 'taglist' });
      if (c.contains('clink')) {
        const b = el.querySelector('.ct b').textContent;
        const tipo = { Email: 'email', Instagram: 'instagram', YouTube: 'youtube', TikTok: 'tiktok' }[b] || 'dono';
        return crea('core/paragraph', { content: collega(el, `<strong>${b}</strong><br><span>${el.querySelector('.ct span').innerHTML}</span>`), className: 'clink clink-' + tipo });
      }
      if (nome === 'a') return crea('core/paragraph', { content: collega(el, interno(el)), className: classi(el) });
      if (nome === 'span') return crea('core/paragraph', { content: interno(el), className: classi(el) });
      if (nome === 'p') return crea('core/paragraph', { content: interno(el), className: classi(el) });
      if (/^h[1-6]$/.test(nome)) return crea('core/heading', { level: +nome[1], content: interno(el), className: classi(el) });
      if (nome === 'ul') return crea('core/list', {}, [...el.children].map(li => crea('core/list-item', { content: interno(li) })));
      if (nome === 'img') return immagine(el);
      if (nome === 'video') {
        const id = media(el.getAttribute('src'));
        return crea('core/video', { id, src: 'http://foto.invalid/' + id, poster: 'http://foto.invalid/' + media(el.getAttribute('poster')), autoplay: true, muted: true, playsInline: true, controls: false, preload: 'auto', className: 'hero-video' });
      }
      if (nome === 'dl') {
        return crea('core/table', { hasFixedLayout: false, className: classi(el), body: [...el.children].map(r => ({ cells: [{ content: interno(r.querySelector('dt')), tag: 'td' }, { content: interno(r.querySelector('dd')), tag: 'td' }] })) });
      }
      if (nome === 'div') {
        const icona = el.querySelector(':scope > .ic');
        return crea('core/group', { className: classi(el, icona && (icona.querySelector('circle') ? 'icona-persona' : 'icona-spettacoli')) }, figli(el));
      }
      sconosciuti.push('elemento ' + nome);
      return null;
    }

    const sezione = doc.querySelector('main > section');
    let blocchi = slug === 'home' ? figli(sezione) : figli(sezione.querySelector(':scope > .wrap'));
    // Dove vanno gli articoli
    const posto = blocchi.findIndex(b => b.name === 'core/shortcode' && b.attributes.text.startsWith('[newsletter'));
    if (slug === 'blog') blocchi.splice(posto, 0, breve('[articoli]'));
    if (slug === 'home') {
      const quale = blocchi.findIndex(b => b.innerBlocks.some(i => /banner/.test(i.attributes.className || '')));
      blocchi.splice(quale, 0, breve('[ultimi_articoli]'));
    }
    return { contenuto: serialize(blocchi), descrizione: doc.querySelector('meta[name=description]').content, foto, sconosciuti };
  }, { html, indirizzi, foto, slug });
  Object.assign(foto, esito.foto);
  if (esito.sconosciuti.length) throw new Error(file + ': ' + esito.sconosciuti.join('; '));
  uscita[slug] = { titolo, descrizione: esito.descrizione, contenuto: esito.contenuto };
}

const copertina = Object.entries(foto).find(([, v]) => v.file === 'piccolo-circo/equilibrio.webp')[0];
const articolo = await page.evaluate(() => {
  const { createBlock: b, serialize } = wp.blocks;
  const p = content => b('core/paragraph', { content });
  const h = content => b('core/heading', { level: 2, content });
  return serialize([
    p('Questo è un <strong>articolo di esempio</strong>: serve solo a mostrarti come viene. Puoi modificarlo, oppure cancellarlo quando vuoi.'),
    h('Come si scrive un articolo'),
    p('Nel pannello scegli <strong>Articoli</strong>, poi <strong>Aggiungi</strong>. Scrivi il titolo, il testo e premi <strong>Pubblica</strong>: l’articolo compare da solo nella pagina Blog e nella Home.'),
    p('Con il pulsante <strong>+</strong> aggiungi foto, video, titoli e citazioni come questa:'),
    b('core/quote', {}, [p('Una frase da ricordare, messa in risalto.')]),
    h('Foto di copertina e riassunto'),
    p('Nella colonna a destra trovi <strong>Immagine in evidenza</strong> e <strong>Riassunto</strong>: sono la foto e le due righe che si vedono nell’elenco degli articoli.'),
    h('I commenti'),
    p('Qui sotto i lettori possono lasciare un commento. Non esce finché non lo approvi tu, dalla voce <strong>Commenti</strong>.'),
  ]);
});

writeFileSync(join(qui, '../tema/contenuti/pagine.json'), JSON.stringify({
  foto,
  pagine: uscita,
  date: [{ titolo: 'Il Piccolo Circo degli Errori', giorno: '2027-01-31', ora: '15:00', fine: '16:00', luogo: 'Manzolino (MO)', etichetta: 'Spettacolo di Carnevale', note: 'Ingresso libero', pagina: 'piccolo-circo-degli-errori' }],
  articolo: { slug: 'articolo-di-esempio', titolo: 'Articolo di esempio', riassunto: 'Ecco come appare un articolo del blog. È solo una prova: puoi modificarlo o cancellarlo.', foto: copertina, contenuto: articolo },
}, null, 1) + '\n');
await browser.close();
console.log(Object.keys(uscita).length + ' pagine, ' + Object.keys(foto).length + ' file');
