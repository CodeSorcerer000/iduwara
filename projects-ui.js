/* =============================================================================
   projects-ui.js  —  shared helpers for the "Selected Work" section
   (you normally never need to edit this file; add projects in projects.js)

   Used by: index.html (home preview), work.html (all work), project.html (article)

   Provides  window.ProjectsUI = {
     CATS, esc, findProject, hasArticle, projectUrl, cardHTML, renderMarkdown, loadArticle
   }
   ============================================================================= */
(function (global) {
  'use strict';

  /* category key -> label shown on cards, pills and the article page */
  const CATS = {
    digital: { label: 'Digital',     icon: 'bi-window' },
    visual:  { label: 'Visual',      icon: 'bi-palette' },
    ideas:   { label: 'In progress', icon: 'bi-lightbulb' }
  };
  const THEMES = { dark: 'work-card-dark', peach: 'work-card-peach', cream: 'work-card-cream' };

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
  ));

  /* Only allow http(s), mailto, tel and relative URLs (blocks javascript:, data: ...) */
  function safeUrl(u) {
    u = String(u || '').replace(/[\u0000- ]/g, '');
    const scheme = u.match(/^([a-z][a-z0-9+.-]*):/i);
    if (scheme && !/^(https?|mailto|tel)$/i.test(scheme[1])) return '#';
    return u;
  }

  /* ---------------------------------------------------------------------------
     Project helpers
     --------------------------------------------------------------------------- */
  const list = () => (Array.isArray(global.PROJECTS) ? global.PROJECTS : []);
  const findProject = (slug) => list().find((p) => p.slug === slug);
  const hasArticle = (p) => !!(p && p.article && String(p.article).trim());
  const projectUrl = (p) => 'project.html?p=' + encodeURIComponent(p.slug);
  const catLabel = (p) => (CATS[p.category] ? CATS[p.category].label : (p.category || 'Project'));

  function graphicHTML(p) {
    if (p.cover) {
      return '<div class="work-graphic work-cover"><img src="' + esc(safeUrl(p.cover)) + '" alt="" loading="lazy"></div>';
    }
    const g = p.graphic || { type: 'window', top: 'MAKE IT', bottom: 'MATTER.' };
    if (g.type === 'shapes') {
      const text = esc(g.text || 'PLAY|WITH|IDEAS').split('|').join('<br>');
      return '<div class="work-graphic graphic-shapes"><span class="shape-circle"></span><span class="shape-square"></span><span class="shape-ring"></span><b>' + text + '</b></div>';
    }
    if (g.type === 'type') {
      return '<div class="work-graphic graphic-type"><span>' + esc(g.top || 'LESS,') + '</span><strong>' + esc(g.bottom || 'BETTER.') + '</strong><i class="bi bi-plus-lg"></i></div>';
    }
    return '<div class="work-graphic graphic-window"><div class="window-bar"><b></b><b></b><b></b></div><div class="window-content"><span>' +
      esc(g.top || 'MAKE IT') + '</span><strong>' + esc(g.bottom || 'MATTER.') + '</strong><i></i></div></div>';
  }

  /* One project card.
       mode "work": cards WITH an article are real links to project.html; the
                    others open the details pop-up (handled in work.html).
       mode "home": every card is a link (article page, or work.html pop-up). */
  function cardHTML(p, num, mode) {
    const theme = THEMES[p.theme] || THEMES.dark;
    const n = String(num).padStart(2, '0');
    const inner =
      '<div class="work-card-top"><span><span class="work-num">' + n + '</span> — ' + esc(catLabel(p).toUpperCase()) + '</span>' +
      '<i class="bi bi-arrow-up-right"></i></div>' +
      graphicHTML(p) +
      '<div class="work-card-bottom"><h3>' + esc(p.title) + '</h3><span>' + esc(p.year || '') + '</span></div>' +
      (p.summary ? '<p class="work-card-summary">' + esc(p.summary) + '</p>' : '') +
      (hasArticle(p) ? '<span class="work-read"><i class="bi bi-journal-text"></i> Read the article</span>' : '');
    const cls = 'work-card ' + theme + ' work-card-link';
    const data = ' data-cat="' + esc(p.category) + '" data-slug="' + esc(p.slug) + '"';

    if (hasArticle(p)) {
      return '<a class="' + cls + '" href="' + esc(projectUrl(p)) + '"' + data + '>' + inner + '</a>';
    }
    if (mode === 'home') {
      return '<a class="' + cls + '" href="work.html?open=' + encodeURIComponent(p.slug) + '"' + data + '>' + inner + '</a>';
    }
    return '<article class="' + cls + '" tabindex="0" role="button" data-bs-toggle="modal" data-bs-target="#projectModal"' + data + '>' + inner + '</article>';
  }

  /* ---------------------------------------------------------------------------
     Tiny, safe Markdown renderer for articles
       # / ## Heading      ### Sub-heading     #### Small heading
       **bold**  *italic*  `code`  [link text](https://…)
       - bullet list       1. numbered list    > quote      ---  divider
       ```                 code block (fenced)
       ![alt text](assets/projects/x/pic.jpg "Optional caption")
       :::gallery          a row/grid of images, one ![](…) per line
       ![](…)
       :::
     All HTML in the text is escaped, so articles can never inject scripts.
     --------------------------------------------------------------------------- */
  const IMG = /^!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)\s*$/;

  function inline(text) {
    const codes = [];
    let s = esc(text).replace(/`([^`]+)`/g, (_, c) => { codes.push(c); return '\u0000' + (codes.length - 1) + '\u0000'; });
    s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, t, u) => {
      const url = safeUrl(u);
      const ext = /^https?:/i.test(url);
      return '<a href="' + url + '"' + (ext ? ' target="_blank" rel="noopener noreferrer"' : '') + '>' + t + '</a>';
    });
    s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
         .replace(/(^|[^*])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
    return s.replace(/\u0000(\d+)\u0000/g, (_, i) => '<code>' + codes[i] + '</code>');
  }

  function figure(m) {
    return '<figure class="pa-figure"><img class="pa-zoom" src="' + esc(safeUrl(m[2])) + '" alt="' + esc(m[1]) + '" loading="lazy">' +
      (m[3] ? '<figcaption>' + inline(m[3]) + '</figcaption>' : '') + '</figure>';
  }

  function renderMarkdown(src) {
    const lines = String(src || '').replace(/\u0000/g, '').replace(/\r/g, '').split('\n');
    const out = [], headings = [], usedIds = {};
    const blockStart = (l) => /^```/.test(l.trim()) || /^:::\s*gallery/i.test(l.trim()) || /^#{1,4}\s/.test(l) ||
      /^(-{3,}|\*{3,})\s*$/.test(l.trim()) || IMG.test(l.trim()) || /^>\s?/.test(l) || /^[-*]\s+/.test(l) || /^\d+[.)]\s+/.test(l);
    let i = 0;

    while (i < lines.length) {
      const line = lines[i];
      const t = line.trim();
      if (!t) { i++; continue; }

      if (/^```/.test(t)) {                                   // code block
        const buf = []; i++;
        while (i < lines.length && !/^```/.test(lines[i].trim())) buf.push(lines[i++]);
        i++;
        out.push('<pre><code>' + esc(buf.join('\n')) + '</code></pre>');
        continue;
      }
      if (/^:::\s*gallery/i.test(t)) {                        // image gallery
        const figs = []; i++;
        while (i < lines.length && !/^:::\s*$/.test(lines[i].trim())) {
          const m = lines[i].trim().match(IMG);
          if (m) figs.push(figure(m));
          i++;
        }
        i++;
        out.push('<div class="pa-gallery pa-cols-' + Math.min(Math.max(figs.length, 1), 3) + '">' + figs.join('') + '</div>');
        continue;
      }
      let m = line.match(/^(#{1,4})\s+(.*?)\s*#*\s*$/);       // heading
      if (m) {
        const level = Math.max(2, m[1].length);               // the page title is already the <h1>
        let id = m[2].toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'section';
        usedIds[id] = (usedIds[id] || 0) + 1;
        if (usedIds[id] > 1) id += '-' + usedIds[id];
        if (level === 2) headings.push({ id: id, text: m[2].replace(/[*`]/g, '') });
        out.push('<h' + level + ' id="' + id + '">' + inline(m[2]) + '</h' + level + '>');
        i++; continue;
      }
      if (/^(-{3,}|\*{3,})\s*$/.test(t)) { out.push('<hr>'); i++; continue; }
      if ((m = t.match(IMG))) { out.push(figure(m)); i++; continue; }

      if (/^>\s?/.test(line)) {                               // quote
        const buf = [];
        while (i < lines.length && /^>\s?/.test(lines[i])) buf.push(lines[i++].replace(/^>\s?/, ''));
        out.push('<blockquote>' + inline(buf.join(' ')) + '</blockquote>');
        continue;
      }
      if (/^[-*]\s+/.test(line) || /^\d+[.)]\s+/.test(line)) { // lists
        const ordered = /^\d/.test(line);
        const re = ordered ? /^\d+[.)]\s+/ : /^[-*]\s+/;
        const items = [];
        while (i < lines.length && re.test(lines[i])) items.push('<li>' + inline(lines[i++].replace(re, '')) + '</li>');
        out.push((ordered ? '<ol>' : '<ul>') + items.join('') + (ordered ? '</ol>' : '</ul>'));
        continue;
      }
      const buf = [];                                         // paragraph
      while (i < lines.length && lines[i].trim() && !(buf.length && blockStart(lines[i]))) buf.push(lines[i++].trim());
      out.push('<p>' + inline(buf.join(' ')) + '</p>');
    }

    const words = String(src || '').replace(/```[\s\S]*?```/g, ' ').replace(/!\[[^\]]*\]\([^)]*\)/g, ' ')
      .split(/\s+/).filter((w) => /\w/.test(w)).length;
    return { html: out.join('\n'), headings: headings, minutes: Math.max(1, Math.round(words / 200)) };
  }

  /* article = "projects/my-project.md" (a Markdown file)  OR  the Markdown text itself */
  function loadArticle(p) {
    const a = String(p.article || '').trim();
    if (/^[\w\-./]+\.(md|markdown|txt)$/i.test(a)) {
      return fetch(a, { cache: 'no-cache' }).then((r) => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.text();
      });
    }
    return Promise.resolve(a);
  }

  global.ProjectsUI = {
    CATS: CATS, esc: esc, safeUrl: safeUrl, findProject: findProject, hasArticle: hasArticle,
    projectUrl: projectUrl, catLabel: catLabel, cardHTML: cardHTML, renderMarkdown: renderMarkdown, loadArticle: loadArticle
  };
})(window);
