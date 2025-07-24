<?php
/**
 * Mail Configuration for Hostinger
 * 
 * This file contains the configuration for sending emails through Hostinger's SMTP server.
 */

// Email configuration
define('MAIL_HOST', 'smtp.hostinger.com');  // Hostinger SMTP server
define('MAIL_PORT', 465);                   // SSL port
define('MAIL_USERNAME', 'info@sursawakhasi.com');  // Your Hostinger email address
define('MAIL_PASSWORD', 'Sursawa@2025');       // Your email password
define('MAIL_FROM_NAME', 'Sursawa Khasi');            // Sender name
define('MAIL_FROM_EMAIL', 'info@sursawakhasi.com'); // Sender email

/**
 * Send an email using PHP's mail function with proper headers
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $message Email message (HTML)
 * @param array $attachments Optional array of attachments
 * @return bool True if email was sent successfully, false otherwise
 */
function send_email($to, $subject, $message, $attachments = array()) {
    // Set a longer timeout for mail operations
    set_time_limit(60); // 60 seconds timeout
    
    // Generate a unique boundary for multipart emails
    $boundary = md5(time());
    
    // Set up headers
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_EMAIL . '>',
        'Reply-To: ' . MAIL_FROM_EMAIL,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Create email body
    $body = "--{$boundary}\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($message));
    
    // Add attachments if any
    foreach ($attachments as $attachment) {
        if (file_exists($attachment)) {
            $file_content = file_get_contents($attachment);
            $file_name = basename($attachment);
            $file_type = mime_content_type($attachment);
            
            $body .= "\r\n--{$boundary}\r\n";
            $body .= "Content-Type: {$file_type}; name=\"{$file_name}\"\r\n";
            $body .= "Content-Disposition: attachment; filename=\"{$file_name}\"\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($file_content));
        }
    }
    
    $body .= "\r\n--{$boundary}--";
    
    // Configure mail settings
    ini_set('SMTP', MAIL_HOST);
    ini_set('smtp_port', MAIL_PORT);
    ini_set('sendmail_from', MAIL_FROM_EMAIL);
    
    // Use PHP's built-in mail function
    $success = mail($to, $subject, $body, implode("\r\n", $headers));
    
    // Log the email attempt
    error_log("Email sent to {$to} with subject '{$subject}'. Success: " . ($success ? 'Yes' : 'No'));
    
    return $success;
}
