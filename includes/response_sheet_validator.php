<?php
/**
 * Response Sheet Validator
 * Strictly validates uploaded response sheets to ensure correct format
 */

class ResponseSheetValidator {
    
    private $errors = [];
    private $requiredColumns = ['student_id', 'question_no', 'selected_option', 'correct_option'];
    private $optionalColumns = ['student_name', 'time_taken', 'section', 'difficulty'];
    
    /**
     * Validate uploaded response sheet file
     * @param array $file $_FILES array element
     * @return array ['valid' => bool, 'errors' => array, 'data' => array]
     */
    public function validateResponseSheet($file) {
        $this->errors = [];
        
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            $this->errors[] = "No file uploaded.";
            return $this->returnResult(false);
        }
        
        // Check file size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            $this->errors[] = "File size exceeds 5MB limit.";
            return $this->returnResult(false);
        }
        
        // Check file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $this->errors[] = "Invalid file format. Only CSV files are accepted.";
            return $this->returnResult(false);
        }
        
        // Parse CSV file
        $csvData = $this->parseCSV($file['tmp_name']);
        if ($csvData === false) {
            $this->errors[] = "Failed to parse CSV file. File may be corrupted.";
            return $this->returnResult(false);
        }
        
        // Validate CSV structure
        if (!$this->validateStructure($csvData)) {
            return $this->returnResult(false);
        }
        
        // Validate data integrity
        if (!$this->validateData($csvData)) {
            return $this->returnResult(false);
        }
        
        return $this->returnResult(true, $csvData);
    }
    
    /**
     * Parse CSV file into array
     */
    private function parseCSV($filePath) {
        $data = [];
        $handle = fopen($filePath, 'r');
        
        if ($handle === false) {
            return false;
        }
        
        // Read header row
        $headers = fgetcsv($handle);
        if ($headers === false || empty($headers)) {
            fclose($handle);
            return false;
        }
        
        // Normalize headers (trim and lowercase)
        $headers = array_map(function($h) {
            return strtolower(trim($h));
        }, $headers);
        
        // Read data rows
        $rowNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }
            
            // Combine headers with row data
            if (count($row) === count($headers)) {
                $data[] = array_combine($headers, $row);
            } else {
                $this->errors[] = "Row $rowNum has incorrect number of columns.";
            }
        }
        
        fclose($handle);
        
        // Store headers for validation
        $data['__headers__'] = $headers;
        
        return $data;
    }
    
    /**
     * Validate CSV structure (required columns)
     */
    private function validateStructure($csvData) {
        if (empty($csvData) || !isset($csvData['__headers__'])) {
            $this->errors[] = "File is empty or has no data.";
            return false;
        }
        
        $headers = $csvData['__headers__'];
        $missingColumns = [];
        
        // Check for required columns
        foreach ($this->requiredColumns as $required) {
            // Allow alternative: either student_id OR student_name
            if ($required === 'student_id') {
                if (!in_array('student_id', $headers) && !in_array('student_name', $headers)) {
                    $missingColumns[] = 'student_id or student_name';
                }
            } else {
                if (!in_array($required, $headers)) {
                    $missingColumns[] = $required;
                }
            }
        }
        
        if (!empty($missingColumns)) {
            $this->errors[] = "Invalid file. Missing required columns: " . implode(', ', $missingColumns);
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate data integrity
     */
    private function validateData($csvData) {
        unset($csvData['__headers__']); // Remove headers from data
        
        if (empty($csvData)) {
            $this->errors[] = "No data rows found in file.";
            return false;
        }
        
        $rowNum = 1;
        foreach ($csvData as $row) {
            $rowNum++;
            
            // Validate question_no is numeric
            if (isset($row['question_no']) && !is_numeric($row['question_no'])) {
                $this->errors[] = "Row $rowNum: question_no must be numeric.";
            }
            
            // Validate selected_option is A/B/C/D or empty (skipped)
            if (isset($row['selected_option'])) {
                $selected = strtoupper(trim($row['selected_option']));
                if (!empty($selected) && !in_array($selected, ['A', 'B', 'C', 'D'])) {
                    $this->errors[] = "Row $rowNum: selected_option must be A, B, C, D, or empty.";
                }
            }
            
            // Validate correct_option is A/B/C/D
            if (isset($row['correct_option'])) {
                $correct = strtoupper(trim($row['correct_option']));
                if (!in_array($correct, ['A', 'B', 'C', 'D'])) {
                    $this->errors[] = "Row $rowNum: correct_option must be A, B, C, or D.";
                }
            } else {
                $this->errors[] = "Row $rowNum: correct_option is required.";
            }
            
            // Validate student identifier exists
            if (empty($row['student_id']) && empty($row['student_name'])) {
                $this->errors[] = "Row $rowNum: student_id or student_name is required.";
            }
        }
        
        // Stop if too many errors (likely wrong file format)
        if (count($this->errors) > 10) {
            $this->errors = array_slice($this->errors, 0, 10);
            $this->errors[] = "Too many errors. Please check if you uploaded the correct Response Sheet format.";
            return false;
        }
        
        return empty($this->errors);
    }
    
    /**
     * Return validation result
     */
    private function returnResult($valid, $data = null) {
        return [
            'valid' => $valid,
            'errors' => $this->errors,
            'data' => $data
        ];
    }
    
    /**
     * Get sample CSV format for download
     */
    public static function getSampleFormat() {
        return [
            ['student_id', 'student_name', 'question_no', 'selected_option', 'correct_option', 'difficulty', 'section'],
            ['S001', 'John Doe', '1', 'A', 'A', 'easy', 'Math'],
            ['S001', 'John Doe', '2', 'B', 'C', 'medium', 'Math'],
            ['S002', 'Jane Smith', '1', 'A', 'A', 'easy', 'Math'],
            ['S002', 'Jane Smith', '2', '', 'C', 'medium', 'Math'],
        ];
    }
}
?>
