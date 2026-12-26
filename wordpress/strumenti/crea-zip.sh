#!/bin/sh
# Crea il tema pronto da caricare: unisce tema/ con grafica, font e immagini del sito attuale.
# Uso: crea-zip.sh CARTELLA_DI_USCITA
set -e
qui=$(cd "$(dirname "$0")" && pwd)
sito=$(cd "$qui/../.." && pwd)
mkdir -p "$1"
fuori=$(cd "$1" && pwd)
lavoro=$(mktemp -d)
tema="$lavoro/ffradiologica"
cp -R "$qui/../tema" "$tema"
mkdir "$tema/sito"
cp -R "$sito/style.css" "$sito/fonts.css" "$sito/script.js" "$sito/fonts" "$sito/image" "$tema/sito/"
rm -f "$fuori/ffradiologica-tema.zip"
(cd "$lavoro" && zip -qr "$fuori/ffradiologica-tema.zip" ffradiologica)
rm -r "$lavoro"
echo "$fuori/ffradiologica-tema.zip"
