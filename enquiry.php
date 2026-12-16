<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, string $message): never
{
    http_response_code($status);
    echo json_encode(['ok' => $status === 200, 'message' => $message]);
    exit;
}

function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, 'Submit the enquiry form to continue.');
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 12000 || field('website') !== '') {
    respond(400, 'Please check your enquiry and try again.');
}

$name = field('name');
$email = field('email');
$phone = field('phone');
$company = field('company');
if ($name === '' || strlen($name) > 160 || strlen($email) > 254
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !preg_match('/^[+0-9()\s-]{7,24}$/D', $phone)
    || strlen((string) preg_replace('/\D/', '', $phone)) < 7
    || $company === '' || strlen($company) > 240) {
    respond(422, 'Check your name, email, phone number, and company name.');
}

$locations = ['delhi-ncr' => 'Delhi NCR', 'noida' => 'Noida', 'gurugram' => 'Gurugram', 'faridabad' => 'Faridabad', 'india' => 'India'];
$intents = [
    'callback' => 'Callback',
    'quote' => 'Free quote',
    'plan' => 'PR plan',
    'office-enquiry' => 'Contact form',
    'consultation' => 'Free PR consultation',
    'quick-quote' => 'Quick PR quote',
    'direct-contact' => 'Contact us now',
    'schedule-call' => 'Schedule a PR call',
];
$location = $locations[field('landing_location') ?: 'delhi-ncr'] ?? null;
$intent = $intents[field('enquiry_intent')] ?? null;
$service = field('service_interest');
if ($location === null || $intent === null || strlen($service) > 120) {
    respond(422, 'Please reopen the enquiry form and try again.');
}

$private = dirname(__DIR__, 2) . '/twenty7-private';
$passwordFile = $private . '/smtp.php';
$loader = $private . '/vendor/autoload.php';
if (!is_readable($passwordFile) || !is_readable($loader)) {
    respond(503, 'The enquiry form is temporarily unavailable. Please call +91 99537 20444.');
}

try {
    $settings = require $passwordFile;
    $password = preg_replace('/\s+/', '', $settings['app_password'] ?? '');
    if ($password === '') {
        respond(503, 'The enquiry form is temporarily unavailable. Please call +91 99537 20444.');
    }
    require $loader;
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = 'smtp.gmail.com';
    $mailer->Port = 587;
    $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->SMTPAuth = true;
    $mailer->Timeout = 12;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->Username = $settings['username'];
    $mailer->Password = $password;
    $mailer->setFrom($settings['username'], 'Twenty7 Inc. Website');
    $mailer->addAddress('contact.2wenty7@gmail.com');
    $mailer->addAddress('access@digitalultras.com');
    $mailer->addReplyTo($email);
    $mailer->Subject = "Twenty7 Inc. enquiry | {$location} | {$intent}";
    $mailer->Body = implode("\n", [
        "Name: {$name}", "Email: {$email}", "Phone: {$phone}",
        "Company: {$company}", "Landing page: {$location}",
        "Enquiry: {$intent}", "Service: " . ($service ?: 'General'),
    ]);
    $mailer->send();
    respond(200, 'Thank you. Your enquiry has been sent.');
} catch (Throwable $error) {
    error_log('Twenty7 Inc. website enquiry could not be sent (' . get_class($error) . ').');
    respond(503, 'We couldn’t send your enquiry. Please try again or call +91 99537 20444.');
}
