<?php
// Sends an enquiry from the contact form to the studio inbox.
// The form posts here; if this script is missing or fails, the form falls back
// to opening the visitor's own email app.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const TO = 'hello@codurou.com';

function fail(int $code): void {
  http_response_code($code);
  echo '{"ok":false}';
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405);

// A hidden field people never see. Anything in it means a bot filled the form.
if (trim((string)($_POST['website'] ?? '')) !== '') { echo '{"ok":true}'; exit; }

// One line of text, with line breaks removed so nothing can add mail headers.
function line(string $key, int $max): string {
  $v = preg_replace('/[\r\n\t]+/', ' ', (string)($_POST[$key] ?? ''));
  return trim(mb_substr($v, 0, $max));
}

$name = line('name', 120);
$company = line('company', 120);
$email = line('email', 200);
$need = line('need', 80);
$timing = line('timing', 80);
$message = trim(mb_substr((string)($_POST['message'] ?? ''), 0, 5000));

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail(422);

$subject = mb_encode_mimeheader("New project: $need for $name", 'UTF-8');
$body = "$message\n\n"
  . "Name: $name\n"
  . ($company !== '' ? "Company: $company\n" : '')
  . "Email: $email\n"
  . "Needs: $need\n"
  . "Timing: $timing\n";
$headers = "From: Codurou website <website@codurou.com>\r\n"
  . "Reply-To: $email\r\n"
  . "MIME-Version: 1.0\r\n"
  . "Content-Type: text/plain; charset=UTF-8\r\n";

if (!mail(TO, $subject, $body, $headers)) fail(500);
echo '{"ok":true}';
