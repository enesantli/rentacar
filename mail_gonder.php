mail_gonder.php
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Composer autoload

$mail = new PHPMailer(true);

try {
    // Sunucu ayarları
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'menesantli88@gmail.com'; // GMAIL ADRESİN
    $mail->Password   = 'amfzfyqyzbaehhnr';        // UYGULAMA ŞİFREN (Google’dan aldığın)
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    // Alıcılar
    $mail->setFrom('menesantli88@gmail.com', 'RentACars'); // Gönderen
    $mail->addAddress('menesantli88@gmail.com', 'Test Alıcısı'); // Alıcı (kendin olabilir)

    // İçerik
    $mail->isHTML(true);
    $mail->Subject = 'Test Maili - RentACars';
    $mail->Body    = 'Bu bir <b>test mailidir</b>';
    $mail->AltBody = 'Bu bir test mailidir (HTML desteklemeyenler için).';

    $mail->send();
    echo 'Mail başarıyla gönderildi.';
} catch (Exception $e) {
    echo "Mail gönderilemedi. Hata: {$mail->ErrorInfo}";
}
?>
