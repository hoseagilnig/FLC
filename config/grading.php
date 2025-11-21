<?php
/**
 * Grading System Configuration
 * Automatically calculates grade and status from marks
 */

/**
 * Calculate grade from marks
 * 
 * @param float $marks The marks (0-100)
 * @return string The grade (HD, DI, CR, UP, PA, INC.)
 */
function calculateGrade($marks) {
    if ($marks === null || $marks === '') {
        return '';
    }
    
    $marks = floatval($marks);
    
    if ($marks >= 85 && $marks <= 100) {
        return 'HD';
    } elseif ($marks >= 75 && $marks <= 84) {
        return 'DI';
    } elseif ($marks >= 65 && $marks <= 74) {
        return 'CR';
    } elseif ($marks >= 60 && $marks <= 64) {
        return 'UP';
    } elseif ($marks >= 50 && $marks <= 59) {
        return 'PA';
    } elseif ($marks >= 0 && $marks <= 49) {
        return 'INC.';
    }
    
    return '';
}

/**
 * Calculate status from marks
 * 
 * @param float $marks The marks (0-100)
 * @return string The status (Pass, Fail, Incomplete)
 */
function calculateStatus($marks) {
    if ($marks === null || $marks === '') {
        return 'Incomplete';
    }
    
    $marks = floatval($marks);
    
    if ($marks >= 50) {
        return 'Pass';
    } elseif ($marks >= 0 && $marks < 50) {
        return 'Fail';
    }
    
    return 'Incomplete';
}

/**
 * Get grade description
 * 
 * @param string $grade The grade code
 * @return string The full description
 */
function getGradeDescription($grade) {
    $descriptions = [
        'HD' => 'High Distinction',
        'DI' => 'Distinction',
        'CR' => 'Credit',
        'UP' => 'Upper Pass',
        'PA' => 'Pass',
        'INC.' => 'Incomplete'
    ];
    
    return isset($descriptions[$grade]) ? $descriptions[$grade] : $grade;
}

/**
 * Get grade color class for display
 * 
 * @param string $grade The grade code
 * @return string Bootstrap color class
 */
function getGradeColor($grade) {
    $colors = [
        'HD' => 'success',
        'DI' => 'info',
        'CR' => 'primary',
        'UP' => 'warning',
        'PA' => 'secondary',
        'INC.' => 'danger'
    ];
    
    return isset($colors[$grade]) ? $colors[$grade] : 'secondary';
}

?>

