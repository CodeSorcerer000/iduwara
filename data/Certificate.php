<?php
/**
 * Certificate.php — lists every PDF found in the /certificates folder and lets
 * visitors view it in a pop-up viewer or download it.
 *
 * Certificates are managed from admin.php (upload, edit details, reorder, delete).
 * You can still drop PDFs straight into the "certificates" folder; they appear automatically.
 */
require_once __DIR__ . '/lib.php';

require_once __DIR__ . '/site_data.php';

$pageTitle = 'Certificates — P.M.S.V. INDUWRA';
$certs = load_certificates();
$total = count($certs);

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
            <a class="nav-link active" href="Certificate.php">Certificate</a>
            <a class="nav-link" href="articles.php">Articles</a>
            <a class="nav-link" href="index.php#contact">Contact</a>
        </div>

        <a class="contact-pill" href="index.php#appointment">Appointment</a>
    </nav>

    <div class="articles-hero-copy">
        <p class="eyebrow"><span class="eyebrow-dot"></span> CERTIFICATES</p>
        <h1>Learning that<br><em>I can prove.</em></h1>
        <p>Courses, programmes and qualifications I have completed. Open any certificate to read it here, or download the PDF.</p>
    </div>
</section>

<main class="site-content">
    <section class="articles-section" id="certificates">
        <div class="section-kicker">CERTIFICATES / PDF</div>

        <p class="articles-count"><?= $total ?> certificate<?= $total === 1 ? '' : 's' ?></p>

        <?php if (!$certs): ?>
            <div class="articles-empty">
                <i class="bi bi-patch-check"></i>
                <h3>Certificates coming soon</h3>
                <p>No certificates have been added yet. Please check back shortly.</p>
                <a class="underlined-link" href="index.php">Back to home <i class="bi bi-arrow-up-right"></i></a>
            </div>
        <?php else: ?>
            <div class="cert-grid">
                <?php foreach ($certs as $i => $c): ?>
                    <article class="cert-card">
                        <div class="cert-thumb" aria-hidden="true">
                            <span class="cert-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <i class="bi bi-patch-check"></i>
                            <span class="cert-badge">PDF</span>
                        </div>
                        <div class="cert-body">
                            <h3><?= e($c['title']) ?></h3>
                            <p class="cert-meta">
                                <?php if ($c['issuer'] !== ''): ?><span><?= e($c['issuer']) ?></span><?php endif; ?>
                                <span><?= e($c['date']) ?></span>
                                <span><?= e($c['size']) ?></span>
                            </p>
                            <div class="cert-actions">
                                <button type="button" class="cert-view"
                                        data-url="<?= e($c['url']) ?>"
                                        data-title="<?= e($c['title']) ?>">
                                    <i class="bi bi-eye"></i> View
                                </button>
                                <a class="cert-download" href="<?= e($c['url']) ?>" download>
                                    <i class="bi bi-download"></i> Download
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- PDF viewer pop-up -->
    <div class="modal fade" id="certModal" tabindex="-1" aria-labelledby="certModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content project-modal cert-modal">
                <div class="modal-header">
                    <div>
                        <span class="project-modal-meta">CERTIFICATE</span>
                        <h2 class="modal-title" id="certModalTitle"></h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <iframe id="certFrame" class="cert-frame" title="Certificate PDF" src="about:blank"></iframe>
                    <p class="cert-fallback">Can't see the certificate? Some phones can't show PDFs inside a page. Use <strong>Open in new tab</strong> or <strong>Download</strong> below.</p>
                </div>
                <div class="modal-footer">
                    <a class="underlined-link" id="certOpen" href="#" target="_blank" rel="noopener">Open in new tab <i class="bi bi-arrow-up-right"></i></a>
                    <a class="underlined-link" id="certDownload" href="#" download>Download PDF <i class="bi bi-download"></i></a>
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
  const modalEl = document.getElementById('certModal');
  if (!modalEl) return;
  const modal = new bootstrap.Modal(modalEl);
  const frame = document.getElementById('certFrame');

  document.querySelectorAll('.cert-view').forEach((btn) => {
    btn.addEventListener('click', () => {
      const url = btn.dataset.url;
      document.getElementById('certModalTitle').textContent = btn.dataset.title;
      document.getElementById('certOpen').href = url;
      document.getElementById('certDownload').href = url;
      frame.src = url + '#view=FitH';
      modal.show();
    });
  });

  // Stop loading the PDF when the pop-up closes.
  modalEl.addEventListener('hidden.bs.modal', () => { frame.src = 'about:blank'; });
});
</script>
</body>
</html>
