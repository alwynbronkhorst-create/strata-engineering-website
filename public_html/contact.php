<?php
// Strata Engineering contact form handler. Sends enquiries to admin@strata-group.co.za.
declare(strict_types=1);

const TO_EMAIL   = 'admin@strata-group.co.za';
const FROM_EMAIL = 'website@strata-engineering.co.za';
const MAX_PER_HOUR = 5;

$isAjax = (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json');

function done(bool $ok, string $msg, bool $isAjax): void {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code($ok ? 200 : 400);
        echo json_encode(['ok' => $ok, 'message' => $msg]);
    } else {
        header('Location: /?sent=' . ($ok ? '1' : '0') . '#contact', true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: /#contact', true, 303);
    exit;
}

// Spam traps: hidden field must be empty, and the form must not be submitted instantly.
if (!empty($_POST['website'])) { done(true, 'Thank you.', $isAjax); }
$started = (int)($_POST['t'] ?? 0);
if ($started > 0 && (time() - $started) < 3) { done(true, 'Thank you.', $isAjax); }

$clean = fn(string $k, int $max) => trim(mb_substr(str_replace(["\r", "\0"], '', (string)($_POST[$k] ?? '')), 0, $max));
$name    = $clean('name', 100);
$company = $clean('company', 150);
$email   = $clean('email', 150);
$phone   = $clean('phone', 40);
$message = $clean('message', 5000);

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    done(false, 'Please fill in your name, a valid email address and a message.', $isAjax);
}
foreach ([$name, $company, $email, $phone] as $v) {
    if (preg_match('/[\n\r]/', $v)) { done(false, 'Invalid input.', $isAjax); }
}

// Simple rate limit per IP, stored outside the public folder.
$ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$dir = dirname(__DIR__) . '/form-limits';
if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
$f = $dir . '/' . hash('sha256', $ip) . '.json';
$hits = is_file($f) ? (json_decode((string)@file_get_contents($f), true) ?: []) : [];
$hits = array_values(array_filter($hits, fn($t) => $t > time() - 3600));
if (count($hits) >= MAX_PER_HOUR) { done(false, 'Too many enquiries from your connection. Please email us directly.', $isAjax); }
$hits[] = time();
@file_put_contents($f, json_encode($hits));

$subject = 'Website enquiry from ' . $name . ($company !== '' ? ' (' . $company . ')' : '');
$body  = "New enquiry from www.strata-engineering.co.za\n\n";
$body .= "Name:    $name\n";
$body .= "Company: " . ($company ?: '-') . "\n";
$body .= "Email:   $email\n";
$body .= "Phone:   " . ($phone ?: '-') . "\n\n";
$body .= "Message:\n$message\n\n";
$body .= "--\nSent " . date('Y-m-d H:i') . " from IP $ip\n";

$headers = [
    'From: Strata Engineering Website <' . FROM_EMAIL . '>',
    'Reply-To: ' . $name . ' <' . $email . '>',
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: PHP',
];
$ok = mail(TO_EMAIL, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers), '-f' . FROM_EMAIL);

done($ok, $ok ? 'Thank you, your enquiry has been sent. An engineer will get back to you shortly.'
              : 'Sorry, your enquiry could not be sent. Please email admin@strata-group.co.za.', $isAjax);
