<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function sendOTP($toEmail, $toName, $otp, $purpose = "Verification") {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'hossainsemon555@gmail.com';
        $mail->Password   = 'njbcucflunlcnoad';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('hossainsemon555@gmail.com', 'SmartCampus Room Finder');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "SmartCampus $purpose OTP: $otp";
        $mail->Body    = "
            <div style='font-family:Arial,sans-serif; padding:20px; border:1px solid #ddd; border-radius:8px;'>
                <h2 style='color:#2563eb;'>SmartCampus Room Finder</h2>
                <p>Hello <strong>$toName</strong>,</p>
                <p>Your 6-digit OTP for <strong>$purpose</strong> is:</p>
                <h1 style='letter-spacing:5px; color:#16a34a;'>$otp</h1>
                <p>This OTP will expire in <strong>5 minutes</strong>.</p>
            </div>
        ";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>