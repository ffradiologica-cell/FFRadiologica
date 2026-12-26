# Copia in WordPress

Tema che riproduce il sito statico della cartella principale. Il sito online non dipende da questa cartella.

- `tema/`: il tema. `wp.css` adatta i blocchi alla grafica di `style.css`; `inc/semina.php` crea pagine, foto, menu e date alla prima attivazione; `inc/date.php` e `inc/spettacoli.php` sono le schede del pannello.
- `strumenti/crea-zip.sh CARTELLA`: crea `ffradiologica-tema.zip`, con grafica, font e immagini presi dal sito statico.
- `strumenti/converti.mjs`: rigenera `tema/contenuti/pagine.json` dalle pagine HTML (serve un WordPress di prova in funzione).

Finché l'indirizzo non è ffradiologica.it, il tema chiede ai motori di ricerca di non salvare il sito.
