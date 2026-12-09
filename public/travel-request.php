<?php
// Travel Risk consultation form handler for Namecheap (cPanel) shared hosting.
// Receives the form on the home page and emails it to the address in
// form-config.php, which the build creates from src/data/settings.json.
// Spam protection: hidden honeypot field, minimum fill time, per-visitor
// rate limit, and a cap on links. Works on PHP 7.4 and newer.

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function respond(bool $ok, string $message, int $status = 200): void {
    global $wantsJson;
    http_response_code($status);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message]);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $safe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>Red Drum Labs</title></head>"
           . "<body style=\"font-family:sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem\"><p>$safe</p><p><a href=\"/\">Back to the site</a></p></body></html>";
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(false, 'Please use the form on the home page.', 405);
}

$configFile = __DIR__ . '/form-config.php';
$config = is_file($configFile) ? include $configFile : [];
$to = $config['to'] ?? '';
$from = $config['from'] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
    error_log('travel-request.php: form-config.php is missing or has an invalid address');
    respond(false, 'The form is not set up yet. Please email us directly.', 500);
}

// Read a field: trimmed, length-capped, and (for one-line fields) without line breaks.
function field(string $name, bool $multiline = false, int $max = 2000): string {
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) return '';
    $v = trim(str_replace("\0", '', $v));
    if (!$multiline) $v = preg_replace('/[\r\n\t]+/', ' ', $v);
    if (function_exists('mb_substr')) return mb_substr($v, 0, $max, 'UTF-8');
    return substr($v, 0, $max);
}

// 1. Honeypot: people never see this field, bots often fill it. Pretend success.
if (field('company-website') !== '') respond(true, 'Thank you.');

// 2. Minimum fill time: the page reports how long the form was open (measured in
//    the visitor's browser, so clock differences do not matter). A 4-step form
//    filled in under 3 seconds is a bot. Pretend success so bots learn nothing.
$elapsedMs = (int) field('form-elapsed', false, 20);
if ($elapsedMs < 3000) respond(true, 'Thank you.');

// 3. Rate limit: at most 5 requests per visitor (IP address) per hour.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = rtrim(sys_get_temp_dir(), '/') . '/rdl-travel-form-' . hash('sha256', $ip) . '.json';
$now = time();
$hits = [];
if (is_file($rateFile)) {
    $hits = json_decode((string) @file_get_contents($rateFile), true) ?: [];
    $hits = array_values(array_filter($hits, function ($t) use ($now) { return is_int($t) && $t > $now - 3600; }));
}
if (count($hits) >= 5) respond(false, 'Too many requests from your connection. Please try again later or email us directly.', 429);

// Collect fields (names match the form in src/pages/index.astro).
$data = [
    'Destination Country / Region' => field('destination'),
    'City / Cities'                => field('cities'),
    'Departure Date'               => field('departure', false, 20),
    'Return Date'                  => field('return', false, 20),
    'Purpose of Travel'            => field('purpose', false, 200),
    'Prior Experience in Region'   => field('prior-experience', true),
    'Security Concerns'            => field('security-concerns', true),
    'Medical Considerations'       => field('medical', true),
    'Physical Security Concerns'   => field('physical-security', true),
    'Additional Notes'             => field('notes', true),
    'Services Requested'           => '',
    'First Name'                   => field('first-name', false, 100),
    'Last Name'                    => field('last-name', false, 100),
    'Email Address'                => field('email', false, 254),
    'Phone Number'                 => field('phone', false, 50),
    'Organization'                 => field('organization', false, 200),
    'Role / Title'                 => field('role', false, 200),
];
$services = $_POST['services'] ?? [];
if (!is_array($services)) $services = [$services];
$services = array_slice(array_filter(array_map(function ($s) {
    return is_string($s) ? substr(preg_replace('/[\r\n\t]+/', ' ', trim($s)), 0, 200) : '';
}, $services)), 0, 20);
$data['Services Requested'] = implode(', ', $services);

// Required fields.
$required = ['Destination Country / Region', 'Departure Date', 'Return Date', 'Purpose of Travel', 'First Name', 'Last Name', 'Email Address'];
foreach ($required as $label) {
    if ($data[$label] === '') respond(false, "Please fill in: $label.", 422);
}
$email = $data['Email Address'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Please enter a valid email address.', 422);

// 4. Link cap: real requests rarely contain many links.
if (preg_match_all('~https?://|www\.~i', implode("\n", $data)) > 3) respond(false, 'Your message contains too many links. Please remove some and try again.', 422);

// Build the email.
$name = $data['First Name'] . ' ' . $data['Last Name'];
$subject = 'Travel Risk consultation request: ' . $name . ' (' . $data['Destination Country / Region'] . ')';
if (function_exists('mb_encode_mimeheader')) $subject = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");

$lines = ["New Travel Risk consultation request from the website.", ''];
foreach ($data as $label => $value) {
    if ($value === '') $value = '(not provided)';
    $lines[] = strpos($value, "\n") !== false ? "$label:\n" . $value . "\n" : "$label: $value";
}
$lines[] = '';
$lines[] = 'Sent ' . gmdate('Y-m-d H:i') . ' UTC from IP ' . $ip . '. Reply to this email to answer ' . $name . ' directly.';
$body = str_replace(["\r\n", "\r"], "\n", implode("\n", $lines));

$headers = [
    'From: Red Drum Labs Website <' . $from . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: reddrumlabs-site',
];

$sent = @mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $from);
if (!$sent) {
    error_log('travel-request.php: mail() returned false');
    respond(false, 'Something went wrong sending your request. Please try again or email us directly.', 500);
}

$hits[] = $now;
@file_put_contents($rateFile, json_encode($hits), LOCK_EX);

respond(true, 'Your request has been sent.');
