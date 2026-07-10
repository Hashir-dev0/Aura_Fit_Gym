<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/plan-document.php';
requireOnboardingComplete();

$member = currentUserWithProfile();
$workoutPlan = decodePlanJson($member['workout_plan'] ?? null);
$mealPlan = decodePlanJson($member['meal_plan'] ?? null);
$goalLabel = fitnessGoalLabel($member['fitness_goal'] ?? '');

$safeName = preg_replace('/[^a-zA-Z0-9]/', '-', explode(' ', $member['full_name'])[0]);
$html = buildPlanDocumentHtml($member, $workoutPlan, $mealPlan, $goalLabel);

$autoload = __DIR__ . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;

    $dompdf = new Dompdf\Dompdf(['isRemoteEnabled' => false]);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $filename = 'AuraFit-Plan-' . $safeName . '.pdf';
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
}

// Fallback: branded HTML download if Dompdf is not installed
$filename = 'AuraFit-Plan-' . $safeName . '.html';
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo $html;
