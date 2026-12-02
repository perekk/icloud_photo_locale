<?php
require_once __DIR__ . '/config.php';
$ready = photo_root_is_ready();
?><!doctype html>
<html lang="it">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f5f1">
  <title>Le mie foto</title>
  <style>
    :root { color-scheme:light; --ink:#24231f; --muted:#77756f; --paper:#f6f5f1; --card:#fff; --accent:#566b50; }
    * { box-sizing:border-box }
    body { margin:0; background:var(--paper); color:var(--ink); font:15px/1.5 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif }
    body.viewer-open { overflow:hidden }
    header { position:sticky; top:0; z-index:2; padding:18px max(22px,calc((100vw - 1300px)/2)); background:rgba(246,245,241,.92); backdrop-filter:blur(14px); border-bottom:1px solid #e8e6df }
    header h1 { margin:0; font-size:22px; letter-spacing:-.03em }
    header p { margin:2px 0 0; color:var(--muted); font-size:13px }
    main { max-width:1300px; margin:auto; padding:28px 22px 60px }
    .day { margin:0 0 32px }
    .day h2 { margin:0 0 13px; font-size:17px; font-weight:650; letter-spacing:-.02em }
    .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:12px }
    .item { position:relative; display:block; width:100%; overflow:hidden; padding:0; border:0; border-radius:12px; background:#e9e7e1; aspect-ratio:1/1; cursor:pointer; text-align:left; color:inherit }
    .item img,.item video { display:block; width:100%; height:100%; object-fit:cover }
    .item.video { aspect-ratio:4/3; background:#24231f }
    .item video { object-fit:contain; cursor:default }
    .item:focus-visible { outline:3px solid var(--accent); outline-offset:3px }
    .name { position:absolute; inset:auto 0 0; padding:26px 10px 8px; color:white; font-size:12px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; background:linear-gradient(transparent,rgba(0,0,0,.62)); pointer-events:none }
    .empty,.error,.loading { text-align:center; color:var(--muted); padding:55px 20px }
    .error { color:#9b3939 }
    #sentinel { height:1px }
    dialog.viewer { width:min(1120px,calc(100vw - 36px)); max-width:none; max-height:min(850px,calc(100dvh - 36px)); padding:0; border:0; border-radius:20px; overflow:hidden; background:var(--card); color:var(--ink); box-shadow:0 24px 80px rgba(0,0,0,.3) }
    dialog.viewer::backdrop { background:rgba(20,20,18,.72); backdrop-filter:blur(5px) }
    .viewer-layout { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(290px,.75fr); min-height:420px; max-height:min(850px,calc(100dvh - 36px)) }
    .viewer-stage { display:flex; align-items:center; justify-content:center; min-height:0; padding:24px; background:#171715 }
    .viewer-stage img,.viewer-stage video { display:block; max-width:100%; max-height:calc(100dvh - 84px); object-fit:contain }
    .viewer-info { position:relative; overflow:auto; padding:28px 25px 24px }
    .viewer-close { position:absolute; top:16px; right:16px; display:grid; place-items:center; width:38px; height:38px; border:0; border-radius:50%; background:#f0efeb; color:var(--ink); font-size:23px; cursor:pointer }
    .viewer-info h2 { margin:5px 48px 4px 0; font-size:19px; line-height:1.3; overflow-wrap:anywhere }
    .viewer-subtitle { margin:0 0 23px; color:var(--muted); font-size:13px }
    .metadata-status { color:var(--muted); font-size:13px; margin:0 0 14px }
    .metadata-list { display:grid; gap:0; margin:0 }
    .metadata-row { padding:12px 0; border-top:1px solid #ecebe6 }
    .metadata-row dt { margin:0 0 3px; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.07em; text-transform:uppercase }
    .metadata-row dd { margin:0; overflow-wrap:anywhere; font-size:14px }
    .map-frame { display:block; width:100%; height:210px; margin-top:10px; border:0; border-radius:12px; background:#e9e7e1 }
    .map-coordinates { margin:7px 0 0; color:var(--muted); font-size:12px }
    @media(max-width:760px) {
      main { padding:20px 12px 40px }
      .grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px }
      .item { border-radius:8px }
      header { padding:13px 15px }
      dialog.viewer { width:calc(100vw - 20px); max-height:calc(100dvh - 20px); border-radius:14px }
      .viewer-layout { display:flex; flex-direction:column; max-height:calc(100dvh - 20px) }
      .viewer-stage { flex:0 0 min(48dvh,420px); min-height:180px; padding:14px }
      .viewer-stage img,.viewer-stage video { max-height:100%; }
      .viewer-info { padding:22px 20px; }
      .map-frame { height:190px }
    }
    @media(prefers-reduced-motion:no-preference) { .item img { transition:transform .25s ease } .item:hover img { transform:scale(1.035) } }
  </style>
</head>
<body>
<header><h1>Le mie foto</h1><p>Ricordi, in ordine cronologico</p></header>
<main>
  <div id="notice" class="<?= $ready ? 'loading' : 'error' ?>"><?= $ready ? 'Caricamento…' : 'Cartella foto non trovata o non leggibile. Imposta PHOTO_ROOT e riavvia il server.' ?></div>
  <div id="timeline"></div>
  <div id="sentinel"></div>
</main>
<dialog class="viewer" id="viewer" aria-label="Dettagli della foto">
  <div class="viewer-layout">
    <div class="viewer-stage" id="viewer-stage"></div>
    <section class="viewer-info" aria-labelledby="viewer-title">
      <button class="viewer-close" id="viewer-close" type="button" aria-label="Chiudi">×</button>
      <h2 id="viewer-title"></h2>
      <p class="viewer-subtitle" id="viewer-subtitle"></p>
      <p class="metadata-status" id="metadata-status" aria-live="polite">Caricamento informazioni…</p>
      <dl class="metadata-list" id="metadata-list"></dl>
    </section>
  </div>
</dialog>
<script>
(() => {
  const ready = <?= $ready ? 'true' : 'false' ?>;
  if (!ready) return;
  const timeline = document.getElementById('timeline');
  const notice = document.getElementById('notice');
  const sentinel = document.getElementById('sentinel');
  const viewer = document.getElementById('viewer');
  const viewerStage = document.getElementById('viewer-stage');
  const viewerTitle = document.getElementById('viewer-title');
  const viewerSubtitle = document.getElementById('viewer-subtitle');
  const metadataStatus = document.getElementById('metadata-status');
  const metadataList = document.getElementById('metadata-list');
  let offset = 0, loading = false, finished = false;
  const sections = new Map();
  const dateLabel = value => new Intl.DateTimeFormat('it-IT', { weekday:'long', day:'numeric', month:'long', year:'numeric' }).format(new Date(value + 'T12:00:00'));
  const formatDate = value => {
    if (!value) return null;
    const parsed = new Date(value.replace(/^([0-9]{4}):([0-9]{2}):([0-9]{2})/, '$1-$2-$3'));
    return Number.isNaN(parsed.getTime()) ? value : new Intl.DateTimeFormat('it-IT', { dateStyle:'long', timeStyle:'short' }).format(parsed);
  };
  const formatSize = value => value == null ? null : new Intl.NumberFormat('it-IT', { style:'unit', unit:'megabyte', maximumFractionDigits:1 }).format(value / 1048576);

  function addMetadata(label, value) {
    if (value === null || value === undefined || value === '') return;
    const row = document.createElement('div');
    row.className = 'metadata-row';
    const term = document.createElement('dt');
    term.textContent = label;
    const detail = document.createElement('dd');
    detail.textContent = String(value);
    row.append(term, detail);
    metadataList.append(row);
  }

  function addMap(latitude, longitude) {
    const row = document.createElement('div');
    row.className = 'metadata-row';
    const term = document.createElement('dt');
    term.textContent = 'Posizione';
    const detail = document.createElement('dd');
    const lat = Number(latitude);
    const lon = Number(longitude);
    const span = 0.012;
    const south = Math.max(-90, lat - span);
    const north = Math.min(90, lat + span);
    const west = Math.max(-180, lon - span);
    const east = Math.min(180, lon + span);
    const mapUrl = new URL('https://www.openstreetmap.org/export/embed.html');
    mapUrl.searchParams.set('bbox', `${west},${south},${east},${north}`);
    mapUrl.searchParams.set('layer', 'mapnik');
    mapUrl.searchParams.set('marker', `${lat},${lon}`);
    const frame = document.createElement('iframe');
    frame.className = 'map-frame';
    frame.title = `Mappa della posizione ${lat.toFixed(5)}, ${lon.toFixed(5)}`;
    frame.loading = 'lazy';
    frame.referrerPolicy = 'no-referrer';
    frame.src = mapUrl.toString();
    const coordinates = document.createElement('p');
    coordinates.className = 'map-coordinates';
    coordinates.textContent = `${lat.toFixed(6)}, ${lon.toFixed(6)}`;
    detail.append(frame, coordinates);
    row.append(term, detail);
    metadataList.append(row);
  }

  function showMetadata(data) {
    metadataList.replaceChildren();
    addMetadata('Scattata il', formatDate(data.captured));
    addMetadata('Creato il', formatDate(data.created));
    addMetadata('Modificato il', formatDate(data.modified));
    addMetadata('Fotocamera', data.camera);
    addMetadata('Obiettivo', data.lens);
    addMetadata('Dimensioni', data.dimensions);
    addMetadata('Apertura', data.aperture);
    addMetadata('Esposizione', data.exposure ? `${data.exposure}s` : null);
    addMetadata('Sensibilità', data.iso);
    addMetadata('Lunghezza focale', data.focalLength);
    addMetadata('Dimensione file', formatSize(data.size));
    if (data.latitude !== null && data.longitude !== null) addMap(data.latitude, data.longitude);
    if (!data.metadataAvailable) {
      metadataStatus.textContent = 'Per i metadati EXIF installa ExifTool. Sono mostrate le informazioni disponibili dal file.';
    } else if (metadataList.childElementCount === 0) {
      metadataStatus.textContent = 'Nessun metadato aggiuntivo trovato in questo file.';
    } else {
      metadataStatus.textContent = '';
    }
  }

  async function openViewer(item) {
    viewerStage.replaceChildren();
    metadataList.replaceChildren();
    viewerTitle.textContent = item.name;
    viewerSubtitle.textContent = dateLabel(item.date);
    metadataStatus.textContent = 'Caricamento informazioni…';
    const image = document.createElement('img');
    image.alt = item.name;
    image.src = item.fullUrl;
    viewerStage.append(image);
    viewer.showModal();
    document.body.classList.add('viewer-open');

    try {
      const response = await fetch(`metadata.php?path=${encodeURIComponent(item.path)}`);
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Metadati non disponibili.');
      if (viewer.open && viewerTitle.textContent === item.name) showMetadata(data);
    } catch (error) {
      if (viewer.open && viewerTitle.textContent === item.name) metadataStatus.textContent = error.message;
    }
  }

  function render(item) {
    let section = sections.get(item.date);
    if (!section) {
      section = document.createElement('section');
      section.className = 'day';
      const title = document.createElement('h2');
      title.textContent = dateLabel(item.date);
      const grid = document.createElement('div');
      grid.className = 'grid';
      section.append(title, grid);
      sections.set(item.date, section);
      timeline.append(section);
    }
    const card = document.createElement(item.type === 'video' ? 'div' : 'button');
    card.className = 'item' + (item.type === 'video' ? ' video' : '');
    if (item.type !== 'video') {
      card.type = 'button';
      card.setAttribute('aria-label', `Apri ${item.name} e i suoi metadati`);
      card.addEventListener('click', () => openViewer(item));
    }
    let media;
    if (item.type === 'video') {
      media = document.createElement('video');
      media.controls = true;
      media.preload = 'metadata';
      media.playsInline = true;
    } else {
      media = document.createElement('img');
      media.loading = 'lazy';
      media.decoding = 'async';
      media.alt = item.name;
      if (item.previewUrl) {
        media.src = item.previewUrl;
        media.onerror = () => {
          media.onerror = null;
          media.classList.add('preview-unavailable');
          media.removeAttribute('src');
          media.alt = `Anteprima non disponibile: ${item.name}`;
        };
      } else {
        media.src = item.url;
      }
    }
    const name = document.createElement('span');
    name.className = 'name';
    name.textContent = item.name;
    card.append(media, name);
    section.querySelector('.grid').append(card);
  }

  document.getElementById('viewer-close').addEventListener('click', () => viewer.close());
  viewer.addEventListener('close', () => {
    document.body.classList.remove('viewer-open');
    viewerStage.replaceChildren();
  });
  viewer.addEventListener('click', event => {
    if (event.target === viewer) viewer.close();
  });

  async function loadMore() {
    if (loading || finished) return;
    loading = true;
    let loadedSuccessfully = false;
    try {
      const response = await fetch(`api.php?offset=${offset}&limit=50`);
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Errore durante il caricamento.');
      data.items.forEach(render);
      offset = data.nextOffset;
      finished = !data.hasMore;
      loadedSuccessfully = true;
      if (offset === 0 && finished) {
        notice.textContent = 'Nessuna foto o video trovata nelle cartelle aaaa/mm/gg.';
        notice.className = 'empty';
      } else {
        notice.hidden = true;
      }
    } catch (error) {
      notice.textContent = error.message;
      notice.className = 'error';
    } finally {
      loading = false;
      // Keep paging while the sentinel is within the prefetch area. Image/HEIC
      // loads are independent and are never awaited before requesting the next page.
      if (loadedSuccessfully && !finished && sentinel.getBoundingClientRect().top <= window.innerHeight + 1400) {
        window.setTimeout(loadMore, 0);
      }
    }
  }

  const observer = new IntersectionObserver(entries => {
    if (entries.some(entry => entry.isIntersecting)) loadMore();
  }, { rootMargin:'1400px 0px' });
  observer.observe(sentinel);
})();
</script>
</body>
</html>
