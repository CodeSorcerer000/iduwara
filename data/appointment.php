<?php
/**
 * appointment.php — receives the appointment request and sends it to the owner's WhatsApp.
 * Called by main.js (fetch) and also works as a normal form POST.
 * Every request is also saved to data/appointments.log as a backup.
 */
declare(strict_types=1);

$config  = require __DIR__ . '/config.php';
$options = require __DIR__ . '/appointment_options.php';
const MIN_SECONDS_BETWEEN_REQUESTS = 30;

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
        $_SESSION['appointment_flash'] = ['ok' => $ok, 'message' => $message];
        header('Location: index.php#appointment', true, 303);
    }
    exit;
}

function one_line(string $s): string {
    return trim(preg_replace('/[\r\n\t]+/', ' ', $s));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php#appointment', true, 303);
    exit;
}

// Honeypot: real visitors never see or fill this field.
if (!empty($_POST['website'])) {
    respond(true, 'Thank you! Your appointment request has been sent.');
}

$last = (int)($_SESSION['appointment_last'] ?? 0);
if (time() - $last < MIN_SECONDS_BETWEEN_REQUESTS) {
    respond(false, 'Please wait a moment before sending another request.', 429);
}

$name   = one_line((string)($_POST['name']  ?? ''));
$phone  = one_line((string)($_POST['phone'] ?? ''));
$email  = one_line((string)($_POST['email'] ?? ''));
$date   = one_line((string)($_POST['date']  ?? ''));
$time   = one_line((string)($_POST['time']  ?? ''));
$type   = one_line((string)($_POST['type']  ?? ''));
$topic  = one_line((string)($_POST['topic'] ?? ''));
$note   = trim((string)($_POST['note'] ?? ''));
$phoneDigits = preg_replace('/\D+/', '', $phone);

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) respond(false, 'Please enter your name.', 422);
if (!preg_match('/^\+?[0-9\s\-().]{7,25}$/', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
    respond(false, 'Please enter a valid phone number (include your country code, e.g. +94 71 234 5678).', 422);
}
if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254)) {
    respond(false, 'Please enter a valid email address or leave it empty.', 422);
}
if (!array_key_exists($time, $options['slots']))   respond(false, 'Please choose a time slot.', 422);
if (!in_array($type, $options['types'], true))     respond(false, 'Please choose how we should meet.', 422);
if (!in_array($topic, $options['topics'], true))   respond(false, 'Please choose a topic.', 422);
if (mb_strlen($note) > 1000)                       respond(false, 'Please keep your note under 1000 characters.', 422);

// Date / time must be a real, future slot in the owner's time zone.
$tz  = new DateTimeZone($options['timezone']);
$now = new DateTimeImmutable('now', $tz);
$when = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$date $time", $tz);
$errors = DateTimeImmutable::getLastErrors();
if (!$when || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $when->format('Y-m-d') !== $date) {
    respond(false, 'Please choose a valid date.', 422);
}
if ($when <= $now) respond(false, 'Please choose a date and time in the future.', 422);
if ($when > $now->modify('+' . (int)$options['max_days'] . ' days')) {
    respond(false, 'Please choose a date within the next ' . (int)$options['max_days'] . ' days.', 422);
}

$whenText = $when->format('l, j F Y') . ' at ' . $options['slots'][$time] . ' (Sri Lanka time)';

$fullBody = "Name:    $name\n"
          . "Phone:   $phone\n"
          . "Email:   " . ($email !== '' ? $email : '—') . "\n"
          . "When:    $whenText\n"
          . "Meeting: $type\n"
          . "Topic:   $topic\n"
          . "Sent:    " . $now->format('Y-m-d H:i:s T') . "\n"
          . "IP:      " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n\n"
          . ($note !== '' ? $note : '(no note)') . "\n";

$waText = "📅 *New appointment request*\n\n"
        . "*Name:* $name\n"
        . "*Phone:* $phone\n"
        . "*Email:* " . ($email !== '' ? $email : '—') . "\n"
        . "*When:* $whenText\n"
        . "*Meeting:* $type\n"
        . "*Topic:* $topic"
        . ($note !== '' ? "\n\n*Note:* $note" : '');

[$sent, $error] = send_whatsapp($config, $waText);

$dir = __DIR__ . '/data';
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
}
@file_put_contents(
    $dir . '/appointments.log',
    '[' . date('c') . '] ' . ($sent ? 'SENT' : 'WHATSAPP-FAILED' . ($error ? ' (' . $error . ')' : '')) . "\n" . $fullBody . "====\n\n",
    FILE_APPEND | LOCK_EX
);

if (!$sent) {
    respond(false, 'Sorry, your request could not be sent right now. Please try again later.', 500);
}

$_SESSION['appointment_last'] = time();
respond(true, 'Thank you! Your request for ' . $whenText . ' has been sent. I will confirm with you shortly.');
