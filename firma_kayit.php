firma_kayit.php
<?php
require 'vendor/autoload.php'; // PHPMailer autoload
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rentacars";

// Bağlantı oluştur
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Bağlantı hatası: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firma_adi = $_POST['firma_adi'];
    $email = $_POST['email']; // formda email alanı olduğunu varsayıyoruz

    $sql = "INSERT INTO firmalar (firma_adi, email) VALUES ('$firma_adi', '$email')";

    if ($conn->query($sql) === TRUE) {
        echo "Firma başarıyla kaydedildi.<br>";

        // === MAIL GÖNDER === 
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'menesantli88@gmail.com'; // Kendi Gmail adresin
            $mail->Password = 'amfz fyqy zbae hhnr';     // Uygulama şifresi
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('menesantli88@gmail.com', 'RentACars');
            $mail->addAddress($email); // Kullanıcının girdiği email

            $mail->isHTML(true);
            $mail->Subject = 'Firma Kaydınız Alındı';
            $mail->Body = '<b>Sayın ' . htmlspecialchars($firma_adi) . ',</b><br>Firma kaydınız başarıyla alınmıştır. Teşekkür ederiz.';

            $mail->send();
            echo "Tebrikler! Mail gönderildi.";
        } catch (Exception $e) {
            echo "Mail gönderilemedi. Hata: {$mail->ErrorInfo}";
        }

    } else {
        echo "Hata: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>
