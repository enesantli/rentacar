rapor_pdf.php
<?php
require 'vendor/autoload.php';

use setasign\Fpdi\Fpdi;

require_once("baglanti.php");

$baslangic = $_GET['baslangic'] ?? date('Y-m-01');
$bitis = $_GET['bitis'] ?? date('Y-m-d');

// Araç verilerini çek
$sql = "SELECT * FROM araclar WHERE eklenme_tarihi BETWEEN '$baslangic' AND '$bitis'";
$result = $conn->query($sql);

// PDF oluştur
$pdf = new Fpdi();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(190,10,'RentACars Raporu ('.$baslangic.' - '.$bitis.')',0,1,'C');
$pdf->Ln(10);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(30,10,'Marka',1);
$pdf->Cell(30,10,'Model',1);
$pdf->Cell(30,10,'Yakit',1);
$pdf->Cell(30,10,'Vites',1);
$pdf->Cell(30,10,'Fiyat',1);
$pdf->Ln();

$pdf->SetFont('Arial','',10);
while($row = $result->fetch_assoc()) {
    $pdf->Cell(30,10,$row['marka'],1);
    $pdf->Cell(30,10,$row['model'],1);
    $pdf->Cell(30,10,$row['yakit_turu'],1);
    $pdf->Cell(30,10,$row['vites_tipi'],1);
    $pdf->Cell(30,10,$row['fiyat'],1);
    $pdf->Ln();
}

// PDF dosyasını tarayıcıya gönder
$pdf->Output('I', 'rentacars_raporu.pdf');

?>
