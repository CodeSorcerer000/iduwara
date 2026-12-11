<?php
/**
 * Footer.php — shared site footer.
 * Included at the bottom of every page with:  <?php include __DIR__ . '/Footer.php'; ?>
 * All links are written relative to the site root so they work from any page.
 */
?>
    <!-- ================= FOOTER ================= -->
    <footer class="footer site-footer">
        <div class="footer-grid">
            <div class="footer-col footer-about">
                <a class="brand footer-brand" href="index.php#home">P.M.S.V. INDUWRA</a>
                <p>Bold digital experiences, thoughtful interfaces and visual stories. Made with curiosity and care.</p>
            </div>

            <nav class="footer-col" aria-label="Footer navigation">
                <h4>Explore</h4>
                <ul>
                    <li><a href="index.php#home">Home</a></li>
                    <li><a href="index.php#about">About Me</a></li>
                    <li><a href="work.php">Selected Work</a></li>
                    <li><a href="Certificate.php">Certificate</a></li>
                    <li><a href="articles.php">Articles</a></li>
                </ul>
            </nav>

            <div class="footer-col">
                <h4>Get in touch</h4>
                <ul>
                    <li><a href="index.php#contact">Contact</a></li>
                    <li><a href="index.php#appointment">Book an Appointment</a></li>
                    <li><span class="footer-location"><i class="bi bi-geo-alt"></i> Sri Lanka</span></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span class="copyright">© <span id="year"></span> INDUWRA. All rights reserved.</span>
            <a href="#home" class="back-top">BACK TO TOP <i class="bi bi-arrow-up"></i></a>
        </div>
    </footer>
