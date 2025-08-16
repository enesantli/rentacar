mail_test.php
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

$mail = new PHPMailer(true);

try {
    // ---- SMTP ----
    $mail->SMTPDebug = 0; // sorun olursa 2 yap, ekranda ayrıntı görürsün
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'menesantli88@gmail.com';
    $mail->Password   = 'ryktkfkdxdrtrkjw';   // <<< Uygulama şifren
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // TLS
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    // ---- Gönderen / Alıcı ----
    $mail->setFrom('menesantli88@gmail.com', 'RentACars');
    $mail->addAddress('menesantli88@gmail.com', 'Test Kullanıcı'); // kendine gönder

    // ---- İçerik ----
    $mail->isHTML(true);
    $mail->Subject = 'PHPMailer Gmail Test';
    $mail->Body    = 'Bu bir <b>PHPMailer</b> Gmail SMTP test mesajıdır.';
    $mail->AltBody = 'Bu bir PHPMailer Gmail SMTP test mesajıdır.';

    $mail->send();
    echo '✅ Mesaj başarıyla gönderildi.';
} catch (Exception $e) {
    echo "❌ Mesaj gönderilemedi. Hata: {$mail->ErrorInfo}";
}

