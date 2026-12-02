# Le mie foto — galleria locale in PHP

Una piccola galleria web per sfogliare foto e video conservati sul proprio computer. La cartella viene letta ricorsivamente; la data è ricavata dai primi tre livelli del percorso (`AAAA/MM/GG`) e gli elementi sono mostrati dal più recente al meno recente. La pagina carica progressivamente i contenuti mentre si scorre.

## Requisiti

- PHP 8.0 o successivo (non servono librerie o database).
- La cartella dei media deve essere accessibile in lettura all'utente che esegue PHP.

## Avvio rapido

Dalla directory del progetto, con la cartella foto predefinita `~/foto`:

```bash
php -S 127.0.0.1:8000
```

Apri <http://127.0.0.1:8000>. Per scegliere un'altra cartella:

```bash
PHOTO_ROOT=/percorso/assoluto/alle/foto php -S 127.0.0.1:8000
```

La galleria riconosce i file immagine JPEG, PNG, GIF, WebP, HEIC/HEIF, AVIF, BMP e TIFF, oltre ai video MP4, MOV, M4V, AVI, MKV, WebM e 3GP. I video supportano le richieste HTTP Range, necessarie per la riproduzione e la ricerca temporale nel browser.

## Note

- Esempio di struttura supportata: `~/foto/2026/08/20/IMG_1234.HEIC`.
- Gli elementi vengono raggruppati per giorno e ordinati per data della cartella (decrescente), poi per ultima modifica del file (decrescente) e nome. Il browser non legge i metadati EXIF: all'interno di un giorno, se vuoi l'ordine di scatto più preciso, usa nomi che riflettano l'ora di acquisizione o conserva date di modifica affidabili.
- `api.php` scansiona la cartella a ogni richiesta di pagina. È semplice e non richiede un indice persistente; con archivi molto grandi può essere utile aggiungere una cache o un indice.
- Per uso in rete, configura il server web con accesso autenticato e HTTPS. La galleria è pensata per un uso personale/fidato e non fornisce autenticazione.
- Mantieni la cartella dei media fuori dalla document root: i file vengono serviti tramite `media.php`, che limita l'accesso alla cartella configurata.
