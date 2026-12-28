# Copia in WordPress

Tema che riproduce il sito statico della cartella principale. Il sito online non dipende da questa cartella.

- `tema/`: il tema. `wp.css` adatta i blocchi alla grafica di `style.css`; `inc/semina.php` crea pagine, foto, menu e date alla prima attivazione; `inc/date.php` e `inc/spettacoli.php` sono le schede del pannello.
- `tema/inc/mailpoet.php`: prepara MailPoet (lista, modulo, impostazioni privacy). Il sito passa da EmailOctopus a MailPoet quando il modulo "Newsletter FFRadiologica" viene acceso.
- `tema/inc/statistiche.php` e `tema/js/statistiche.js`: Koko Analytics senza cookie e Google Analytics solo dopo il consenso. Banner e testi della Privacy compaiono quando Site Kit è collegato a Google Analytics; il codice di Google lo carica il tema, non Site Kit.
- `tema/inc/immagini.php` e `tema/js/immagini-articolo.js`: negli articoli, scelta "Senza bordo" per ogni immagine e per l'immagine in evidenza.
- `tema/inc/editor.php`: rende visibile il testo selezionato nell'editor con Safari 27.3 (difetto di WordPress).
- `tema/inc/colonna.php`: colonna accanto agli articoli (articoli simili, spettacoli finché gli articoli sono pochi, newsletter).
- `strumenti/crea-zip.sh CARTELLA`: crea `ffradiologica-tema.zip`, con grafica, font e immagini presi dal sito statico.
- `strumenti/converti.mjs`: rigenera `tema/contenuti/pagine.json` dalle pagine HTML (serve un WordPress di prova in funzione).

Finché l'indirizzo non è ffradiologica.it, il tema chiede ai motori di ricerca di non salvare il sito.
Quando l'indirizzo diventa www.ffradiologica.it, `inc/ufficiale.php` aggiorna da solo i collegamenti, riapre il sito a Google e mette in bozza l'articolo di esempio. Gestisce anche i rimandi dai vecchi indirizzi `.html`.
