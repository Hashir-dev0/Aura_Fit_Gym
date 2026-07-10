<?php
declare(strict_types=1);
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

$filter = $_GET['category'] ?? 'all';
$valid = ['all', 'flexibility', 'cardio', 'hiit', 'bodybuilding', 'crossfit'];
if (!in_array($filter, $valid, true)) {
    $filter = 'all';
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$slots = ['6:00 AM', '8:00 AM', '10:00 AM', '12:00 PM', '4:00 PM', '6:00 PM', '8:00 PM'];

try {
    if ($filter === 'all') {
        $stmt = getDB()->query('SELECT day_name, time_slot, class_name, category FROM schedule_classes ORDER BY FIELD(day_name, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"), time_slot');
    } else {
        $stmt = getDB()->prepare('SELECT day_name, time_slot, class_name, category FROM schedule_classes WHERE category = ? ORDER BY FIELD(day_name, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"), time_slot');
        $stmt->execute([$filter]);
    }
    $rows = $stmt->fetchAll();

    $grid = [];
    foreach ($days as $day) {
        $grid[$day] = array_fill_keys($slots, '—');
    }
    foreach ($rows as $row) {
        if (isset($grid[$row['day_name']][$row['time_slot']])) {
            $grid[$row['day_name']][$row['time_slot']] = $row['class_name'];
        }
    }

    echo json_encode(['success' => true, 'filter' => $filter, 'days' => $days, 'slots' => $slots, 'grid' => $grid]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
}
