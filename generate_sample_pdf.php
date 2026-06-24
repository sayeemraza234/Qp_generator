<?php
// Generate a sample test PDF for Direct Upload feature
require_once __DIR__ . '/vendor/autoload.php';

use TCPDF;

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('AI MCQ Generator');
$pdf->SetAuthor('Test System');
$pdf->SetTitle('Sample MCQ Questions');
$pdf->SetSubject('Test Questions for Direct Upload');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Sample MCQ Questions', 0, 1, 'C');
$pdf->Ln(5);

// Set font for content
$pdf->SetFont('helvetica', '', 11);

$questions = [
    [
        'num' => 1,
        'text' => 'What is the capital of France?',
        'options' => [
            'A' => 'Berlin',
            'B' => 'Madrid',
            'C' => 'Paris',
            'D' => 'Rome'
        ],
        'answer' => 'C'
    ],
    [
        'num' => 2,
        'text' => 'Which programming language is known as the "language of the web"?',
        'options' => [
            'A' => 'Python',
            'B' => 'JavaScript',
            'C' => 'Java',
            'D' => 'C++'
        ],
        'answer' => 'B'
    ],
    [
        'num' => 3,
        'text' => 'What is 2 + 2 × 2?',
        'options' => [
            'A' => '6',
            'B' => '8',
            'C' => '4',
            'D' => '10'
        ],
        'answer' => 'A'
    ],
    [
        'num' => 4,
        'text' => 'Which planet is known as the Red Planet?',
        'options' => [
            'A' => 'Venus',
            'B' => 'Jupiter',
            'C' => 'Mars',
            'D' => 'Saturn'
        ],
        'answer' => 'C'
    ],
    [
        'num' => 5,
        'text' => 'What does HTML stand for?',
        'options' => [
            'A' => 'Hyper Text Markup Language',
            'B' => 'High Tech Modern Language',
            'C' => 'Home Tool Markup Language',
            'D' => 'Hyperlinks and Text Markup Language'
        ],
        'answer' => 'A'
    ]
];

foreach ($questions as $q) {
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->MultiCell(0, 5, $q['num'] . '. ' . $q['text'], 0, 'L', false, 1);
    $pdf->Ln(2);
    
    $pdf->SetFont('helvetica', '', 11);
    foreach ($q['options'] as $letter => $option) {
        $pdf->MultiCell(0, 5, '  ' . $letter . ') ' . $option, 0, 'L', false, 1);
    }
    
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->MultiCell(0, 4, '  Answer: ' . $q['answer'], 0, 'L', false, 1);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(5);
}

// Add instructions at the bottom
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 9);
$pdf->SetTextColor(150, 150, 150);
$pdf->MultiCell(0, 4, 'Note: This is a sample PDF for testing the Direct Upload feature. Upload this PDF to test question extraction.', 0, 'C', false, 1);

// Output PDF
$filename = __DIR__ . '/uploads/sample_mcq_questions.pdf';

// Create uploads directory if it doesn't exist
if (!file_exists(__DIR__ . '/uploads')) {
    mkdir(__DIR__ . '/uploads', 0777, true);
}

$pdf->Output($filename, 'F');

echo "Sample PDF created successfully at: " . $filename . "\n";
echo "You can download this PDF and use it to test the Direct Upload feature.\n";
?>
