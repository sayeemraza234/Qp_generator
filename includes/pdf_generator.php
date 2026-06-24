<?php
/**
 * PDF Generator Class
 * Handles generation of PDF files for questions and answers
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../vendor/autoload.php';

class PDFGenerator {
    private $pdf;
    private $topic;
    private $questions;
    private $mode;
    
    /**
     * Constructor
     * 
     * @param string $topic The topic of the questions
     * @param array $questions Array of question data
     * @param string $mode Generation mode: 'questions', 'answers', or 'both'
     */
    public function __construct($topic, $questions, $mode = 'both') {
        $this->topic = $topic;
        $this->questions = $questions;
        $this->mode = in_array($mode, ['questions', 'answers', 'both']) ? $mode : 'both';
        
        // Initialize PDF
        $this->initializePDF();
    }
    
    /**
     * Initialize the PDF object with default settings
     */
    private function initializePDF() {
        // Create PDF with no header/footer
        $this->pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // Set document information
        $this->pdf->SetCreator(PDF_CREATOR);
        $this->pdf->SetAuthor(isset($_SESSION["name"]) ? htmlspecialchars($_SESSION["name"]) : 'AI MCQ Generator');
        $this->pdf->SetTitle("MCQ Questions - " . htmlspecialchars($this->topic));

        // Disable header and footer
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);

        // Set header and footer fonts
        $this->pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
        $this->pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

        // Set default monospaced font
        $this->pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // Set margins
        $this->pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $this->pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $this->pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // Set auto page breaks
        $this->pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // Add a page
        $this->pdf->AddPage();

        // Set font
        $this->pdf->SetFont('helvetica', 'B', 16);
        $this->pdf->Cell(0, 10, 'MCQ Questions', 0, 1, 'L');
        $this->pdf->Cell(0, 10, htmlspecialchars($this->topic), 0, 1, 'L');
        $this->pdf->Ln(10);
        $this->pdf->SetFont('helvetica', '', 12);
    }
    
    /**
     * Generate the PDF based on the specified mode
     * 
     * @return string The filename of the generated PDF
     */
    public function generate() {
        // Add content based on mode
        foreach($this->questions as $index => $q) {
            $qno = 'Question ' . ($index + 1);
            $this->pdf->Cell(0, 10, $qno, 0, 1);
            
            if ($this->mode !== 'answers') {
                // Questions + options
                $this->pdf->MultiCell(0, 10, htmlspecialchars($q['question_text']), 0, 'L');
                $this->pdf->Ln(2);
                $this->pdf->MultiCell(0, 10, 'A) ' . htmlspecialchars($q['option_a']), 0, 'L');
                $this->pdf->MultiCell(0, 10, 'B) ' . htmlspecialchars($q['option_b']), 0, 'L');
                $this->pdf->MultiCell(0, 10, 'C) ' . htmlspecialchars($q['option_c']), 0, 'L');
                $this->pdf->MultiCell(0, 10, 'D) ' . htmlspecialchars($q['option_d']), 0, 'L');
            }
            
            if ($this->mode !== 'questions') {
                // Answer key
                $map = [
                    'A' => $q['option_a'],
                    'B' => $q['option_b'],
                    'C' => $q['option_c'],
                    'D' => $q['option_d'],
                ];
                $ans = strtoupper($q['correct_answer']);
                $ansText = isset($map[$ans]) ? $map[$ans] : '';
                $this->pdf->Ln(2);
                $this->pdf->MultiCell(0, 10, 'Answer: ' . htmlspecialchars($ans) . ') ' . htmlspecialchars($ansText), 0, 'L');
                if (!empty($q['explanation'])) {
                    $this->pdf->MultiCell(0, 10, 'Explanation: ' . htmlspecialchars($q['explanation']), 0, 'L');
                }
            }
            
            $this->pdf->Ln(5);
        }

        // Generate filename based on mode
        $suffix = '';
        if ($this->mode === 'questions') $suffix = '_questions_only';
        if ($this->mode === 'answers') $suffix = '_answer_key';

        $filename = 'mcq_questions_' . str_replace(' ', '_', strtolower($this->topic)) . $suffix . '.pdf';
        
        return $filename;
    }
    
    /**
     * Output the PDF to the browser for download
     */
    public function download() {
        $filename = $this->generate();
        $this->pdf->Output($filename, 'D');
        exit;
    }
    
    /**
     * Save the PDF to a file
     * 
     * @param string $path The path to save the PDF to
     * @return string The full path to the saved file
     */
    public function save($path = null) {
        $filename = $this->generate();
        $fullPath = $path ? $path . '/' . $filename : $filename;
        $this->pdf->Output($fullPath, 'F');
        return $fullPath;
    }
}