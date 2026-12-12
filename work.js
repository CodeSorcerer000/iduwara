/* work.js — renders the Selected Work page from projects.js */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const CATS = { digital: 'Digital', visual: 'Visual', ideas: 'In progress' };
  const THEME = { dark: 'work-card-dark', peach: 'work-card-peach', cream: 'work-card-cream' };
  const projects = Array.isArray(window.PROJECTS) ? window.PROJECTS : [];

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const safeUrl = (u) => { u = String(u || '').replace(/[\u0000-\u0020]/g, ''); const m = u.match(/^([a-z][a-z0-9+.-]*):/i); return m && !/^(https?|mailto|tel)$/i.test(m[1]) ? '#' : u; };
  const hasArticle = (p) => !!(p.article && String(p.article).trim());
  const catLabel = (p) => CATS[p.category] || p.category || 'Project';

  const grid = $('#wkGrid'), empty = $('#wkEmpty'), status = $('#wkStatus');
  const dlg = $('#wkDialog');
  let filter = 'all', lastTrigger = null;

  /* ---------- card graphics (styles live in style.css) ---------- */
  function graphic(p) {
    if (p.cover) return '<div class="work-graphic work-cover"><img src="' + esc(safeUrl(p.cover)) + '" alt="" loading="lazy"></div>';
    const g = p.graphic || {};
    if (g.type === 'shapes') {
      return '<div class="work-graphic graphic-shapes"><span class="shape-circle"></span><span class="shape-square"></span><span class="shape-ring"></span><b>' +
        esc(g.text || 'PLAY|WITH|IDEAS').split('|').join('<br>') + '</b></div>';
    }
    if (g.type === 'type') {
      return '<div class="work-graphic graphic-type"><span>' + esc(g.top || 'LESS,') + '</span><strong>' + esc(g.bottom || 'BETTER.') + '</strong><i class="bi bi-plus-lg"></i></div>';
    }
    return '<div class="work-graphic graphic-window"><div class="window-bar"><b></b><b></b><b></b></div><div class="window-content"><span>' +
      esc(g.top || 'MAKE IT') + '</span><strong>' + esc(g.bottom || 'MATTER.') + '</strong><i></i></div></div>';
  }

  function card(p, i) {
    const art = hasArticle(p);
    const inner =
      '<span class="wk-card-top"><span><span class="wk-num"></span> — ' + esc(catLabel(p)) + '</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>' +
      graphic(p) +
      '<span class="wk-card-bottom"><h3>' + esc(p.title) + '</h3><span>' + esc(p.year || '') + '</span></span>' +
      (p.summary ? '<span class="wk-card-summary">' + esc(p.summary) + '</span>' : '') +
      (art ? '<span class="wk-read"><i class="bi bi-journal-text" aria-hidden="true"></i> Read the article</span>' : '');
    const cls = 'wk-card work-card-link ' + (THEME[p.theme] || THEME.dark);
    const attrs = ' style="--i:' + i + '" data-cat="' + esc(p.category) + '" data-slug="' + esc(p.slug) + '"';
    return art
      ? '<a class="' + cls + '" href="project.html?p=' + encodeURIComponent(p.slug) + '"' + attrs + '>' + inner + '</a>'
      : '<button type="button" class="' + cls + '" aria-haspopup="dialog"' + attrs + '>' + inner + '</button>';
  }

  /* strip the old work-card-link hover rules: .wk-card handles its own */
  grid.innerHTML = projects.map(card).join('');
  const cards = [...grid.children];

  /* ---------- filtering ---------- */
  function setCounts() {
    document.querySelectorAll('[data-count]').forEach((b) => {
      const k = b.dataset.count;
      b.textContent = k === 'all' ? projects.length : projects.filter((p) => p.category === k).length;
    });
  }
  function applyFilter(cat, push) {
    filter = CATS[cat] ? cat : 'all';
    let n = 0;
    cards.forEach((c) => {
      const show = filter === 'all' || c.dataset.cat === filter;
      c.hidden = !show;
      if (show) { n++; c.querySelector('.wk-num').textContent = String(n).padStart(2, '0'); c.style.setProperty('--i', n - 1); }
    });
    document.querySelectorAll('.wk-pill').forEach((b) => {
      const on = b.dataset.filter === filter;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-pressed', String(on));
    });
    empty.hidden = n > 0;
    status.textContent = n ? 'Showing ' + n + (n === 1 ? ' project' : ' projects') : '';
    if (push) history.replaceState(null, '', filter === 'all' ? location.pathname : '?category=' + filter);
  }
  document.querySelectorAll('.wk-pill').forEach((b) => b.addEventListener('click', () => applyFilter(b.dataset.filter, true)));
  $('#wkReset').addEventListener('click', () => applyFilter('all', true));

  /* ---------- details dialog ---------- */
  function fill(p) {
    $('#wkMeta').textContent = [catLabel(p), p.year].filter(Boolean).join(' · ');
    $('#wkTitle').textContent = p.title;
    $('#wkDetails').textContent = p.details || p.summary || '';
    const facts = [];
    if (p.role) facts.push(['Role', p.role]);
    if (p.tools && p.tools.length) facts.push(['Tools', p.tools.join(', ')]);
    $('#wkFacts').innerHTML = facts.map((f) => '<div><dt>' + f[0] + '</dt><dd>' + esc(f[1]) + '</dd></div>').join('');
    $('#wkTags').innerHTML = (p.tags || []).map((t) => '<span>#' + esc(String(t).trim()) + '</span>').join('');
    const a = $('#wkOpen'), ok = p.link && /^(https?:\/\/|[\w\-./]+\.html)/i.test(p.link);
    a.hidden = !ok;
    if (ok) { a.href = safeUrl(p.link); a.firstChild.textContent = (p.linkLabel || 'Open project') + ' '; }
  }
  function openDialog(p, trigger) {
    fill(p);
    lastTrigger = trigger || null;
    if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
    document.body.classList.add('wk-lock');
    dlg.scrollTop = 0;
  }
  function closeDialog() { if (dlg.open) dlg.close(); }
  dlg.addEventListener('close', () => {
    document.body.classList.remove('wk-lock');
    if (lastTrigger) lastTrigger.focus({ preventScroll: true });
  });
  $('#wkClose').addEventListener('click', closeDialog);
  dlg.addEventListener('click', (e) => { if (e.target === dlg) closeDialog(); });   // click on the dimmed area

  grid.addEventListener('click', (e) => {
    const c = e.target.closest('button.wk-card');
    if (!c) return;
    const p = projects.find((x) => x.slug === c.dataset.slug);
    if (p) openDialog(p, c);
  });

  /* ---------- start-up: ?category=… and ?open=… ---------- */
  setCounts();
  const params = new URLSearchParams(location.search);
  applyFilter(params.get('category') || 'all', false);
  const want = projects.find((x) => x.slug === params.get('open'));
  if (want) {
    if (hasArticle(want)) location.replace('project.html?p=' + encodeURIComponent(want.slug));
    else { applyFilter('all', false); openDialog(want, grid.querySelector('[data-slug="' + CSS.escape(want.slug) + '"]')); }
  }
})();
