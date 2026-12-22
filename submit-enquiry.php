<?php
/**
 * Unified Enquiry Submission Handler (Get Quote Modal, Product Enquiry, Contact Us)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function respondEnquiry(bool $ok, string $msg, bool $isAjax): never
{
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $ok, 'message' => $msg]);
        exit;
    }
    setFlash($ok ? 'success' : 'danger', $msg);
    redirect($_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/contact-us'));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/');
}

if (!verifyCsrf()) {
    respondEnquiry(false, 'Security token expired. Please refresh the page and try again.', $isAjax);
}

// Honeypot & time-based spam protection
if (!empty($_POST['website_hp'])) {
    respondEnquiry(true, 'Thank you! Your enquiry has been received.', $isAjax);
}
$formTs = (int) ($_POST['form_ts'] ?? 0);
if ($formTs > 0 && (time() - $formTs) < 2) {
    respondEnquiry(false, 'Submission was too fast. Please wait a moment and try again.', $isAjax);
}

// Rate limiting per session (max 5 submissions per 10 minutes)
$now = time();
$history = array_filter($_SESSION['enquiry_timestamps'] ?? [], fn($t) => ($now - $t) < 600);
if (count($history) >= 5) {
    respondEnquiry(false, 'Too many enquiries submitted recently. Please try again in a few minutes.', $isAjax);
}

$name         = trim($_POST['name'] ?? '');
$phone        = trim($_POST['phone'] ?? '');
$email        = trim($_POST['email'] ?? '');
$customerType = $_POST['customer_type'] ?? 'Business';
$source       = $_POST['enquiry_source'] ?? 'contact_page';
$productId    = !empty($_POST['product_id']) ? (int) $_POST['product_id'] : null;
$productName  = trim($_POST['product_name'] ?? '') ?: null;
$subject      = trim($_POST['subject'] ?? '') ?: null;
$requirement  = trim($_POST['requirement'] ?? '');

if (!in_array($customerType, ['Distributor', 'Retailer', 'Individual', 'Business'], true)) {
    $customerType = 'Business';
}
if (!in_array($source, ['quote_popup', 'contact_page', 'product_enquiry'], true)) {
    $source = 'contact_page';
}

if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $requirement === '') {
    respondEnquiry(false, 'Please fill in all required fields with a valid email address.', $isAjax);
}

$pdo = getDB();
$stmt = $pdo->prepare('INSERT INTO enquiries (enquiry_source, name, phone, email, customer_type, product_id, product_name, subject, requirement, ip_address) VALUES (:src, :nm, :ph, :em, :ct, :pid, :pnm, :sub, :req, :ip)');
$stmt->execute([
    ':src' => $source,
    ':nm'  => $name,
    ':ph'  => $phone,
    ':em'  => $email,
    ':ct'  => $customerType,
    ':pid' => $productId,
    ':pnm' => $productName,
    ':sub' => $subject,
    ':req' => $requirement,
    ':ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
]);

$history[] = $now;
$_SESSION['enquiry_timestamps'] = $history;

respondEnquiry(true, 'Thank you! Your enquiry has been submitted successfully. Our team will contact you shortly.', $isAjax);
