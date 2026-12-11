<?php
require_once __DIR__ . '/lib.php';
session_start();
$flash = $_SESSION['contact_flash'] ?? null; // result of a non-JavaScript form submit
unset($_SESSION['contact_flash']);
$apptFlash = $_SESSION['appointment_flash'] ?? null;
unset($_SESSION['appointment_flash']);
$appt = require __DIR__ . '/appointment_options.php';
$apptTz = new DateTimeZone($appt['timezone']);
$apptMin = (new DateTimeImmutable('now', $apptTz))->format('Y-m-d');
$apptMax = (new DateTimeImmutable('now', $apptTz))->modify('+' . (int)$appt['max_days'] . ' days')->format('Y-m-d');

$pageTitle = 'P.M.S.V. INDUWRA — Portfolio';
include __DIR__ . '/head.php';
?>

<!-- Hero Section (Full Screen Orange) -->
<section class="hero-section" id="home">
    
    <!-- Navigation Bar -->
    <nav class="topbar" aria-label="Main navigation">
        <a class="brand" href="#home">P.M.S.V. INDUWRA</a>

        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>

        <!-- Updated Navigation Links -->
        <div class="nav-links" id="navLinks">
            <a class="nav-link active" href="#home">Home</a>
            <a class="nav-link" href="#about">About Me</a>
            <a class="nav-link" href="work.php">Selected Work</a>
            <a class="nav-link" href="Certificate.php">Certificate</a>
            <a class="nav-link" href="articles.php">Articles</a>
            <a class="nav-link" href="#contact">Contact</a>
        </div>

        <a class="contact-pill" href="#appointment">Appointment</a>
    </nav>

    <!-- Main Hero Content -->
    <div class="hero-main">
        
        <!-- Giant Background Text -->
        <div class="hero-giant-text" aria-hidden="true">Induwra</div>

        <!-- Your Portrait Image -->
        <div class="hero-image-wrap">
            <img src="assets/induwra.webp" alt="P.M.S.V. Induwra" class="hero-image">
        </div>

        <!-- Circular Let's Talk Badge -->
        <a href="#contact" class="lets-talk-badge">
            <i class="bi bi-arrow-up-right"></i>
            <span>LET'S<br>TALK</span>
        </a>

        <!-- Bottom Text & Stats -->
        <div class="hero-bottom-content">
            <div class="hero-headline">
                <h1>Bringing Ideas<br>To Life Through<br><em>Design.</em></h1>
            </div>

            <div class="hero-details">
                <p>I create bold digital experiences, thoughtful interfaces and visual stories for brands, startups and creative teams.</p>
                <div class="stats-row">
                    <div class="stat-box">
                        <strong>15+</strong>
                        <span>PROJECTS COMPLETED</span>
                    </div>
                    <div class="stat-box">
                        <strong>4+</strong>
                        <span>YEARS OF CREATIVE EXPERIENCE</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Main Content (About, Work, Contact, Appointment) -->
<main class="site-content">
     <!-- ================= ABOUT ================= -->
    <section class="intro-section" id="about">
        <div class="section-kicker">01 / ABOUT ME</div>
        
        <!-- About Layout Grid (Text Left, Image Right) -->
        <div class="intro-content">
            <!-- Left Side: Text -->
            <div class="intro-text-side">
                <h2>Good work starts<br>with <span>good questions.</span></h2>
                <div class="intro-text">
                    <p>Hello! I'm <strong>P.M.S.V. Induwra</strong>, a passionate digital creator and designer based in Sri Lanka. I specialize in crafting intuitive user interfaces, building engaging web experiences, and bringing creative ideas to life through thoughtful design.</p>
                    
                    <p>I believe that great design goes beyond just aesthetics; it’s about solving real problems and making technology feel effortless. Whether I'm working on a brand identity, an interactive website, or a digital campaign, my goal is always to create something that is both functional and memorable.</p>
                    
                    <p>My journey in the digital space is driven by endless curiosity. I love exploring new design trends, mastering modern frameworks, and collaborating with forward-thinking teams. When I'm not designing, you'll find me experimenting with new ideas, working on personal projects, or sharing my knowledge with others.</p>

                    <a class="underlined-link" href="#contact">Let's build something great together <i class="bi bi-arrow-up-right"></i></a>
                </div>
            </div>

            <!-- Right Side: Image -->
            <div class="intro-image-side">
                <img src="assets/about.jpeg" alt="About P.M.S.V. Induwra" class="about-image">
            </div>
        </div>

        <!-- Skill Strip -->
        <div class="skill-strip">
            <span><i class="bi bi-lightbulb"></i> Creative thinking</span>
            <span><i class="bi bi-window"></i> Digital experiences</span>
            <span><i class="bi bi-palette"></i> Visual storytelling</span>
            <span><i class="bi bi-code-slash"></i> Always learning</span>
            <span><i class="bi bi-people"></i> Team collaboration</span>
            <span><i class="bi bi-puzzle"></i> Problem solving</span>
        </div>
    </section>

    <!-- ================= WORK ================= -->
    <section class="work-section" id="work">
        <div class="section-heading">
            <div>
                <div class="section-kicker">02 / SELECTED WORK</div>
                <h2>A few things<br><span>I've explored.</span></h2>
            </div>
            <p>A small preview of the creative space. Replace these sample cards with your real projects as you build your portfolio.</p>
        </div>
        <div class="work-grid">
            <article class="work-card work-card-dark">
                <div class="work-card-top"><span>01 — DIGITAL</span><i class="bi bi-arrow-up-right"></i></div>
                <div class="work-graphic graphic-window">
                    <div class="window-bar"><b></b><b></b><b></b></div>
                    <div class="window-content"><span>MAKE IT</span><strong>MATTER.</strong><i></i></div>
                </div>
                <div class="work-card-bottom"><h3>Digital experiences</h3><span>Concept / UI</span></div>
            </article>

            <article class="work-card work-card-peach">
                <div class="work-card-top"><span>02 — VISUAL</span><i class="bi bi-arrow-up-right"></i></div>
                <div class="work-graphic graphic-shapes">
                    <span class="shape-circle"></span>
                    <span class="shape-square"></span>
                    <span class="shape-ring"></span>
                    <b>PLAY<br>WITH<br>IDEAS</b>
                </div>
                <div class="work-card-bottom"><h3>Visual experiments</h3><span>Art direction</span></div>
            </article>

            <article class="work-card work-card-cream">
                <div class="work-card-top"><span>03 — IN PROGRESS</span><i class="bi bi-arrow-up-right"></i></div>
                <div class="work-graphic graphic-type">
                    <span>LESS,</span><strong>BETTER.</strong><i class="bi bi-plus-lg"></i>
                </div>
                <div class="work-card-bottom"><h3>Ideas in progress</h3><span>Research / Learning</span></div>
            </article>
        </div>
        <a class="underlined-link" href="work.php" style="margin-top:34px">View all work <i class="bi bi-arrow-up-right"></i></a>
    </section>

    <!-- ================= CONTACT ================= -->
    <section class="contact-section" id="contact">
        <div class="contact-orbit orbit-one"></div>
        <div class="contact-orbit orbit-two"></div>

        <div class="section-kicker">03 / GET IN TOUCH</div>
        <div class="contact-layout">
            <div class="contact-copy">
                <p class="eyebrow light"><span class="eyebrow-dot"></span> YOUR IDEA STARTS HERE</p>
                <h2>Let's make<br>something <em>good.</em></h2>
                <p>Have a question, an idea, or a project you'd like to talk about? Send a message using the form.</p>
                <a class="email-note" href="#contact-form">
                    <i class="bi bi-chat-dots"></i> Start a conversation <i class="bi bi-arrow-down-right"></i>
                </a>
            </div>

            <form class="contact-form" id="contact-form" action="contact.php" method="post" novalidate>
                <div class="hp-field" aria-hidden="true"><label for="website">Leave this field empty</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                <div class="form-heading"><span>CONTACT FORM</span><span>01 — 03</span></div>

                <div class="form-field">
                    <label for="name">Your name</label>
                    <input id="name" name="name" type="text" placeholder="e.g. Alex Perera" required minlength="2">
                    <small class="field-error"></small>
                </div>

                <div class="form-field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" placeholder="you@example.com" required>
                    <small class="field-error"></small>
                </div>

                <div class="form-field">
                    <label for="phone">Phone number (WhatsApp preferred)</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+94 71 234 5678" required>
                    <small class="field-error"></small>
                </div>

                <div class="form-field">
                    <label for="subject">What would you like to discuss?</label>
                    <select id="subject" name="subject" required>
                        <option value="" selected disabled>Choose a topic</option>
                        <option>Website or digital project</option>
                        <option>Collaboration</option>
                        <option>Question / Other</option>
                    </select>
                    <small class="field-error"></small>
                </div>

                <div class="form-field">
                    <label for="message">Your message</label>
                    <textarea id="message" name="message" rows="3" placeholder="Tell me a little about it..." required minlength="10"></textarea>
                    <small class="field-error"></small>
                </div>

                <button class="send-button" type="submit">Send message <i class="bi bi-arrow-up-right"></i></button>
                <p class="form-note"><i class="bi bi-shield-check"></i> Your message goes straight to my WhatsApp. I will reply using the phone number or email you provide.</p>
                <div class="form-status" id="formStatus" role="status" aria-live="polite"><?= $flash ? e($flash['message']) : '' ?></div>
            </form>
        </div>
    </section>

    <!-- ================= APPOINTMENT ================= -->
    <section class="appointment-section" id="appointment">
        <div class="section-kicker">04 / APPOINTMENT</div>
        <div class="appt-layout">
            <div class="appt-copy">
                <p class="eyebrow light"><span class="eyebrow-dot"></span> BOOK A CONVERSATION</p>
                <h2>Pick a time,<br>let's <em>talk.</em></h2>
                <p>Choose a day and time that suits you and tell me how you would like to meet. I will confirm your slot by phone or WhatsApp.</p>
                <ul class="appt-points">
                    <li><i class="bi bi-clock"></i> Slots between 9:00 AM and 5:00 PM</li>
                    <li><i class="bi bi-globe-asia-australia"></i> All times are Sri Lanka time (GMT+5:30)</li>
                    <li><i class="bi bi-whatsapp"></i> Confirmation sent to the number you provide</li>
                </ul>
            </div>

            <form class="appt-form" id="appointment-form" action="appointment.php" method="post" novalidate>
                <div class="hp-field" aria-hidden="true"><label for="appt-website">Leave this field empty</label><input id="appt-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                <div class="form-heading"><span>APPOINTMENT REQUEST</span><span>FREE · NO OBLIGATION</span></div>

                <div class="appt-row">
                    <div class="form-field">
                        <label for="appt-name">Your name</label>
                        <input id="appt-name" name="name" type="text" placeholder="e.g. Alex Perera" required minlength="2" autocomplete="name">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-field">
                        <label for="appt-phone">Phone number (WhatsApp preferred)</label>
                        <input id="appt-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+94 71 234 5678" required>
                        <small class="field-error"></small>
                    </div>
                </div>

                <div class="form-field">
                    <label for="appt-email">Email address <span class="optional">(optional)</span></label>
                    <input id="appt-email" name="email" type="email" placeholder="you@example.com" autocomplete="email">
                    <small class="field-error"></small>
                </div>

                <div class="appt-row">
                    <div class="form-field">
                        <label for="appt-date">Preferred date</label>
                        <input id="appt-date" name="date" type="date" min="<?= e($apptMin) ?>" max="<?= e($apptMax) ?>" required>
                        <small class="field-error"></small>
                    </div>
                    <div class="form-field">
                        <label for="appt-time">Preferred time</label>
                        <select id="appt-time" name="time" required>
                            <option value="" selected disabled>Choose a time</option>
                            <?php foreach ($appt['slots'] as $value => $label): ?>
                                <option value="<?= e($value) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                </div>

                <div class="appt-row">
                    <div class="form-field">
                        <label for="appt-type">How should we meet?</label>
                        <select id="appt-type" name="type" required>
                            <option value="" selected disabled>Choose a format</option>
                            <?php foreach ($appt['types'] as $t): ?>
                                <option><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                    <div class="form-field">
                        <label for="appt-topic">Topic</label>
                        <select id="appt-topic" name="topic" required>
                            <option value="" selected disabled>Choose a topic</option>
                            <?php foreach ($appt['topics'] as $t): ?>
                                <option><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                </div>

                <div class="form-field">
                    <label for="appt-note">Anything I should know? <span class="optional">(optional)</span></label>
                    <textarea id="appt-note" name="note" rows="3" maxlength="1000" placeholder="A few words about what you would like to discuss..."></textarea>
                    <small class="field-error"></small>
                </div>

                <button class="send-button" type="submit">Request appointment <i class="bi bi-calendar-check"></i></button>
                <p class="form-note"><i class="bi bi-shield-check"></i> Your request goes straight to my WhatsApp. Your details are only used to arrange this appointment.</p>
                <div class="form-status" role="status" aria-live="polite"><?= $apptFlash ? e($apptFlash['message']) : '' ?></div>
            </form>
        </div>
    </section>

    <?php include __DIR__ . '/Footer.php'; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="main.js"></script>
</body>
</html>