<?php
/**
 * QuestionSanitizer
 * ------------------
 * Centralized helpers to ensure AI-generated exam content never references
 * the source passage and remains student-friendly.
 */

if (!function_exists('sanitize_exam_phrase')) {
    /**
     * Remove context-revealing phrases and tidy whitespace.
     */
    function sanitize_exam_phrase(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        $clean = trim(html_entity_decode($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        if ($clean === '') {
            return '';
        }

        $patterns = [
            '/\b(?:according to|based on|as described in|as outlined in|as stated in|as mentioned in|as discussed in|as per|according)\s+(?:the\s+)?(?:above|provided|given|preceding|following|source|supporting|reference|reference\s+passage|context|text|passage|excerpt|material|information)\b[:,]?/i',
            '/\b(?:from|within|reading|using)\s+(?:the\s+)?(?:provided|above|given|source)\s+(?:passage|text|context|material|information)\b[:,]?/i',
            '/\b(?:refer\s+to|consider)\s+(?:the\s+)?(?:above|provided|given)\s+(?:text|passage|context|material|excerpt)\b[:,]?/i',
            '/\b(?:in|within)\s+(?:the\s+)?(?:given|provided|above|following)\s+(?:text|passage|context|material|excerpt)\b[:,]?/i',
            '/\b(?:with\s+respect\s+to|regarding)\s+(?:the\s+)?(?:provided|above|given)\s+(?:passage|text|context)\b[:,]?/i',
            '/\(?(?:Refer|reference)\s+to\s+(?:the\s+)?(?:above|provided|given)\s+(?:text|passage|context)\)?/i',
            // catch general leading phrases like "According to the passage," or "Based on the passage,"
            '/^(?:\s)*(?:according to|based on|according|as per|from the)\b[^\n]{0,80}?\b(?:passage|text|excerpt|provided|given|source)\b[:,]?/i',
        ];
        $clean = preg_replace($patterns, '', $clean);

        // Remove leading connectors left behind.
        $clean = preg_replace('/^(?:Based on|According to|From|Within|As described)[:,\s-]+/i', '', $clean);

        // Collapse whitespace and tidy punctuation gaps
        $clean = preg_replace('/\s{2,}/', ' ', $clean);
        $clean = preg_replace('/\s+([,.;:?])/u', '$1', $clean);
        $clean = preg_replace('/([\(\[])\s+/', '$1', $clean);
        $clean = preg_replace('/\s+([\)\]])/', '$1', $clean);

        return trim($clean);
    }
}

if (!function_exists('sanitize_question_payload')) {
    /**
     * Apply sanitization across a generated question array.
     */
    function sanitize_question_payload(array $question): array
    {
        if (isset($question['question'])) {
            $question['question'] = sanitize_exam_phrase($question['question']);
        }
        if (isset($question['question_text'])) {
            $question['question_text'] = sanitize_exam_phrase($question['question_text']);
        }
        if (isset($question['options']) && is_array($question['options'])) {
            $question['options'] = array_map(function ($opt) {
                return sanitize_exam_phrase((string)$opt);
            }, $question['options']);
        }
        foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $optKey) {
            if (isset($question[$optKey])) {
                $question[$optKey] = sanitize_exam_phrase($question[$optKey]);
            }
        }
        if (isset($question['correct_answer'])) {
            $question['correct_answer'] = sanitize_exam_phrase($question['correct_answer']);
        }
        if (isset($question['explanation'])) {
            $question['explanation'] = sanitize_exam_phrase($question['explanation']);
        }
        return $question;
    }
}

if (!function_exists('sanitize_question_collection')) {
    /**
     * Sanitize every question in a list.
     */
    function sanitize_question_collection(array $questions): array
    {
        return array_values(array_map('sanitize_question_payload', $questions));
    }
}
