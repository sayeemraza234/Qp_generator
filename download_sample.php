<?php
/**
 * Download Sample Response Sheet Format
 */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/response_sheet_validator.php';

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

// Get sample format
$sampleData = ResponseSheetValidator::getSampleFormat();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sample_response_sheet.csv"');

// Output CSV
$output = fopen('php://output', 'w');
foreach ($sampleData as $row) {
    fputcsv($output, $row);
}
fclose($output);
exit;
?>
