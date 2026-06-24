
<?php
/**
 * Response Sheet Analyzer
 * Processes validated response sheets and generates comprehensive analytics
 */

class ResponseSheetAnalyzer {
    
    private $data;
    private $students = [];
    private $questions = [];
    private $sections = [];
    private $difficulties = [];
    
    /**
     * Analyze response sheet data
     * @param array $csvData Validated CSV data from ResponseSheetValidator
     * @return array Comprehensive analysis results
     */
    public function analyzeSheet($csvData) {
        // Remove headers marker
        unset($csvData['__headers__']);
        
        if (empty($csvData)) {
            return ['error' => 'No data to analyze'];
        }
        
        $this->data = $csvData;
        
        // Process data
        $this->processData();
        
        // Calculate all metrics
        $summary = $this->calculateSummary();
        $studentStats = $this->calculateStudentStats();
        $questionStats = $this->calculateQuestionStats();
        $difficultyStats = $this->calculateDifficultyStats();
        $sectionStats = $this->calculateSectionStats();
        
        return [
            'summary' => $summary,
            'students' => $studentStats,
            'questions' => $questionStats,
            'difficulty_stats' => $difficultyStats,
            'section_stats' => $sectionStats,
            'raw_data' => $this->data
        ];
    }
    
    /**
     * Process raw data into structured format
     */
    private function processData() {
        foreach ($this->data as $row) {
            $studentId = $row['student_id'] ?? $row['student_name'] ?? 'Unknown';
            $questionNo = $row['question_no'];
            $selected = strtoupper(trim($row['selected_option'] ?? ''));
            $correct = strtoupper(trim($row['correct_option']));
            $difficulty = strtolower(trim($row['difficulty'] ?? 'medium'));
            $section = trim($row['section'] ?? 'General');
            $timeTaken = isset($row['time_taken']) ? (int)$row['time_taken'] : 0;
            
            // Initialize student if not exists
            if (!isset($this->students[$studentId])) {
                $this->students[$studentId] = [
                    'id' => $studentId,
                    'name' => $row['student_name'] ?? $studentId,
                    'responses' => [],
                    'score' => 0,
                    'total' => 0,
                    'correct' => 0,
                    'wrong' => 0,
                    'skipped' => 0,
                    'time_taken' => 0
                ];
            }
            
            // Initialize question if not exists
            if (!isset($this->questions[$questionNo])) {
                $this->questions[$questionNo] = [
                    'question_no' => $questionNo,
                    'correct_option' => $correct,
                    'difficulty' => $difficulty,
                    'section' => $section,
                    'correct_count' => 0,
                    'wrong_count' => 0,
                    'skip_count' => 0,
                    'total_attempts' => 0
                ];
            }
            
            // Determine if answer is correct
            $isCorrect = false;
            $isSkipped = empty($selected);
            
            if (!$isSkipped) {
                $isCorrect = ($selected === $correct);
            }
            
            // Update student stats
            $this->students[$studentId]['responses'][$questionNo] = [
                'selected' => $selected,
                'correct' => $correct,
                'is_correct' => $isCorrect,
                'is_skipped' => $isSkipped,
                'time_taken' => $timeTaken
            ];
            
            $this->students[$studentId]['total']++;
            $this->students[$studentId]['time_taken'] += $timeTaken;
            
            if ($isSkipped) {
                $this->students[$studentId]['skipped']++;
                $this->questions[$questionNo]['skip_count']++;
            } elseif ($isCorrect) {
                $this->students[$studentId]['correct']++;
                $this->students[$studentId]['score']++;
                $this->questions[$questionNo]['correct_count']++;
            } else {
                $this->students[$studentId]['wrong']++;
                $this->questions[$questionNo]['wrong_count']++;
            }
            
            $this->questions[$questionNo]['total_attempts']++;
            
            // Track sections and difficulties
            if (!isset($this->sections[$section])) {
                $this->sections[$section] = ['correct' => 0, 'total' => 0];
            }
            if (!isset($this->difficulties[$difficulty])) {
                $this->difficulties[$difficulty] = ['correct' => 0, 'total' => 0];
            }
            
            $this->sections[$section]['total']++;
            $this->difficulties[$difficulty]['total']++;
            
            if ($isCorrect) {
                $this->sections[$section]['correct']++;
                $this->difficulties[$difficulty]['correct']++;
            }
        }
    }
    
    /**
     * Calculate summary metrics
     */
    private function calculateSummary() {
        $scores = array_column($this->students, 'score');
        $totalStudents = count($this->students);
        $totalQuestions = count($this->questions);
        
        if (empty($scores)) {
            return [
                'total_students' => 0,
                'total_questions' => 0,
                'class_average' => 0,
                'highest_score' => 0,
                'lowest_score' => 0,
                'median_score' => 0,
                'pass_rate' => 0
            ];
        }
        
        $classAverage = array_sum($scores) / $totalStudents;
        $highestScore = max($scores);
        $lowestScore = min($scores);
        
        // Calculate median
        sort($scores);
        $count = count($scores);
        $middle = floor($count / 2);
        $medianScore = ($count % 2 == 0) 
            ? ($scores[$middle - 1] + $scores[$middle]) / 2 
            : $scores[$middle];
        
        // Calculate pass rate (assuming 40% is passing)
        $passingScore = $totalQuestions * 0.4;
        $passedStudents = count(array_filter($scores, function($s) use ($passingScore) {
            return $s >= $passingScore;
        }));
        $passRate = ($passedStudents / $totalStudents) * 100;
        
        return [
            'total_students' => $totalStudents,
            'total_questions' => $totalQuestions,
            'class_average' => round($classAverage, 2),
            'class_average_percentage' => round(($classAverage / $totalQuestions) * 100, 2),
            'highest_score' => $highestScore,
            'lowest_score' => $lowestScore,
            'median_score' => round($medianScore, 2),
            'pass_rate' => round($passRate, 2)
        ];
    }
    
    /**
     * Calculate student-wise statistics
     */
    private function calculateStudentStats() {
        $students = array_values($this->students);
        $totalQuestions = count($this->questions);
        
        // Calculate percentages and ranks
        foreach ($students as &$student) {
            $student['percentage'] = $totalQuestions > 0 
                ? round(($student['score'] / $totalQuestions) * 100, 2) 
                : 0;
            
            // Determine grade
            if ($student['percentage'] >= 90) $student['grade'] = 'A+';
            elseif ($student['percentage'] >= 80) $student['grade'] = 'A';
            elseif ($student['percentage'] >= 70) $student['grade'] = 'B';
            elseif ($student['percentage'] >= 60) $student['grade'] = 'C';
            elseif ($student['percentage'] >= 40) $student['grade'] = 'D';
            else $student['grade'] = 'F';
            
            $student['status'] = $student['percentage'] >= 40 ? 'Pass' : 'Fail';
        }
        
        // Sort by score descending for ranking
        usort($students, function($a, $b) {
            return $b['score'] - $a['score'];
        });
        
        // Assign ranks
        $rank = 1;
        foreach ($students as &$student) {
            $student['rank'] = $rank++;
        }
        
        return $students;
    }
    
    /**
     * Calculate question-wise statistics
     */
    private function calculateQuestionStats() {
        $questions = array_values($this->questions);
        
        foreach ($questions as &$question) {
            $total = $question['total_attempts'];
            $question['accuracy'] = $total > 0 
                ? round(($question['correct_count'] / $total) * 100, 2) 
                : 0;
            
            // Classify difficulty based on accuracy
            if ($question['accuracy'] >= 70) {
                $question['perceived_difficulty'] = 'Easy';
            } elseif ($question['accuracy'] >= 40) {
                $question['perceived_difficulty'] = 'Medium';
            } else {
                $question['perceived_difficulty'] = 'Hard';
            }
        }
        
        // Sort by question number
        usort($questions, function($a, $b) {
            return $a['question_no'] - $b['question_no'];
        });
        
        return $questions;
    }
    
    /**
     * Calculate difficulty-level statistics
     */
    private function calculateDifficultyStats() {
        $stats = [];
        
        foreach ($this->difficulties as $difficulty => $data) {
            $stats[$difficulty] = [
                'correct' => $data['correct'],
                'total' => $data['total'],
                'accuracy' => $data['total'] > 0 
                    ? round(($data['correct'] / $data['total']) * 100, 2) 
                    : 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * Calculate section-wise statistics
     */
    private function calculateSectionStats() {
        $stats = [];
        
        foreach ($this->sections as $section => $data) {
            $stats[$section] = [
                'correct' => $data['correct'],
                'total' => $data['total'],
                'accuracy' => $data['total'] > 0 
                    ? round(($data['correct'] / $data['total']) * 100, 2) 
                    : 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * Get deep analytics for individual student
     */
    public function getStudentDeepAnalytics($studentId) {
        if (!isset($this->students[$studentId])) {
            return null;
        }
        
        $student = $this->students[$studentId];
        $responses = $student['responses'];
        
        // Topic-wise performance
        $topicPerformance = [];
        $weakTopics = [];
        $strongTopics = [];
        
        foreach ($responses as $qNo => $response) {
            if (!isset($this->questions[$qNo])) continue;
            
            $topic = $this->questions[$qNo]['section'];
            if (!isset($topicPerformance[$topic])) {
                $topicPerformance[$topic] = ['correct' => 0, 'total' => 0];
            }
            
            $topicPerformance[$topic]['total']++;
            if ($response['is_correct']) {
                $topicPerformance[$topic]['correct']++;
            }
        }
        
        // Identify weak and strong topics
        foreach ($topicPerformance as $topic => $perf) {
            $accuracy = ($perf['total'] > 0) ? ($perf['correct'] / $perf['total']) * 100 : 0;
            $perf['accuracy'] = round($accuracy, 2);
            
            if ($accuracy < 50) {
                $weakTopics[] = ['topic' => $topic, 'accuracy' => $perf['accuracy']];
            } elseif ($accuracy >= 80) {
                $strongTopics[] = ['topic' => $topic, 'accuracy' => $perf['accuracy']];
            }
        }
        
        // Performance level prediction
        $overallPercentage = $student['percentage'];
        if ($overallPercentage >= 80) {
            $performanceLevel = 'Advanced';
            $levelColor = '#10b981';
        } elseif ($overallPercentage >= 60) {
            $performanceLevel = 'Intermediate';
            $levelColor = '#3b82f6';
        } else {
            $performanceLevel = 'Beginner';
            $levelColor = '#f59e0b';
        }
        
        // Questions with mistakes
        $wrongQuestions = [];
        foreach ($responses as $qNo => $response) {
            if (!$response['is_correct'] && !$response['is_skipped']) {
                $wrongQuestions[] = [
                    'question_no' => $qNo,
                    'selected' => $response['selected'],
                    'correct' => $response['correct'],
                    'topic' => $this->questions[$qNo]['section'] ?? 'Unknown'
                ];
            }
        }
        
        return [
            'student_id' => $studentId,
            'name' => $student['name'],
            'score' => $student['score'],
            'total' => $student['total'],
            'percentage' => $student['percentage'],
            'correct' => $student['correct'],
            'wrong' => $student['wrong'],
            'skipped' => $student['skipped'],
            'time_taken' => $student['time_taken'],
            'topic_performance' => $topicPerformance,
            'weak_topics' => $weakTopics,
            'strong_topics' => $strongTopics,
            'performance_level' => $performanceLevel,
            'level_color' => $levelColor,
            'wrong_questions' => $wrongQuestions,
            'avg_time_per_question' => $student['total'] > 0 ? round($student['time_taken'] / $student['total'], 2) : 0
        ];
    }
    
    /**
     * Get top and bottom performers
     */
    public function getTopBottomPerformers($count = 5) {
        $students = array_values($this->students);
        $totalQuestions = count($this->questions);
        
        // Calculate percentage and other fields for each student
        foreach ($students as &$student) {
            $student['percentage'] = $totalQuestions > 0 
                ? round(($student['score'] / $totalQuestions) * 100, 2) 
                : 0;
            
            // Determine grade
            if ($student['percentage'] >= 90) $student['grade'] = 'A+';
            elseif ($student['percentage'] >= 80) $student['grade'] = 'A';
            elseif ($student['percentage'] >= 70) $student['grade'] = 'B';
            elseif ($student['percentage'] >= 60) $student['grade'] = 'C';
            elseif ($student['percentage'] >= 40) $student['grade'] = 'D';
            else $student['grade'] = 'F';
            
            $student['status'] = $student['percentage'] >= 40 ? 'Pass' : 'Fail';
        }
        
        // Sort by score descending
        usort($students, function($a, $b) {
            return $b['score'] - $a['score'];
        });
        
        // Assign ranks
        $rank = 1;
        foreach ($students as &$student) {
            $student['rank'] = $rank++;
        }
        
        $top = array_slice($students, 0, $count);
        $bottom = array_slice($students, -$count);
        
        return [
            'top' => $top,
            'bottom' => array_reverse($bottom)
        ];
    }
    
    /**
     * Detect duplicate entries
     */
    public function detectDuplicates() {
        $duplicates = [];
        $seen = [];
        
        foreach ($this->data as $row) {
            $studentId = $row['student_id'] ?? $row['student_name'] ?? 'Unknown';
            $questionNo = $row['question_no'];
            $key = $studentId . '_' . $questionNo;
            
            if (isset($seen[$key])) {
                $duplicates[] = [
                    'student_id' => $studentId,
                    'question_no' => $questionNo,
                    'message' => "Duplicate entry for student $studentId on question $questionNo"
                ];
            }
            $seen[$key] = true;
        }
        
        return $duplicates;
    }
    
    /**
     * Detect missing student IDs
     */
    public function detectMissingStudentIds() {
        $missing = [];
        $rowNum = 1;
        
        foreach ($this->data as $row) {
            $rowNum++;
            if (empty($row['student_id']) && empty($row['student_name'])) {
                $missing[] = [
                    'row' => $rowNum,
                    'message' => "Row $rowNum: Missing student identifier"
                ];
            }
        }
        
        return $missing;
    }
    
    /**
     * Get question reliability analysis
     */
    public function getQuestionReliability() {
        $reliability = [];
        
        foreach ($this->questions as $qNo => $qData) {
            $total = $qData['total_attempts'];
            $correct = $qData['correct_count'];
            // Calculate accuracy here instead of accessing undefined key
            $accuracy = $total > 0 ? round(($correct / $total) * 100, 2) : 0;
            
            // Classify reliability
            if ($accuracy >= 70) {
                $reliability_level = 'Easy';
                $color = '#10b981';
            } elseif ($accuracy >= 40) {
                $reliability_level = 'Moderate';
                $color = '#f59e0b';
            } else {
                $reliability_level = 'Difficult';
                $color = '#ef4444';
            }
            
            $reliability[] = [
                'question_no' => $qNo,
                'correct_count' => $correct,
                'wrong_count' => $qData['wrong_count'],
                'skip_count' => $qData['skip_count'],
                'total_attempts' => $total,
                'accuracy' => $accuracy,
                'reliability_level' => $reliability_level,
                'color' => $color
            ];
        }
        
        return $reliability;
    }
}
?>
