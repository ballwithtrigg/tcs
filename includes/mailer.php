<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Send an email using the Resend API
 *
 * @param string $to Recipient email address
 * @param string $subject Email subject line
 * @param string $htmlBody Email body in HTML
 * @return bool True on success, false on failure
 */
function send_email($to, $subject, $htmlBody) {
    if (!defined('RESEND_API_KEY') || empty(RESEND_API_KEY) || RESEND_API_KEY === 're_123456789_PLACEHOLDER') {
        error_log("Email sending failed: Resend API Key is not configured.");
        return false;
    }

    $url = 'https://api.resend.com/emails';
    
    // Note: On Resend's free tier, the "from" address MUST be onboarding@resend.dev
    // and the "to" address MUST be the one you registered with.
    // Replace the "from" address with your verified domain in production.
    $data = [
        'from' => 'YOURSTORE <onboarding@resend.dev>',
        'to' => [$to],
        'subject' => $subject,
        'html' => $htmlBody
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . RESEND_API_KEY,
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        return true;
    } else {
        error_log("Resend API Error (HTTP " . $httpCode . "): " . $response);
        return false;
    }
}
