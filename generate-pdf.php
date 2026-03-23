<?php
/**
 * PDF RECEIPT GENERATOR
 * Creates a downloadable PDF receipt using FPDF library
 * REAL DATA from database - NO SIMULATION
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

// ========================================
// CHECK USER LOGIN
// ========================================
if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

// ========================================
// GET PAYMENT DATA FROM URL
// ========================================
$payment_id = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;
$transaction_ref = isset($_GET['ref']) ? $_GET['ref'] : '';

if ($payment_id === 0 || empty($transaction_ref)) {
    $_SESSION['error'] = 'Invalid PDF request';
    header("Location: " . $_SESSION['user_type'] . "/dashboard.php");
    exit;
}

// ========================================
// FETCH PAYMENT DETAILS
// ========================================
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        b.booking_id,
        b.booking_date,
        b.booking_time,
        b.vehicle_make,
        b.vehicle_model,
        b.vehicle_year,
        b.issue_description,
        m.shop_name,
        m.specialization,
        m.location_area,
        u.full_name as customer_name,
        u.email as customer_email,
        u.phone as customer_phone,
        u.user_type
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    JOIN mechanics m ON b.mechanic_id = m.mechanic_id
    JOIN users u ON p.user_id = u.user_id
    WHERE p.payment_id = ? AND p.user_id = ? AND p.transaction_reference = ?
");
$stmt->execute([$payment_id, $_SESSION['user_id'], $transaction_ref]);
$payment = $stmt->fetch();

if (!$payment) {
    $_SESSION['error'] = 'Receipt not found';
    header("Location: " . $_SESSION['user_type'] . "/dashboard.php");
    exit;
}

// ========================================
// REQUIRE FPDF LIBRARY
// ========================================
require_once('fpdf/fpdf.php');

// ========================================
// FORMAT DATA
// ========================================
$method_display = [
    'mtn_momo' => 'MTN Mobile Money',
    'orange_money' => 'Orange Money',
    'card' => 'Card Payment',
    'cash' => 'Cash on Arrival'
];

$payment_method = $method_display[$payment['payment_method']] ?? ucfirst(str_replace('_', ' ', $payment['payment_method']));

// Format dates
$payment_date = new DateTime($payment['payment_date']);
$booking_date = new DateTime($payment['booking_date']);
$booking_time = new DateTime($payment['booking_time']);

// ========================================
// CUSTOM PDF CLASS
// ========================================
class PDF extends FPDF
{
    // Page header
    function Header()
    {
        // Logo (if you have one - uncomment and adjust path)
        // $this->Image('assets/images/logo.png', 10, 6, 30);
        
        // Company Name
        $this->SetFont('Arial', 'B', 20);
        $this->SetTextColor(230, 126, 34); // Orange color (#e67e22)
        $this->Cell(0, 15, 'AutoConnect237', 0, 1, 'C');
        
        // Document Title
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(44, 62, 80); // Dark blue (#2c3e50)
        $this->Cell(0, 10, 'PAYMENT RECEIPT', 0, 1, 'C');
        
        // Line break
        $this->Ln(10);
    }

    // Page footer
    function Footer()
    {
        // Position at 1.5 cm from bottom
        $this->SetY(-15);
        
        // Font
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128); // Gray
        
        // Footer text
        $this->Cell(0, 10, 'Thank you for using AutoConnect237 - Your Trusted Mechanic Booking Platform', 0, 0, 'C');
        
        // Page number
        $this->SetY(-15);
        $this->SetX(-30);
        $this->Cell(30, 10, 'Page ' . $this->PageNo(), 0, 0, 'R');
    }
    
    // Section title
    function SectionTitle($title)
    {
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(240, 240, 240);
        $this->SetTextColor(44, 62, 80);
        $this->Cell(0, 8, $title, 0, 1, 'L', true);
        $this->Ln(2);
    }
    
    // Info row
    function InfoRow($label, $value)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(50, 7, $label . ':', 0, 0);
        
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, $value, 0, 1);
    }
}

// ========================================
// CREATE PDF
// ========================================
$pdf = new PDF();
$pdf->AddPage();

// ========================================
// RECEIPT META INFORMATION
// ========================================
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(100, 100, 100);

$pdf->Cell(40, 6, 'Receipt #:', 0, 0);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(230, 126, 34);
$pdf->Cell(0, 6, $payment['transaction_reference'], 0, 1);

$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(40, 6, 'Date:', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 6, $payment_date->format('F j, Y \a\t g:i A'), 0, 1);

$pdf->Ln(5);

// ========================================
// CUSTOMER INFORMATION
// ========================================
$pdf->SectionTitle('CUSTOMER INFORMATION');

$pdf->InfoRow('Full Name', $payment['customer_name']);
$pdf->InfoRow('Email', $payment['customer_email']);
$pdf->InfoRow('Phone', $payment['customer_phone']);
$pdf->InfoRow('Account Type', ucfirst($payment['user_type']));

$pdf->Ln(5);

// ========================================
// BOOKING INFORMATION
// ========================================
$pdf->SectionTitle('BOOKING DETAILS');

$pdf->InfoRow('Booking ID', '#' . $payment['booking_id']);
$pdf->InfoRow('Mechanic Shop', $payment['shop_name']);
$pdf->InfoRow('Specialization', $payment['specialization']);
$pdf->InfoRow('Location', $payment['location_area'] ?: 'Not specified');
$pdf->InfoRow('Appointment Date', $booking_date->format('l, F j, Y'));
$pdf->InfoRow('Appointment Time', $booking_time->format('g:i A'));
$pdf->InfoRow('Vehicle', $payment['vehicle_make'] . ' ' . $payment['vehicle_model'] . ($payment['vehicle_year'] ? ' (' . $payment['vehicle_year'] . ')' : ''));

if (!empty($payment['issue_description'])) {
    $pdf->InfoRow('Issue', substr($payment['issue_description'], 0, 50) . (strlen($payment['issue_description']) > 50 ? '...' : ''));
}

$pdf->Ln(5);

// ========================================
// PAYMENT SUMMARY
// ========================================
$pdf->SectionTitle('PAYMENT SUMMARY');

$pdf->InfoRow('Payment Method', $payment_method);
$pdf->InfoRow('Transaction Reference', $payment['transaction_reference']);
$pdf->InfoRow('Payment Status', strtoupper($payment['status']));

$pdf->Ln(5);

// Payment table
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(240, 240, 240);
$pdf->Cell(130, 8, 'Description', 1, 0, 'L', true);
$pdf->Cell(50, 8, 'Amount (FCFA)', 1, 1, 'R', true);

$pdf->SetFont('Arial', '', 11);
$pdf->SetFillColor(255, 255, 255);

$pdf->Cell(130, 8, 'Service Fee', 1, 0);
$pdf->Cell(50, 8, number_format($payment['amount'], 0), 1, 1, 'R');

$pdf->Cell(130, 8, 'Tax (0%)', 1, 0);
$pdf->Cell(50, 8, '0', 1, 1, 'R');

$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(230, 126, 34);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(130, 10, 'TOTAL PAID', 1, 0, 'L', true);
$pdf->Cell(50, 10, number_format($payment['amount'], 0), 1, 1, 'R', true);

$pdf->Ln(10);

// ========================================
// NOTES
// ========================================
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(128, 128, 128);
$pdf->MultiCell(0, 5, 'This is a computer-generated receipt. No signature required. For any inquiries, please contact support@autoconnect237.cm');

// ========================================
// OUTPUT PDF
// ========================================
// Generate filename
$filename = 'receipt_' . $payment['transaction_reference'] . '.pdf';

// Output PDF (D = download, I = inline)
$pdf->Output('D', $filename);
exit;
?>