<?php
/**
 * work.php — SELECTED WORK
 * The projects shown here are managed from admin.php (stored in data/work.json).
 * Starter examples live in site_data.php → work_defaults().
 */
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/site_data.php';

$pageTitle = 'Selected Work — P.M.S.V. INDUWRA';

$categories = work_categories();
$projects   = load_projects();

$cat = $_GET['category'] ?? 'all';
if (!isset($categories[$cat])) $cat = 'all';

$visible = array_values(array_filter($projects, fn($p) => $cat === 'all' || $p['category'] === $cat));

function work_url(string $c): string {
    return 'work.php' . ($c === 'all' ? '' : '?category=' . urlencode($c)) . '#projects';
}

/** Card graphic, reusing the styles from the home page. */
function work_graphic(array $p): string {
    $k = e($p['kicker']);
    $h = nl2br(e($p['headline']), false); // escaped, line breaks kept
    switch ($p['style']) {
        case 'peach':
            return '<div class="work-graphic graphic-shapes"><span class="shape-circle"></span><span class="shape-square"></span><span class="shape-ring"></span><b>' . $h . '</b></div>';
        case 'cream':
            return '<div class="work-graphic graphic-type"><span>' . $k . '</span><strong>' . $h . '</strong><i class="bi bi-plus-lg"></i></div>';
        default:
            return '<div class="work-graphic graphic-window"><div class="window-bar"><b></b><b></b><b></b></div><div class="window-content"><span>' . $k . '</span><strong>' . $h . '</strong><i></i></div></div>';
    }
}

include __DIR__ . '/head.php';
?>

<section class="hero-section articles-hero" id="home">
    <nav class="topbar" aria-label="Main navigation">
        <a class="brand" href="index.php">P.M.S.V. INDUWRA</a>
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>
        <div class="nav-links" id="navLinks">
            <a class="nav-link" href="index.php#home">Home</a>
            <a class="nav-link" href="index.php#about">About Me</a>
            <a class="nav-link active" href="work.php">Selected Work</a>
            <a class="nav-link" href="Certificate.php">Certificate</a>
            <a class="nav-link" href="articles.php">Articles</a>
            <a class="nav-link" href="index.php#contact">Contact</a>
        </div>
        <a class="contact-pill" href="index.php#appointment">Appointment</a>
    </nav>

    <div class="articles-hero-copy">
        <p class="eyebrow"><span class="eyebrow-dot"></span> SELECTED WORK</p>
        <h1>A few things<br><em>I've explored.</em></h1>
        <p>A look at the digital, visual and learning projects I've been working on. Tap any card to see more.</p>
    </div>
</section>

<main class="site-content">
    <section class="work-section work-page" id="projects">
        <div class="section-kicker">02 / SELECTED WORK</div>

        <div class="topic-pills work-filters" role="navigation" aria-label="Project categories">
            <?php foreach ($categories as $slug => [$label, $icon]): ?>
                <a class="topic-pill<?= $slug === $cat ? ' active' : '' ?>" href="<?= e(work_url($slug)) ?>">
                    <i class="bi <?= e($icon) ?>"></i> <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!$visible): ?>
            <div class="articles-empty">
                <i class="bi bi-folder2-open"></i>
                <h3>Nothing here yet</h3>
                <p>No projects in this category.</p>
                <a class="underlined-link" href="work.php">Show all work <i class="bi bi-arrow-up-right"></i></a>
            </div>
        <?php else: ?>
        <div class="work-grid">
            <?php foreach ($visible as $i => $p): ?>
            <article class="work-card work-card-<?= e($p['style']) ?> work-card-link" tabindex="0" role="button"
                     data-bs-toggle="modal" data-bs-target="#projectModal"
                     data-title="<?= e($p['title']) ?>"
                     data-category="<?= e($categories[$p['category']][0] ?? '') ?>"
                     data-year="<?= e($p['year']) ?>"
                     data-details="<?= e($p['details']) ?>"
                     data-tags="<?= e(implode(',', $p['tags'])) ?>"
                     data-link="<?= e($p['link']) ?>">
                <div class="work-card-top">
                    <span><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?> — <?= e(strtoupper($categories[$p['category']][0] ?? '')) ?></span>
                    <i class="bi bi-arrow-up-right"></i>
                </div>
                <?= work_graphic($p) ?>
                <div class="work-card-bottom"><h3><?= e($p['title']) ?></h3><span><?= e($p['year']) ?></span></div>
                <p class="work-card-summary"><?= e($p['summary']) ?></p>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="work-cta">
            <p>Have a project in mind?</p>
            <a class="underlined-link" href="index.php#contact">Let's build something great together <i class="bi bi-arrow-up-right"></i></a>
        </div>
    </section>

    <!-- Project details pop-up -->
    <div class="modal fade" id="projectModal" tabindex="-1" aria-labelledby="projectModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content project-modal">
                <div class="modal-header">
                    <div>
                        <span class="project-modal-meta" id="projectModalMeta"></span>
                        <h2 class="modal-title" id="projectModalTitle"></h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="projectModalDetails"></p>
                    <div class="article-tags" id="projectModalTags"></div>
                </div>
                <div class="modal-footer">
                    <a class="underlined-link" id="projectModalLink" href="#" hidden>Open project <i class="bi bi-arrow-up-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/Footer.php'; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('projectModal');
  if (!modal) return;

  // fill the pop-up from the clicked card's data attributes (textContent = safe)
  modal.addEventListener('show.bs.modal', (ev) => {
    const d = ev.relatedTarget.dataset;
    document.getElementById('projectModalTitle').textContent = d.title;
    document.getElementById('projectModalMeta').textContent = [d.category, d.year].filter(Boolean).join(' · ');
    document.getElementById('projectModalDetails').textContent = d.details;

    const tags = document.getElementById('projectModalTags');
    tags.innerHTML = '';
    (d.tags || '').split(',').filter(Boolean).forEach((t) => {
      const s = document.createElement('span');
      s.textContent = '#' + t.trim();
      tags.appendChild(s);
    });

    const link = document.getElementById('projectModalLink');
    const ok = d.link && /^(https?:\/\/|[\w\-./]+\.php)/i.test(d.link);
    link.hidden = !ok;
    if (ok) link.href = d.link;
  });

  // keyboard support for the cards
  document.querySelectorAll('.work-card-link').forEach((c) => {
    c.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); c.click(); }
    });
  });
});
</script>
</body>
</html>
