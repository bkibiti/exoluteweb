<?php
// Receives the form on contact.html and emails it to Exolute.
// Needs hosting with PHP and mail() enabled.

$to   = 'info@exolute.co.tz'; // where requests are delivered
$from = 'info@exolute.co.tz'; // must be an address on your own domain, or the message may go to spam

$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

function finish($status, $result, $wantsJson)
{
    if ($wantsJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(array('result' => $result));
    } else { // browsers without JavaScript
        header('Location: contact.html?result=' . $result . '#request-form', true, 303);
    }
    exit;
}

// One line of text: control characters removed, so nothing can be added to the email headers
function line($name)
{
    $v = isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';
    return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v));
}

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.html', true, 303);
    exit;
}

// Hidden field that people never see. If it is filled in, the sender is a spam robot.
if (line('website') !== '') {
    finish(200, 'sent', $wantsJson);
}

$name     = line('name');
$org      = line('organisation');
$phone    = line('phone');
$email    = line('email');
$category = line('category');
$location = line('location');
$details  = isset($_POST['details']) && is_string($_POST['details']) ? trim($_POST['details']) : '';

$tooLong = strlen($details) > 20000;
foreach (array($name, $org, $phone, $email, $category, $location) as $v) {
    $tooLong = $tooLong || strlen($v) > 600;
}
$badEmail = $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL);

if ($name === '' || $org === '' || $phone === '' || $details === '' || $tooLong || $badEmail) {
    finish(422, 'invalid', $wantsJson);
}

$body = "New request from the Exolute website\n\n"
    . "Full name: $name\n"
    . "Organisation: $org\n"
    . "Phone or WhatsApp: $phone\n"
    . 'Email: ' . ($email !== '' ? $email : 'Not given') . "\n"
    . 'Service or product: ' . ($category !== '' ? $category : 'Not selected') . "\n"
    . 'Location: ' . ($location !== '' ? $location : 'Not given') . "\n\n"
    . "Details:\n" . str_replace(array("\r\n", "\r"), "\n", $details) . "\n";

$subject = 'Website request';
if ($category !== '' && strlen($category) <= 100 && !preg_match('/[^\x20-\x7E]/', $category)) {
    $subject .= ': ' . $category;
}
$headers = "From: Exolute website <$from>\r\n"
    . ($email !== '' ? "Reply-To: $email\r\n" : '')
    . "MIME-Version: 1.0\r\n"
    . "Content-Type: text/plain; charset=UTF-8\r\n"
    . 'Content-Transfer-Encoding: base64';

$sent = @mail(
    $to,
    $subject,
    chunk_split(base64_encode($body)),
    $headers,
    '-f' . $from
);

if (!$sent) {
    error_log('send-request.php: mail() could not send a website request');
    finish(500, 'failed', $wantsJson);
}
finish(200, 'sent', $wantsJson);
