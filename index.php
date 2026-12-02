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
    :root { color-scheme: light; --ink:#24231f; --muted:#77756f; --paper:#f6f5f1; --card:#fff; --accent:#566b50; }
    * { box-sizing:border-box }
    body { margin:0; background:var(--paper); color:var(--ink); font:15px/1.5 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif }
    header { position:sticky; top:0; z-index:2; padding:18px max(22px,calc((100vw - 1300px)/2)); background:rgba(246,245,241,.92); backdrop-filter:blur(14px); border-bottom:1px solid #e8e6df }
    header h1 { margin:0; font-size:22px; letter-spacing:-.03em }
    header p { margin:2px 0 0; color:var(--muted); font-size:13px }
    main { max-width:1300px; margin:auto; padding:28px 22px 60px }
    .day { margin:0 0 32px }
    .day h2 { margin:0 0 13px; font-size:17px; font-weight:650; letter-spacing:-.02em }
    .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:12px }
    .item { position:relative; overflow:hidden; background:#e9e7e1; border-radius:12px; aspect-ratio:1/1; }
    .item img,.item video { display:block; width:100%; height:100%; object-fit:cover }
    .item.video { aspect-ratio:4/3; background:#24231f }
    .item video { object-fit:contain }
    .name { position:absolute; inset:auto 0 0; padding:26px 10px 8px; color:white; font-size:12px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; background:linear-gradient(transparent,rgba(0,0,0,.62)); pointer-events:none }
    .empty,.error,.loading { text-align:center; color:var(--muted); padding:55px 20px }
    .error { color:#9b3939 }
    #sentinel { height:1px }
    @media(max-width:600px) { main { padding:20px 12px 40px } .grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px } .item { border-radius:8px } header { padding:13px 15px } }
  </style>
</head>
<body>
<header><h1>Le mie foto</h1><p>Ricordi, in ordine cronologico</p></header>
<main>
  <div id="notice" class="<?= $ready ? 'loading' : 'error' ?>"><?= $ready ? 'Caricamento…' : 'Cartella foto non trovata o non leggibile. Imposta PHOTO_ROOT e riavvia il server.' ?></div>
  <div id="timeline"></div>
  <div id="sentinel"></div>
</main>
<script>
(() => {
  const ready = <?= $ready ? 'true' : 'false' ?>;
  if (!ready) return;
  const timeline = document.getElementById('timeline');
  const notice = document.getElementById('notice');
  let offset = 0, loading = false, finished = false;
  const sections = new Map();
  const dateLabel = value => new Intl.DateTimeFormat('it-IT', { weekday:'long', day:'numeric', month:'long', year:'numeric' }).format(new Date(value + 'T12:00:00'));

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
    const card = document.createElement('div');
    card.className = 'item' + (item.type === 'video' ? ' video' : '');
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
    }
    media.src = item.url;
    const name = document.createElement('span');
    name.className = 'name';
    name.textContent = item.name;
    card.append(media, name);
    section.querySelector('.grid').append(card);
  }

  async function loadMore() {
    if (loading || finished) return;
    loading = true;
    try {
      const response = await fetch(`api.php?offset=${offset}&limit=50`);
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Errore durante il caricamento.');
      data.items.forEach(render);
      offset = data.nextOffset;
      finished = !data.hasMore;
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
    }
  }

  const observer = new IntersectionObserver(entries => {
    if (entries.some(entry => entry.isIntersecting)) loadMore();
  }, { rootMargin:'700px' });
  observer.observe(document.getElementById('sentinel'));
})();
</script>
</body>
</html>
