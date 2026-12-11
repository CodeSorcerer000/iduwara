<?php
/**
 * article.php — read a single ICT article directly on this site.
 * Usage: article.php?id=123456   (id comes from the dev.to API via articles.php)
 */
require_once __DIR__ . '/lib.php';

const ARTICLE_TTL = 86400; // cache a full article for 24 hours

function load_article(int $id): ?array {
    $dir  = __DIR__ . '/cache';
    $file = $dir . '/article_' . $id . '.json';

    if (is_file($file) && time() - filemtime($file) < ARTICLE_TTL) {
        $c = json_decode((string)file_get_contents($file), true);
        if (is_array($c)) return $c;
    }

    $json = http_get('https://dev.to/api/articles/' . $id);
    $a    = $json ? json_decode($json, true) : null;

    if (is_array($a) && !empty($a['body_html'])) {
        $tags = $a['tags'] ?? ($a['tag_list'] ?? []);
        if (is_string($tags)) $tags = array_filter(array_map('trim', explode(',', $tags)));
        $item = [
            'id'      => $id,
            'title'   => $a['title'] ?? 'Untitled',
            'html'    => sanitize_article_html($a['body_html']),
            'image'   => $a['cover_image'] ?: ($a['social_image'] ?? ''),
            'author'  => $a['user']['name'] ?? 'Unknown',
            'avatar'  => $a['user']['profile_image_90'] ?? ($a['user']['profile_image'] ?? ''),
            'date'    => $a['published_at'] ?? '',
            'minutes' => (int)($a['reading_time_minutes'] ?? 0),
            'tags'    => array_values($tags),
            'source'  => $a['canonical_url'] ?? ($a['url'] ?? ''),
        ];
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents($file, json_encode($item), LOCK_EX);
        return $item;
    }

    if (is_file($file)) { // API down: serve stale copy
        $c = json_decode((string)file_get_contents($file), true);
        if (is_array($c)) return $c;
    }
    return null;
}

$id      = (int)($_GET['id'] ?? 0);
$article = $id > 0 ? load_article($id) : null;

if (!$article) http_response_code($id > 0 ? 502 : 404);

$pageTitle = $article ? $article['title'] . ' — Articles' : 'Article not found';
include __DIR__ . '/head.php';
?>

<section class="hero-section articles-hero reader-hero" id="home">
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
</section>

<main class="site-content">
<?php if (!$article): ?>
    <section class="articles-section">
        <div class="articles-empty">
            <i class="bi bi-journal-x"></i>
            <h3>Article not available</h3>
            <p>This article couldn't be loaded right now. Please try again in a moment.</p>
            <a class="underlined-link" href="articles.php"><i class="bi bi-arrow-left"></i> Back to articles</a>
        </div>
    </section>
<?php else: ?>
    <section class="reader-section">
        <article class="reader">
            <a class="reader-back" href="articles.php"><i class="bi bi-arrow-left"></i> All articles</a>

            <div class="article-tags">
                <?php foreach (array_slice($article['tags'], 0, 5) as $t): ?><span>#<?= e($t) ?></span><?php endforeach; ?>
            </div>

            <h1 class="reader-title"><?= e($article['title']) ?></h1>

            <div class="reader-meta">
                <?php if ($article['avatar']): ?><img src="<?= e($article['avatar']) ?>" alt="" width="36" height="36"><?php endif; ?>
                <div>
                    <strong><?= e($article['author']) ?></strong>
                    <span>
                        <?= $article['date'] ? e(date('F j, Y', strtotime($article['date']))) : '' ?>
                        <?= $article['minutes'] ? ' · ' . (int)$article['minutes'] . ' min read' : '' ?>
                    </span>
                </div>
            </div>

            <?php if ($article['image']): ?>
                <img class="reader-cover" src="<?= e($article['image']) ?>" alt="">
            <?php endif; ?>

            <div class="reader-content"><?= $article['html'] /* sanitized in lib.php */ ?></div>

            <div class="reader-credit">
                <p>Written by <strong><?= e($article['author']) ?></strong> and originally published on the DEV Community. All rights belong to the author.</p>
                <?php if (preg_match('~^https?://~i', $article['source'])): ?>
                    <a class="underlined-link" href="<?= e($article['source']) ?>" target="_blank" rel="noopener noreferrer">View original article <i class="bi bi-arrow-up-right"></i></a>
                <?php endif; ?>
            </div>
        </article>
    </section>
<?php endif; ?>

    <?php include __DIR__ . '/Footer.php'; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="main.js"></script>
</body>
</html>
