<?php
/**
 * site_data.php — data layer shared by the public pages and admin.php.
 *
 *  - Selected Work projects  → stored in data/work.json   (falls back to the defaults below)
 *  - Certificates            → PDF files in /certificates + certificates/certificates.json
 *
 * You normally never edit this file: use admin.php instead.
 */
declare(strict_types=1);

/* ------------------------------------------------------------------ */
/*  Storage folder                                                     */
/* ------------------------------------------------------------------ */

/** The private data folder (blocked from the web by .htaccess). Created on first use. */
function data_dir(): string {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    return $dir;
}

function read_json_file(string $path): ?array {
    if (!is_file($path)) return null;
    $data = json_decode((string)file_get_contents($path), true);
    return is_array($data) ? $data : null;
}

function write_json_file(string $path, array $data): bool {
    return file_put_contents(
        $path,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    ) !== false;
}

/* ------------------------------------------------------------------ */
/*  Selected Work                                                      */
/* ------------------------------------------------------------------ */

function work_categories(): array {
    return [
        'all'     => ['All work',     'bi-grid'],
        'digital' => ['Digital',      'bi-window'],
        'visual'  => ['Visual',       'bi-palette'],
        'ideas'   => ['In progress',  'bi-lightbulb'],
    ];
}

function work_styles(): array {
    return [
        'dark'  => 'Dark (window card)',
        'peach' => 'Peach (shapes)',
        'cream' => 'Cream (big text)',
    ];
}

/** Starter projects, used until the first save from admin.php. */
function work_defaults(): array {
    return [
        [
            'title'    => 'Digital experiences',
            'category' => 'digital',
            'year'     => '2026',
            'summary'  => 'Concept and interface work focused on clear, effortless interaction.',
            'details'  => 'A collection of interface concepts exploring how technology can feel simple. Replace this text with the real story: the problem, your role, the tools you used and the result.',
            'tags'     => ['UI', 'Concept', 'Web'],
            'link'     => '',
            'style'    => 'dark',
            'kicker'   => 'MAKE IT',
            'headline' => 'MATTER.',
        ],
        [
            'title'    => 'Visual experiments',
            'category' => 'visual',
            'year'     => '2026',
            'summary'  => 'Shape, colour and type experiments in art direction.',
            'details'  => 'Playful visual studies using bold shapes and typography. Replace this text with details about the idea, the process and where it was used.',
            'tags'     => ['Art direction', 'Graphics'],
            'link'     => '',
            'style'    => 'peach',
            'kicker'   => '',
            'headline' => "PLAY\nWITH\nIDEAS",
        ],
        [
            'title'    => 'Ideas in progress',
            'category' => 'ideas',
            'year'     => '2026',
            'summary'  => 'Research and learning projects that are still taking shape.',
            'details'  => 'Work that is still evolving: research, prototypes and learning notes. Replace this text as the project grows.',
            'tags'     => ['Research', 'Learning'],
            'link'     => '',
            'style'    => 'cream',
            'kicker'   => 'LESS,',
            'headline' => 'BETTER.',
        ],
        [
            'title'    => 'Portfolio website',
            'category' => 'digital',
            'year'     => '2026',
            'summary'  => 'This site: a responsive PHP portfolio with an automatic ICT articles section.',
            'details'  => 'Built with PHP, Bootstrap and custom CSS. It includes an articles page that fetches ICT articles automatically and lets visitors read them directly on the site.',
            'tags'     => ['PHP', 'CSS', 'JavaScript'],
            'link'     => 'index.php',
            'style'    => 'dark',
            'kicker'   => 'BUILT',
            'headline' => 'WITH CARE.',
        ],
    ];
}

/** Make sure a project has every field, with safe values. */
function normalize_project(array $p): array {
    $cats = work_categories();
    $out = [
        'title'    => trim((string)($p['title'] ?? '')),
        'category' => (string)($p['category'] ?? 'digital'),
        'year'     => trim((string)($p['year'] ?? '')),
        'summary'  => trim((string)($p['summary'] ?? '')),
        'details'  => trim((string)($p['details'] ?? '')),
        'tags'     => array_values(array_filter(array_map('trim', (array)($p['tags'] ?? [])), 'strlen')),
        'link'     => trim((string)($p['link'] ?? '')),
        'style'    => (string)($p['style'] ?? 'dark'),
        'kicker'   => trim((string)($p['kicker'] ?? '')),
        'headline' => trim(str_ireplace(['<br>', '<br/>', '<br />'], "\n", (string)($p['headline'] ?? ''))),
    ];
    if (!isset($cats[$out['category']]) || $out['category'] === 'all') $out['category'] = 'digital';
    if (!isset(work_styles()[$out['style']])) $out['style'] = 'dark';
    return $out;
}

function load_projects(): array {
    $stored = read_json_file(data_dir() . '/work.json');
    $list = $stored !== null && isset($stored['projects']) && is_array($stored['projects'])
        ? $stored['projects']
        : work_defaults();
    return array_values(array_map(fn($p) => normalize_project((array)$p), $list));
}

function save_projects(array $projects): bool {
    return write_json_file(data_dir() . '/work.json', ['projects' => array_values($projects)]);
}

/* ------------------------------------------------------------------ */
/*  Certificates                                                       */
/* ------------------------------------------------------------------ */

function cert_dir(): string {
    $dir = __DIR__ . '/certificates';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir;
}

function format_bytes(int $b): string {
    if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
    return max(1, (int)round($b / 1024)) . ' KB';
}

/**
 * Every PDF in /certificates, in display order, with its details.
 * Order: files listed in certificates.json first (in that order), then the rest A–Z.
 */
function load_certificates(): array {
    $dir  = cert_dir();
    $meta = read_json_file($dir . '/certificates.json') ?? [];

    $files = [];
    foreach (scandir($dir) ?: [] as $f) {
        if ($f[0] === '.' || !is_file("$dir/$f")) continue;
        if (strtolower(pathinfo($f, PATHINFO_EXTENSION)) !== 'pdf') continue;
        $files[] = $f;
    }
    natcasesort($files);
    $files = array_values($files);

    $ordered = [];
    foreach (array_keys($meta) as $name) {
        $i = array_search($name, $files, true);
        if ($i !== false) { $ordered[] = $name; unset($files[$i]); }
    }
    $files = array_merge($ordered, array_values($files));

    $certs = [];
    foreach ($files as $f) {
        $info  = is_array($meta[$f] ?? null) ? $meta[$f] : [];
        $title = trim((string)($info['title'] ?? ''));
        if ($title === '') {
            $title = ucwords(trim(preg_replace('/[\s_\-]+/', ' ', pathinfo($f, PATHINFO_FILENAME))));
        }
        $ts = !empty($info['date']) ? strtotime((string)$info['date']) : false;
        if (!$ts) $ts = (int)filemtime("$dir/$f");
        $certs[] = [
            'file'     => $f,
            'url'      => 'certificates/' . rawurlencode($f),
            'title'    => $title,
            'issuer'   => trim((string)($info['issuer'] ?? '')),
            'date'     => date('F Y', $ts),
            'date_iso' => date('Y-m-d', $ts),
            'size'     => format_bytes((int)filesize("$dir/$f")),
        ];
    }
    return $certs;
}

/** Save the details and the order of all certificates to certificates.json. */
function save_certificates(array $certs): bool {
    $meta = [];
    foreach ($certs as $c) {
        $meta[$c['file']] = [
            'title'  => $c['title'],
            'issuer' => $c['issuer'],
            'date'   => $c['date_iso'],
        ];
    }
    return write_json_file(cert_dir() . '/certificates.json', $meta);
}
