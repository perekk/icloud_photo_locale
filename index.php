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
    header { position:sticky; top:0; z-index:5; padding:16px max(22px,calc((100vw - 1440px)/2)); background:rgba(246,245,241,.94); backdrop-filter:blur(14px); border-bottom:1px solid #e8e6df }
    header h1 { margin:0; font-size:22px; letter-spacing:-.03em }
    header p { margin:2px 0 0; color:var(--muted); font-size:13px }
    .app-layout { display:grid; grid-template-columns:220px minmax(0,1fr); gap:28px; max-width:1440px; margin:auto; padding:24px 22px 60px; align-items:start }
    .archive-nav { position:sticky; top:100px; max-height:calc(100dvh - 120px); overflow:auto; overscroll-behavior:contain; padding:16px 14px; border:1px solid #e8e6df; border-radius:14px; background:rgba(255,255,255,.82) }
    .archive-nav h2 { margin:0 0 12px; font-size:13px; letter-spacing:.04em; text-transform:uppercase; color:var(--muted) }
    .year-group { margin:0 0 8px }
    .year-toggle { width:100%; display:flex; justify-content:space-between; align-items:center; padding:8px 9px; border:0; border-radius:8px; background:transparent; color:var(--ink); font:inherit; font-weight:700; text-align:left; cursor:pointer }
    .year-toggle:hover,.month-link:hover { background:#f0efe9 }
    .month-list { display:grid; gap:2px; padding:2px 0 8px 12px }
    .month-link { padding:6px 9px; border:0; border-radius:7px; background:transparent; color:var(--muted); font:inherit; font-size:13px; text-align:left; cursor:pointer }
    .month-link.active { background:#e9eee5; color:var(--accent); font-weight:700 }
    main { min-width:0; padding:4px 0 0 }
    .day { margin:0 0 32px; scroll-margin-top:94px }
    .day h2 { margin:0 0 13px; font-size:17px; font-weight:650; letter-spacing:-.02em }
    .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:12px }
    .item { position:relative; display:block; width:100%; overflow:hidden; padding:0; border:0; border-radius:12px; background:#e9e7e1; aspect-ratio:1/1; cursor:pointer; text-align:left; color:inherit }
    .item img,.item video { display:block; width:100%; height:100%; object-fit:cover }
    .item:focus-visible { outline:3px solid var(--accent); outline-offset:3px }
    .item .live-motion,.item .video-motion { position:absolute; inset:0; z-index:1; opacity:0; transition:opacity .15s ease; pointer-events:none }
    .item.live-playing .live-motion,.item.video-playing .video-motion { opacity:1 }
    .item.live-playing .live-cover,.item.video-playing .video-cover { opacity:0 }
    .video-duration { position:absolute; right:8px; bottom:8px; z-index:3; padding:2px 6px; border-radius:5px; background:rgba(0,0,0,.72); color:#fff; font-size:11px; font-variant-numeric:tabular-nums; line-height:1.5; pointer-events:none }
    .live-badge { position:absolute; top:9px; right:9px; z-index:3; display:grid; place-items:center; width:27px; height:27px; border-radius:50%; background:rgba(0,0,0,.48); color:white; pointer-events:none; transition:opacity .15s ease }
    .live-badge svg { width:17px; height:17px; fill:none; stroke:currentColor; stroke-width:1.7 }
    .item.live-playing .live-badge { opacity:0 }
    .name { position:absolute; inset:auto 0 0; z-index:2; padding:26px 10px 8px; color:white; font-size:12px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; background:linear-gradient(transparent,rgba(0,0,0,.62)); pointer-events:none }
    .empty,.error,.loading { text-align:center; color:var(--muted); padding:55px 20px }
    .error { color:#9b3939 }
    #sentinel { height:1px }
    dialog.viewer { width:min(1120px,calc(100vw - 36px)); height:min(850px,calc(100dvh - 36px)); max-width:none; max-height:none; padding:0; border:0; border-radius:20px; overflow:hidden; background:var(--card); color:var(--ink); box-shadow:0 24px 80px rgba(0,0,0,.3) }
    dialog.viewer::backdrop { background:rgba(20,20,18,.72); backdrop-filter:blur(5px) }
    .viewer-layout { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(0,.75fr); width:100%; height:100%; min-height:0 }
    .viewer-stage { display:flex; align-items:center; justify-content:center; min-width:0; min-height:0; overflow:hidden; padding:24px; background:#171715 }
    .viewer-stage img,.viewer-stage video { display:block; max-width:100%; max-height:100%; min-height:0; object-fit:contain }
    .viewer-stage > video { width:100%; height:100%; }
    .live-view { position:relative; display:flex; align-items:center; justify-content:center; width:100%; height:100%; min-width:0; min-height:0; overflow:hidden }
    .live-view img,.live-view video { position:absolute; inset:0; width:100%; height:100%; object-fit:contain; transition:opacity .18s ease }
    .live-view video { opacity:0; pointer-events:none }
    .live-view.live-playing img { opacity:0 }
    .live-view.live-playing video { opacity:1 }
    .viewer-info { position:relative; min-width:0; min-height:0; overflow-x:hidden; overflow-y:auto; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; padding:28px 25px 24px }
    .viewer-close { position:sticky; float:right; top:0; z-index:3; display:grid; place-items:center; width:38px; height:38px; margin:-10px -8px 0 8px; border:0; border-radius:50%; background:#f0efeb; color:var(--ink); font-size:23px; cursor:pointer }
    .viewer-info h2 { margin:5px 48px 4px 0; font-size:19px; line-height:1.3; overflow-wrap:anywhere }
    .viewer-subtitle { margin:0 0 23px; color:var(--muted); font-size:13px }
    .metadata-status { color:var(--muted); font-size:13px; margin:0 0 14px }
    .metadata-list { display:grid; gap:0; margin:0 }
    .metadata-row { padding:12px 0; border-top:1px solid #ecebe6 }
    .metadata-row dt { margin:0 0 3px; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.07em; text-transform:uppercase }
    .metadata-row dd { margin:0; overflow-wrap:anywhere; font-size:14px }
    .map-frame { display:block; width:100%; height:230px; margin-top:10px; border:0; border-radius:12px; background:#e9e7e1 }
    .map-coordinates { margin:7px 0 0; color:var(--muted); font-size:12px }
    @media(max-width:850px) {
      .app-layout { grid-template-columns:1fr; gap:14px; padding:16px 14px 40px }
      .archive-nav { top:76px; z-index:3; max-height:34vh; padding:10px 12px }
      .archive-nav h2 { margin-bottom:5px }
      main { padding:0 }
      .grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px }
      .item { border-radius:8px }
      header { padding:13px 15px }
      dialog.viewer { width:calc(100vw - 20px); height:calc(100dvh - 20px); border-radius:14px }
      .viewer-layout { grid-template-columns:minmax(0,1fr); grid-template-rows:minmax(180px,42dvh) minmax(0,1fr) }
      .viewer-stage { padding:12px }
      .viewer-info { padding:18px 20px 24px }
      .map-frame { height:210px }
    }
  </style>
</head>
<body>
<header><h1>Le mie foto</h1><p>Ricordi, in ordine cronologico</p></header>
<div class="app-layout">
  <nav class="archive-nav" id="archive-nav" aria-label="Archivio per anno e mese"><h2>Archivio</h2><div id="archive-tree" class="loading">Caricamento…</div></nav>
  <main>
    <div id="notice" class="<?= $ready ? 'loading' : 'error' ?>"><?= $ready ? 'Caricamento…' : 'Cartella foto non trovata o non leggibile. Imposta PHOTO_ROOT e riavvia il server.' ?></div>
    <div id="timeline"></div><div id="sentinel"></div>
  </main>
</div>
<dialog class="viewer" id="viewer" aria-label="Dettagli della foto">
  <div class="viewer-layout"><div class="viewer-stage" id="viewer-stage"></div>
    <section class="viewer-info" aria-labelledby="viewer-title"><button class="viewer-close" id="viewer-close" type="button" aria-label="Chiudi">×</button>
      <h2 id="viewer-title"></h2><p class="viewer-subtitle" id="viewer-subtitle"></p><p class="metadata-status" id="metadata-status" aria-live="polite">Caricamento informazioni…</p><dl class="metadata-list" id="metadata-list"></dl>
    </section>
  </div>
</dialog>
<script>
(() => {
  const ready = <?= $ready ? 'true' : 'false' ?>;
  if (!ready) return;
  const timeline = document.getElementById('timeline'), notice = document.getElementById('notice'), sentinel = document.getElementById('sentinel'), tree = document.getElementById('archive-tree');
  const viewer = document.getElementById('viewer'), viewerStage = document.getElementById('viewer-stage'), viewerInfo = document.querySelector('.viewer-info');
  const viewerTitle = document.getElementById('viewer-title'), viewerSubtitle = document.getElementById('viewer-subtitle'), metadataStatus = document.getElementById('metadata-status'), metadataList = document.getElementById('metadata-list');
  let offset = 0, loading = false, finished = false;
  const sections = new Map(), renderedPaths = new Set(), monthNames = new Intl.DateTimeFormat('it-IT', {month:'long'});
  const dateLabel = value => new Intl.DateTimeFormat('it-IT', {weekday:'long',day:'numeric',month:'long',year:'numeric'}).format(new Date(value+'T12:00:00'));
  const formatDate = value => { if (!value) return null; const parsed = new Date(value.replace(/^([0-9]{4}):([0-9]{2}):([0-9]{2})/,'$1-$2-$3')); return Number.isNaN(parsed.getTime()) ? value : new Intl.DateTimeFormat('it-IT',{dateStyle:'long',timeStyle:'short'}).format(parsed); };
  const formatSize = value => value == null ? null : new Intl.NumberFormat('it-IT',{style:'unit',unit:'megabyte',maximumFractionDigits:1}).format(value/1048576);
  const liveBadgeMarkup = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="6.8"/><circle cx="12" cy="12" r="10.5"/></svg>';

  function buildArchive(yearMonths) {
    tree.replaceChildren();
    const years = Object.keys(yearMonths || {}).sort((a,b) => b.localeCompare(a));
    if (!years.length) { tree.textContent = 'Nessuna foto trovata.'; return; }
    for (const year of years) {
      const group = document.createElement('section'); group.className = 'year-group';
      const toggle = document.createElement('button'); toggle.type = 'button'; toggle.className = 'year-toggle'; toggle.setAttribute('aria-expanded','true'); toggle.textContent = `${year}　⌄`;
      const months = document.createElement('div'); months.className = 'month-list';
      for (const month of Object.keys(yearMonths[year]).sort()) {
        const link = document.createElement('button'); link.type = 'button'; link.className = 'month-link'; link.dataset.month = month;
        link.textContent = monthNames.format(new Date(Number(year),Number(month.slice(5))-1,1)); link.addEventListener('click',() => jumpToMonth(month,link)); months.append(link);
      }
      toggle.addEventListener('click',() => { const expanded = toggle.getAttribute('aria-expanded') === 'true'; toggle.setAttribute('aria-expanded',String(!expanded)); months.hidden = expanded; toggle.textContent = `${year}　${expanded ? '›' : '⌄'}`; });
      group.append(toggle,months); tree.append(group);
    }
  }
  function addMetadata(label,value) { if (value == null || value === '') return; const row=document.createElement('div'); row.className='metadata-row'; const term=document.createElement('dt'); term.textContent=label; const detail=document.createElement('dd'); detail.textContent=String(value); row.append(term,detail); metadataList.append(row); }
  function addMap(latitude,longitude) {
    const lat=Number(latitude),lon=Number(longitude); if(!Number.isFinite(lat)||!Number.isFinite(lon)||Math.abs(lat)>90||Math.abs(lon)>180)return;
    const row=document.createElement('div'); row.className='metadata-row'; const term=document.createElement('dt'); term.textContent='Posizione'; const detail=document.createElement('dd'); const span=.012;
    const url=new URL('https://www.openstreetmap.org/export/embed.html'); url.searchParams.set('bbox',`${Math.max(-180,lon-span)},${Math.max(-90,lat-span)},${Math.min(180,lon+span)},${Math.min(90,lat+span)}`); url.searchParams.set('layer','mapnik'); url.searchParams.set('marker',`${lat},${lon}`);
    const frame=document.createElement('iframe'); frame.className='map-frame'; frame.title='Posizione della foto'; frame.loading='lazy'; frame.src=url.toString(); const coords=document.createElement('p'); coords.className='map-coordinates'; coords.textContent=`${lat.toFixed(6)}, ${lon.toFixed(6)}`; detail.append(frame,coords); row.append(term,detail); metadataList.append(row);
  }
  function showMetadata(data) {
    metadataList.replaceChildren(); addMetadata('Scattata il',formatDate(data.captured)); addMetadata('Creato il',formatDate(data.created)); addMetadata('Modificato il',formatDate(data.modified));
    addMetadata('Fotocamera',data.camera); addMetadata('Obiettivo',data.lens); addMetadata('Dimensioni',data.dimensions); addMetadata('Apertura',data.aperture); addMetadata('Esposizione',data.exposure ? `${data.exposure}s` : null); addMetadata('Sensibilità',data.iso); addMetadata('Lunghezza focale',data.focalLength); addMetadata('Dimensione file',formatSize(data.size));
    if(data.latitude!=null&&data.longitude!=null)addMap(data.latitude,data.longitude); metadataStatus.textContent=!data.metadataAvailable?'Per i metadati EXIF installa ExifTool.':metadataList.childElementCount?'':'Nessun metadato aggiuntivo trovato.';
  }
  function playMotion(card,video,className) { card.classList.add(className); video.play().catch(()=>card.classList.remove(className)); }
  function stopMotion(card,video,className) { video.pause(); try{video.currentTime=0;}catch(_){} card.classList.remove(className); }
  function configureHoverVideo(card,video,className) {
    card.addEventListener('pointerenter',event=>{if(event.pointerType==='mouse')playMotion(card,video,className);});
    card.addEventListener('pointerleave',()=>stopMotion(card,video,className));
    card.addEventListener('focus',()=>playMotion(card,video,className)); card.addEventListener('blur',()=>stopMotion(card,video,className));
  }
  async function openViewer(item) {
    viewerStage.replaceChildren(); metadataList.replaceChildren(); viewerInfo.scrollTop=0; viewerTitle.textContent=item.name; viewerSubtitle.textContent=dateLabel(item.date); metadataStatus.textContent='Caricamento informazioni…';
    if(item.liveVideoUrl) {
      const live=document.createElement('div'); live.className='live-view'; live.tabIndex=0; const image=document.createElement('img'); image.alt=item.name; image.src=item.previewUrl||item.fullUrl;
      const video=document.createElement('video'); video.src=item.liveVideoUrl; video.muted=true; video.loop=true; video.playsInline=true; video.preload='metadata'; live.append(image,video); configureHoverVideo(live,video,'live-playing'); viewerStage.append(live);
    } else if(item.type==='video') {
      const video=document.createElement('video'); video.src=item.url; video.poster=item.previewUrl||''; video.controls=true; video.autoplay=true; video.playsInline=true; video.preload='auto'; viewerStage.append(video);
    } else { const image=document.createElement('img'); image.alt=item.name; image.src=item.previewUrl||item.fullUrl; viewerStage.append(image); }
    if(!viewer.open)viewer.showModal();
    try { const response=await fetch(`metadata.php?path=${encodeURIComponent(item.path)}`); const data=await response.json(); if(!response.ok)throw new Error(data.error||'Metadati non disponibili.'); if(viewer.open&&viewerTitle.textContent===item.name)showMetadata(data); }
    catch(error){if(viewer.open&&viewerTitle.textContent===item.name)metadataStatus.textContent=error.message;}
  }
  function makeVideo(url,className) { const video=document.createElement('video'); video.className=className; video.src=url; video.muted=true; video.loop=true; video.playsInline=true; video.preload='metadata'; return video; }
  function formatDuration(seconds) { if(!Number.isFinite(seconds)||seconds<0)return ''; seconds=Math.floor(seconds); const h=Math.floor(seconds/3600),m=Math.floor((seconds%3600)/60),s=seconds%60; return h?`${h}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`:`${m}:${String(s).padStart(2,'0')}`; }

  function render(item) {
    if(renderedPaths.has(item.path))return; renderedPaths.add(item.path); const monthKey=item.date.slice(0,7); let section=sections.get(monthKey);
    if(!section){section=document.createElement('section');section.className='day';section.id=`month-${monthKey}`;section.dataset.month=monthKey;const title=document.createElement('h2');title.textContent=dateLabel(item.date);const grid=document.createElement('div');grid.className='grid';section.append(title,grid);sections.set(monthKey,section);timeline.append(section);}
    const card=document.createElement('button');card.type='button';card.className='item'+(item.type==='video'?' video-item':'');card.setAttribute('aria-label',`Apri ${item.name}`);card.addEventListener('click',()=>openViewer(item));
    if(item.type==='video') {
      const cover=document.createElement('img');cover.className='video-cover';cover.loading='lazy';cover.decoding='async';cover.alt=item.name;cover.src=item.previewUrl;
      cover.addEventListener('error',()=>{cover.alt=`Anteprima non disponibile: ${item.name}`;cover.removeAttribute('src');},{once:true});card.append(cover);
      const motion=makeVideo(item.url,'video-motion');card.append(motion);configureHoverVideo(card,motion,'video-playing');
      const duration=document.createElement('span');duration.className='video-duration';duration.textContent='…';card.append(duration);
      motion.addEventListener('loadedmetadata',()=>{duration.textContent=formatDuration(motion.duration)||'—';});
      motion.addEventListener('error',()=>{duration.textContent='';});
    } else {
      const cover=document.createElement('img');cover.className='live-cover';cover.loading='lazy';cover.decoding='async';cover.alt=item.name;cover.src=item.previewUrl||item.url;
      cover.addEventListener('error',()=>{cover.alt=`Anteprima non disponibile: ${item.name}`;cover.removeAttribute('src');},{once:true});card.append(cover);
      if(item.liveVideoUrl){const motion=makeVideo(item.liveVideoUrl,'live-motion');card.append(motion);configureHoverVideo(card,motion,'live-playing');const badge=document.createElement('span');badge.className='live-badge';badge.setAttribute('aria-label','Live Photo');badge.innerHTML=liveBadgeMarkup;card.append(badge);}
    }
    const name=document.createElement('span');name.className='name';name.textContent=item.name;card.append(name);section.querySelector('.grid').append(card);
  }
  async function fetchPage(params){const response=await fetch(`api.php?${params}`);const data=await response.json();if(!response.ok)throw new Error(data.error||'Errore durante il caricamento.');return data;}
  async function jumpToMonth(month,button){document.querySelectorAll('.month-link.active').forEach(el=>el.classList.remove('active'));button.classList.add('active');try{let pageOffset=0,more=true;while(more){const data=await fetchPage(new URLSearchParams({month,offset:String(pageOffset),limit:'1000'}));data.items.forEach(render);pageOffset=data.nextOffset;more=data.hasMore;}document.getElementById(`month-${month}`)?.scrollIntoView({behavior:'smooth',block:'start'});}catch(error){notice.hidden=false;notice.textContent=error.message;notice.className='error';}}
  document.getElementById('viewer-close').addEventListener('click',()=>viewer.close());
  viewer.addEventListener('close',()=>{viewerStage.querySelectorAll('video').forEach(video=>{video.pause();video.removeAttribute('src');video.load();});viewerStage.replaceChildren();});
  viewer.addEventListener('click',event=>{if(event.target===viewer)viewer.close();});

  async function loadMore(){if(loading||finished)return;loading=true;try{const data=await fetchPage(new URLSearchParams({offset:String(offset),limit:'30'}));data.items.forEach(render);if(data.yearMonths)buildArchive(data.yearMonths);offset=data.nextOffset;finished=!data.hasMore;if(offset===0&&finished){notice.textContent='Nessuna foto o video trovata nelle cartelle aaaa/mm/gg.';notice.className='empty';}else notice.hidden=true;}catch(error){notice.textContent=error.message;notice.className='error';}finally{loading=false;requestAnimationFrame(checkMore);}}
  function checkMore(){if(loading||finished)return;if(sentinel.getBoundingClientRect().top<=window.innerHeight+700)loadMore();}
  const observer=new IntersectionObserver(entries=>{if(entries.some(entry=>entry.isIntersecting))loadMore();},{rootMargin:'700px 0px'});observer.observe(sentinel);window.addEventListener('scroll',checkMore,{passive:true});window.addEventListener('resize',checkMore);requestAnimationFrame(checkMore);
})();
</script>
</body>
</html>
