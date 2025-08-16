mail_gonder.php
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Composer ile yüklenen PHPMailer

$mail = new PHPMailer(true);

try {
    // Sunucu ayarları
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'seninmailin@gmail.com'; // ← BURAYA GMAIL adresini yaz
    $mail->Password   = 'amfzfyqyzbaehhnr';      // ← Uygulama şifresini buraya yaz (boşluksuz)
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Gönderen ve alıcı bilgileri
    $mail->setFrom('seninmailin@gmail.com', 'RentACars'); // ← Kendi adresin
    $mail->addAddress('alicimail@gmail.com', 'Alıcı Adı'); // ← Kime gidecekse

    // İçerik
    $mail->isHTML(true);
    $mail->Subject = 'RentACars Sisteminden Mail';
    $mail->Body    = 'Bu mail <b>PHPMailer</b> ile gönderildi.';
    $mail->AltBody = 'Bu mail PHPMailer ile gönderildi.';

    $mail->send();
    echo '✅ Mail başarıyla gönderildi.';
} catch (Exception $e) {
    echo "❌ Mail gönderilemedi. Hata: {$mail->ErrorInfo}";
}
?>
