<?php
/**
 * articles.php — ICT articles, fetched and displayed automatically.
 *
 * Source : the public dev.to API (no API key needed), one request per ICT topic.
 * Cache  : results are cached in /cache for 1 hour so the page stays fast.
 * Backup : if the API is unreachable and no cache exists, built-in sample
 *          articles are shown so the page is never empty.
 */

$pageTitle = 'Articles — P.M.S.V. INDUWRA';

/* ---------------- Settings ---------------- */
const CACHE_TTL   = 3600;   // seconds to keep fetched articles
const PER_TOPIC   = 12;     // articles fetched per topic
const PER_PAGE    = 9;      // articles shown per page

// topic slug => [label, dev.to tag, icon]
$topics = [
    'all'           => ['All ICT',        null,            'bi-grid'],
    'webdev'        => ['Web Development','webdev',        'bi-window'],
    'programming'   => ['Programming',    'programming',   'bi-code-slash'],
    'networking'    => ['Networking',     'networking',    'bi-diagram-3'],
    'cybersecurity' => ['Cyber Security', 'cybersecurity', 'bi-shield-lock'],
    'ai'            => ['AI',             'ai',            'bi-cpu'],
    'cloud'         => ['Cloud',          'cloud',         'bi-cloud'],
    'database'      => ['Databases',      'database',      'bi-database'],
];

/* ---------------- Helpers ---------------- */
require_once __DIR__ . '/lib.php';

/** Fetch (or load from cache) the articles for one dev.to tag. */
function fetch_topic(string $tag): array {
    $dir  = __DIR__ . '/cache';
    $file = $dir . '/articles_v2_' . preg_replace('/[^a-z0-9_-]/i', '', $tag) . '.json';

    $fresh = is_file($file) && (time() - filemtime($file) < CACHE_TTL);
    if ($fresh) {
        $cached = json_decode((string)file_get_contents($file), true);
        if (is_array($cached)) return $cached;
    }

    $url  = 'https://dev.to/api/articles?per_page=' . PER_TOPIC . '&tag=' . urlencode($tag);
    $json = http_get($url);
    $data = $json ? json_decode($json, true) : null;

    if (is_array($data)) {
        $items = [];
        foreach ($data as $a) {
            if (empty($a['title']) || empty($a['url'])) continue;
            $items[] = [
                'id'      => (int)($a['id'] ?? 0),
                'title'   => $a['title'],
                'excerpt' => $a['description'] ?? '',
                'url'     => $a['url'],
                'image'   => $a['cover_image'] ?: ($a['social_image'] ?? ''),
                'author'  => $a['user']['name'] ?? 'Unknown',
                'date'    => $a['published_at'] ?? '',
                'minutes' => (int)($a['reading_time_minutes'] ?? 0),
                'tags'    => is_array($a['tag_list'] ?? null)
                                ? $a['tag_list']
                                : array_filter(array_map('trim', explode(',', (string)($a['tag_list'] ?? '')))),
                'topic'   => $tag,
            ];
        }
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents($file, json_encode($items), LOCK_EX);
        return $items;
    }

    // API failed: serve stale cache if we have any
    if (is_file($file)) {
        $stale = json_decode((string)file_get_contents($file), true);
        if (is_array($stale)) return $stale;
    }
    return [];
}

/* ---------------- Gather articles ---------------- */
$topic = $_GET['topic'] ?? 'all';
if (!isset($topics[$topic])) $topic = 'all';
$q    = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$articles = [];
if ($topic === 'all') {
    foreach ($topics as $slug => [$label, $tag]) {
        if ($tag) $articles = array_merge($articles, fetch_topic($tag));
    }
} else {
    $articles = fetch_topic($topics[$topic][1]);
}

// remove duplicates (same article tagged with several topics)
$seen = [];
$articles = array_values(array_filter($articles, function ($a) use (&$seen) {
    if (isset($seen[$a['url']])) return false;
    return $seen[$a['url']] = true;
}));

// newest first
usort($articles, fn($a, $b) => strcmp($b['date'], $a['date']));

// offline backup so the page is never empty
$usingBackup = false;
if (!$articles) {
    $usingBackup = true;
    $articles = [
        ['title'=>'What is ICT? Information and Communication Technology explained','excerpt'=>'A beginner-friendly overview of the hardware, software, networks and people that make up ICT.','url'=>'https://en.wikipedia.org/wiki/Information_and_communications_technology','image'=>'','author'=>'Wikipedia','date'=>'','minutes'=>5,'tags'=>['ict','basics'],'topic'=>'webdev'],
        ['title'=>'How the Internet works','excerpt'=>'From IP addresses to DNS and routing: how data travels across the world.','url'=>'https://en.wikipedia.org/wiki/Internet','image'=>'','author'=>'Wikipedia','date'=>'','minutes'=>8,'tags'=>['networking','internet'],'topic'=>'networking'],
        ['title'=>'Introduction to computer security','excerpt'=>'Core ideas behind protecting systems, networks and data from attack.','url'=>'https://en.wikipedia.org/wiki/Computer_security','image'=>'','author'=>'Wikipedia','date'=>'','minutes'=>10,'tags'=>['cybersecurity'],'topic'=>'cybersecurity'],
    ];
}

// search filter
if ($q !== '') {
    $articles = array_values(array_filter($articles, function ($a) use ($q) {
        $hay = mb_strtolower($a['title'] . ' ' . $a['excerpt'] . ' ' . implode(' ', $a['tags']));
        return mb_strpos($hay, mb_strtolower($q)) !== false;
    }));
}

// pagination
$total      = count($articles);
$totalPages = max(1, (int)ceil($total / PER_PAGE));
$page       = min($page, $totalPages);
$visible    = array_slice($articles, ($page - 1) * PER_PAGE, PER_PAGE);

function page_url(array $over = []): string {
    $params = array_merge($_GET, $over);
    foreach ($params as $k => $v) if ($v === '' || $v === null || ($k === 'topic' && $v === 'all') || ($k === 'page' && (int)$v === 1)) unset($params[$k]);
    return 'articles.php' . ($params ? '?' . http_build_query($params) : '');
}

include __DIR__ . '/head.php';
?>

<!-- Page header with navigation -->
<section class="hero-section articles-hero" id="home">
    <nav class="topbar" aria-label="Main navigation">
        <a class="brand" href="index.php">P.M.S.V. INDUWRA</a>

        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>

        <div class="nav-links" id="navLinks">
            <a class="nav-link" href="index.php#home">Home</a>
            <a class="nav-link" href="index.php#about">About Me</a>
            <a class="nav-link" href="work.php">Selected Work</a>
            <a class="nav-link" href="Certificate.php">Certificate</a>
            <a class="nav-link active" href="articles.php">Articles</a>
            <a class="nav-link" href="index.php#contact">Contact</a>
        </div>

        <a class="contact-pill" href="index.php#appointment">Appointment</a>
    </nav>

    <div class="articles-hero-copy">
        <p class="eyebrow"><span class="eyebrow-dot"></span> ARTICLES</p>
        <h1>ICT stories,<br><em>updated automatically.</em></h1>
        <p>Fresh reading on web development, networks, security, AI and more. New articles appear here on their own, no manual updates needed.</p>
    </div>
</section>

<main class="site-content">
    <section class="articles-section" id="articles">
        <div class="section-kicker">ARTICLES / ICT</div>

        <!-- Topic filters + search -->
        <div class="articles-toolbar">
            <div class="topic-pills" role="navigation" aria-label="Article topics">
                <?php foreach ($topics as $slug => [$label, $tag, $icon]): ?>
                    <a class="topic-pill<?= $slug === $topic ? ' active' : '' ?>"
                       href="<?= e(page_url(['topic' => $slug, 'page' => 1])) ?>">
                        <i class="bi <?= e($icon) ?>"></i> <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form class="article-search" method="get" action="articles.php" role="search">
                <?php if ($topic !== 'all'): ?><input type="hidden" name="topic" value="<?= e($topic) ?>"><?php endif; ?>
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search articles…" aria-label="Search articles">
            </form>
        </div>

        <?php if ($usingBackup): ?>
            <p class="articles-notice"><i class="bi bi-wifi-off"></i> Live articles couldn't be loaded right now, so a few starter links are shown. Refresh in a moment to try again.</p>
        <?php endif; ?>

        <p class="articles-count"><?= $total ?> article<?= $total === 1 ? '' : 's' ?><?= $q !== '' ? ' matching “' . e($q) . '”' : '' ?></p>

        <?php if (!$visible): ?>
            <div class="articles-empty">
                <i class="bi bi-journal-x"></i>
                <h3>No articles found</h3>
                <p>Try another topic or a different search word.</p>
                <a class="underlined-link" href="articles.php">Clear filters <i class="bi bi-arrow-up-right"></i></a>
            </div>
        <?php else: ?>
            <div class="articles-grid">
                <?php foreach ($visible as $a):
                    $local = !empty($a['id']);
                    $href  = $local ? 'article.php?id=' . (int)$a['id'] : $a['url'];
                    $ext   = $local ? '' : ' target="_blank" rel="noopener noreferrer"';
                    $date = $a['date'] ? date('M j, Y', strtotime($a['date'])) : '';
                ?>
                <article class="article-card">
                    <a class="article-media" href="<?= e($href) ?>"<?= $ext ?> tabindex="-1" aria-hidden="true">
                        <?php if ($a['image']): ?>
                            <img src="<?= e($a['image']) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="article-placeholder"><i class="bi bi-journal-code"></i></span>
                        <?php endif; ?>
                    </a>
                    <div class="article-body">
                        <div class="article-meta">
                            <?php if ($date): ?><span><?= e($date) ?></span><?php endif; ?>
                            <?php if ($a['minutes']): ?><span><?= (int)$a['minutes'] ?> min read</span><?php endif; ?>
                        </div>
                        <h3><a href="<?= e($href) ?>"<?= $ext ?>><?= e($a['title']) ?></a></h3>
                        <?php if ($a['excerpt']): ?><p><?= e($a['excerpt']) ?></p><?php endif; ?>
                        <div class="article-tags">
                            <?php foreach (array_slice($a['tags'], 0, 3) as $t): ?>
                                <span>#<?= e($t) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="article-foot">
                            <span class="article-author"><i class="bi bi-person-circle"></i> <?= e($a['author']) ?></span>
                            <a class="article-read" href="<?= e($href) ?>"<?= $ext ?>>Read <i class="bi bi-arrow-up-right"></i></a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <nav class="articles-pager" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= e(page_url(['page' => $page - 1])) ?>"><i class="bi bi-arrow-left"></i> Prev</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a class="<?= $i === $page ? 'active' : '' ?>" href="<?= e(page_url(['page' => $i])) ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e(page_url(['page' => $page + 1])) ?>">Next <i class="bi bi-arrow-right"></i></a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        <?php endif; ?>

        <p class="articles-credit">Articles are provided by the <a href="https://dev.to" target="_blank" rel="noopener noreferrer">DEV Community</a> and belong to their authors. Each article links back to its original source.</p>
    </section>

    <?php include __DIR__ . '/Footer.php'; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="main.js"></script>
</body>
</html>
