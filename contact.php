<?php
/**
 * contact.php — receives the contact form and forwards it to the site owner's WhatsApp.
 * Called by main.js (fetch) and also works as a normal form POST.
 * Every message is also saved to data/messages.log as a backup.
 */
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
const MIN_SECONDS_BETWEEN_MESSAGES = 30;
const WHATSAPP_MAX_MESSAGE_CHARS   = 1500;

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/whatsapp.php';
session_start();

$wantsJson = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
          || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, int $code = 200): never {
    global $wantsJson;
    if ($wantsJson) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message]);
    } else {
        $_SESSION['contact_flash'] = ['ok' => $ok, 'message' => $message];
        header('Location: index.php#contact', true, 303);
    }
    exit;
}

function one_line(string $s): string {
    return trim(preg_replace('/[\r\n\t]+/', ' ', $s));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php#contact', true, 303);
    exit;
}

// Honeypot: real visitors never see or fill this field.
if (!empty($_POST['website'])) {
    respond(true, 'Thank you! Your message has been sent.'); // pretend success to bots
}

// Basic rate limit per visitor session.
$last = (int)($_SESSION['contact_last'] ?? 0);
if (time() - $last < MIN_SECONDS_BETWEEN_MESSAGES) {
    respond(false, 'Please wait a moment before sending another message.', 429);
}

$name    = one_line((string)($_POST['name'] ?? ''));
$email   = one_line((string)($_POST['email'] ?? ''));
$phone   = one_line((string)($_POST['phone'] ?? ''));
$subject = one_line((string)($_POST['subject'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

$allowedSubjects = ['Website or digital project', 'Collaboration', 'Question / Other'];
$phoneDigits     = preg_replace('/\D+/', '', $phone);

if (mb_strlen($name) < 2 || mb_strlen($name) > 100)            respond(false, 'Please enter your name.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) respond(false, 'Please enter a valid email address.', 422);
if (!preg_match('/^\+?[0-9\s\-().]{7,25}$/', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
    respond(false, 'Please enter a valid phone number (include your country code, e.g. +94 71 234 5678).', 422);
}
if (!in_array($subject, $allowedSubjects, true))               respond(false, 'Please choose a topic.', 422);
if (mb_strlen($message) < 10 || mb_strlen($message) > 5000)    respond(false, 'Your message must be between 10 and 5000 characters.', 422);

// Full copy for the server log.
$fullBody = "Name:    $name\n"
          . "Phone:   $phone\n"
          . "Email:   $email\n"
          . "Topic:   $subject\n"
          . "Sent:    " . date('Y-m-d H:i:s T') . "\n"
          . "IP:      " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n\n"
          . $message . "\n";

// Shorter version for WhatsApp (very long texts get trimmed there; full text stays in the log).
$waMessage = mb_strlen($message) > WHATSAPP_MAX_MESSAGE_CHARS
    ? mb_substr($message, 0, WHATSAPP_MAX_MESSAGE_CHARS) . '… (trimmed)'
    : $message;
$waText = "📩 *New portfolio message*\n\n"
        . "*Name:* $name\n"
        . "*Phone:* $phone\n"
        . "*Email:* $email\n"
        . "*Topic:* $subject\n\n"
        . $waMessage;

[$sent, $error] = send_whatsapp($config, $waText);

// Backup copy on the server, so a message is never lost if delivery fails.
$dir = __DIR__ . '/data';
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
}
@file_put_contents(
    $dir . '/messages.log',
    '[' . date('c') . '] ' . ($sent ? 'SENT' : 'WHATSAPP-FAILED' . ($error ? ' (' . $error . ')' : '')) . "\n" . $fullBody . "====\n\n",
    FILE_APPEND | LOCK_EX
);

if (!$sent) {
    respond(false, 'Sorry, your message could not be sent right now. Please try again later.', 500);
}

$_SESSION['contact_last'] = time();
respond(true, 'Thank you! Your message has been sent. I will get back to you soon.');
