# Le mie foto — galleria locale in PHP

Galleria web locale per foto e video in una struttura `AAAA/MM/GG`.

## Requisiti

- PHP 8.0 o successivo e accesso in lettura alla cartella media.
- ImageMagick con supporto HEIC/HEIF per generare anteprime HEIC.
- FFmpeg per le anteprime video; il supporto codec dipende dalla build di FFmpeg.
- ExifTool facoltativo per i metadati EXIF e GPS.

## Avvio rapido

```sh
PHOTO_ROOT=/percorso/assoluto/alle/foto php -S 127.0.0.1:8000
```

La galleria riconosce immagini JPEG, PNG, GIF, WebP, HEIC/HEIF, AVIF, BMP e TIFF, oltre ai video MP4, MOV, M4V, AVI, MKV, WebM e 3GP. I file vengono ordinati in base alla data della cartella e poi all’ultima modifica.

## Archivio e Live Photo

La navigazione laterale elenca gli anni e i mesi trovati; selezionando un mese vengono caricate le relative foto e la pagina scorre fino a quel mese. Una coppia HEIC/MOV con lo stesso nome base nella stessa cartella viene mostrata come una sola Live Photo; il video viene riprodotto al passaggio del puntatore o quando la tessera riceve il focus. La stessa interazione è disponibile nel riquadro di visualizzazione.

## Cache

La scansione dell’archivio viene memorizzata per cinque minuti in `.photo-cache/catalog.json`; le anteprime HEIC e video vengono convertite al primo accesso e conservate in `.photo-cache/thumbnails/`. I file sorgente non vengono modificati. La cache si aggiorna automaticamente dopo cinque minuti; per forzare l’aggiornamento elimina `.photo-cache/catalog.json` e ricarica la pagina.

È stata scelta una cache a file invece di SQLite: per questo progetto evita una dipendenza/estensione aggiuntiva, offre lookup semplici e permette di rigenerare il catalogo se cancellato. La directory deve essere scrivibile dall’utente PHP. In Apache il file `.htaccess` incluso nega l’accesso diretto. Se usi Nginx o un server diverso, configura un blocco equivalente per `/.photo-cache/`; non esporre questa directory tramite HTTP. Mantieni la cartella media fuori dalla document root.

Il server PHP integrato è utile per sviluppo locale; per l’uso in rete configura autenticazione e HTTPS: l’applicazione non fornisce autenticazione.
