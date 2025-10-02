<?php
// send_email.php
require_once 'config.php';

function sendEmail($to, $subject, $body, $attachments = []) {
    $headers = "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM . ">\r\n";
    $headers .= "Reply-To: " . EMAIL_FROM . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    // Template HTML pour les emails
    $htmlBody = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #228B22, #32CD32); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .footer { text-align: center; margin-top: 20px; font-size: 0.9rem; color: #666; }
            .button { display: inline-block; padding: 12px 30px; background: #FF8C00; color: white; text-decoration: none; border-radius: 25px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>SECOURS NATURE ONG</h1>
                <p>Conservons la biodiversité</p>
            </div>
            <div class='content'>
                $body
            </div>
            <div class='footer'>
                <p><strong>SECOURS NATURE ONG</strong><br>
                Quartier Sèmè, Bohicon, Zou, Bénin<br>
                Tel: +229 01 67 53 57 19 | Email: secoursnatureong@gmail.com</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return mail($to, $subject, $htmlBody, $headers);
}
?>