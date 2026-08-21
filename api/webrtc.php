<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

$input = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input') ?: '{}';
    $input = json_decode($raw, true);
    if (!is_array($input)) $input = [];
    
    // Validate CSRF token for security hardening (Part 1 requirement)
    requireCsrfApi($input);
}

$action = $input['action'] ?? $_GET['action'] ?? '';
$db = getDB();

// ── Dynamically create the signaling table if not exists ──
function ensureWebRTCTable($db) {
    $db->exec("
        CREATE TABLE IF NOT EXISTS webrtc_sessions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            room_code VARCHAR(10) NOT NULL UNIQUE,
            host_user_id INT UNSIGNED NOT NULL,
            guest_user_id INT UNSIGNED DEFAULT NULL,
            offer TEXT,
            answer TEXT,
            host_candidates TEXT,
            guest_candidates TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_room (room_code)
        ) ENGINE=InnoDB;
    ");
}

try {
    ensureWebRTCTable($db);

    switch ($action) {
        
        /* ── Host starts session & saves SDP offer ── */
        case 'host':
            if ($method !== 'POST') throw new RuntimeException('POST required');
            $offer = $input['offer'] ?? '';
            if (empty($offer)) throw new RuntimeException('Offer SDP is required');

            // Generate a random unique room code
            $roomCode = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

            $stmt = $db->prepare("
                INSERT INTO webrtc_sessions (room_code, host_user_id, offer, host_candidates, guest_candidates)
                VALUES (:code, :host, :offer, '[]', '[]')
            ");
            $stmt->execute([
                ':code'  => $roomCode,
                ':host'  => $userId,
                ':offer' => $offer
            ]);

            echo json_encode([
                'success'   => true,
                'room_code' => $roomCode,
                'message'   => 'Lobby created successfully.'
            ]);
            break;

        /* ── Guest joins session, gets offer, saves SDP answer ── */
        case 'join':
            if ($method !== 'POST') throw new RuntimeException('POST required');
            $roomCode = strtoupper(trim($input['room_code'] ?? ''));
            $answer = $input['answer'] ?? '';

            if (empty($roomCode) || empty($answer)) {
                throw new RuntimeException('Room code and Answer SDP are required.');
            }

            // Get session
            $stmt = $db->prepare("SELECT * FROM webrtc_sessions WHERE room_code = ?");
            $stmt->execute([$roomCode]);
            $session = $stmt->fetch();
            if (!$session) throw new RuntimeException('Room not found.');

            // Update session with guest and answer
            $stmt = $db->prepare("
                UPDATE webrtc_sessions 
                SET guest_user_id = :guest, answer = :answer
                WHERE room_code = :code
            ");
            $stmt->execute([
                ':guest'  => $userId,
                ':answer' => $answer,
                ':code'   => $roomCode
            ]);

            echo json_encode([
                'success' => true,
                'offer'   => $session['offer'],
                'message' => 'Joined room successfully.'
            ]);
            break;

        /* ── Retrieve the offer (used by guest to get host's initial request) ── */
        case 'get_offer':
            $roomCode = strtoupper(trim($_GET['room_code'] ?? ''));
            $stmt = $db->prepare("SELECT offer FROM webrtc_sessions WHERE room_code = ?");
            $stmt->execute([$roomCode]);
            $res = $stmt->fetch();
            if (!$res) throw new RuntimeException('Room not found');

            echo json_encode([
                'success' => true,
                'offer'   => $res['offer']
            ]);
            break;

        /* ── Retrieve answer (used by host to check if guest joined) ── */
        case 'get_answer':
            $roomCode = strtoupper(trim($_GET['room_code'] ?? ''));
            $stmt = $db->prepare("SELECT answer, guest_user_id FROM webrtc_sessions WHERE room_code = ?");
            $stmt->execute([$roomCode]);
            $res = $stmt->fetch();
            if (!$res) throw new RuntimeException('Room not found');

            echo json_encode([
                'success' => true,
                'answer'  => $res['answer'],
                'joined'  => !empty($res['guest_user_id'])
            ]);
            break;

        /* ── Add ICE candidate ── */
        case 'add_candidate':
            if ($method !== 'POST') throw new RuntimeException('POST required');
            $roomCode = strtoupper(trim($input['room_code'] ?? ''));
            $candidate = $input['candidate'] ?? null;
            $role = $input['role'] ?? ''; // 'host' or 'guest'

            if (empty($roomCode) || !$candidate || !in_array($role, ['host', 'guest'], true)) {
                throw new RuntimeException('Invalid parameter format');
            }

            // Fetch session
            $stmt = $db->prepare("SELECT * FROM webrtc_sessions WHERE room_code = ?");
            $stmt->execute([$roomCode]);
            $session = $stmt->fetch();
            if (!$session) throw new RuntimeException('Room not found');

            $colName = ($role === 'host') ? 'host_candidates' : 'guest_candidates';
            $existing = json_decode($session[$colName] ?: '[]', true) ?: [];
            $existing[] = $candidate;

            $stmt = $db->prepare("UPDATE webrtc_sessions SET {$colName} = :cands WHERE room_code = :code");
            $stmt->execute([
                ':cands' => json_encode($existing),
                ':code'  => $roomCode
            ]);

            echo json_encode(['success' => true]);
            break;

        /* ── Get candidates ── */
        case 'get_candidates':
            $roomCode = strtoupper(trim($_GET['room_code'] ?? ''));
            $role = $_GET['role'] ?? ''; // target role to retrieve ('host' or 'guest')

            if (empty($roomCode) || !in_array($role, ['host', 'guest'], true)) {
                throw new RuntimeException('Invalid request parameters');
            }

            $stmt = $db->prepare("SELECT host_candidates, guest_candidates FROM webrtc_sessions WHERE room_code = ?");
            $stmt->execute([$roomCode]);
            $session = $stmt->fetch();
            if (!$session) throw new RuntimeException('Room not found');

            $colName = ($role === 'host') ? 'host_candidates' : 'guest_candidates';
            $candidates = json_decode($session[$colName] ?: '[]', true) ?: [];

            echo json_encode([
                'success'    => true,
                'candidates' => $candidates
            ]);
            break;

        /* ── Clear/cleanup session ── */
        case 'close':
            if ($method !== 'POST') throw new RuntimeException('POST required');
            $roomCode = strtoupper(trim($input['room_code'] ?? ''));
            $stmt = $db->prepare("DELETE FROM webrtc_sessions WHERE room_code = :code AND (host_user_id = :uid OR guest_user_id = :uid)");
            $stmt->execute([':code' => $roomCode, ':uid' => $userId]);

            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
