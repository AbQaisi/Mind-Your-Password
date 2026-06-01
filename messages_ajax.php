<?php
require_once 'includes/functions.php';
require_once 'includes/db.php';
start_session();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$uid    = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

$conn->query("CREATE TABLE IF NOT EXISTS conversation_keys (
    convo_key   VARCHAR(64) PRIMARY KEY,
    salt        VARCHAR(128) NOT NULL,
    verifier    MEDIUMTEXT,
    verifier_iv VARCHAR(128),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS messages (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    sender_id         INT NOT NULL,
    recipient_id      INT NOT NULL,
    encrypted_content MEDIUMTEXT NOT NULL,
    content_iv        VARCHAR(128) NOT NULL,
    sent_at           DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read           TINYINT(1) DEFAULT 0,
    FOREIGN KEY (sender_id)    REFERENCES users(ID) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(ID) ON DELETE CASCADE
)");

function convo_key($a, $b) {
    return min($a, $b) . '-' . max($a, $b);
}

switch ($action) {

    case 'verify_password':
        $password = $_POST['password'] ?? '';
        if ($password === '') { echo json_encode(['success' => false]); exit; }
        $stmt = $conn->prepare("SELECT Password FROM users WHERE ID = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $ok = false;
        if ($row) {
            if (password_verify($password, $row['Password'])) {
                $ok = true;
            } elseif (hash('sha256', $password) === $row['Password']) {
                $new_hash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $conn->prepare("UPDATE users SET Password=? WHERE ID=?");
                $upd->bind_param("si", $new_hash, $uid);
                $upd->execute(); $upd->close();
                $ok = true;
            }
        }
        echo json_encode(['success' => $ok]);
        break;

    case 'report_convo_failure':
        $other = (int)($_POST['other_id'] ?? 0);
        if (!$other) { echo json_encode(['success' => false]); exit; }
        $ck      = convo_key($uid, $other);
        $lock_id = $uid . '_' . $ck;
        $lock    = record_failure($conn, $lock_id, 'convo_key');
        echo json_encode(['success' => true, 'locked' => $lock['locked'],
                          'seconds_left' => $lock['seconds_left'], 'attempts_left' => $lock['attempts_left']]);
        break;

    case 'clear_convo_lockout':
        $other = (int)($_POST['other_id'] ?? 0);
        if (!$other) { echo json_encode(['success' => false]); exit; }
        $ck      = convo_key($uid, $other);
        $lock_id = $uid . '_' . $ck;
        clear_lockout($conn, $lock_id, 'convo_key');
        echo json_encode(['success' => true]);
        break;

    case 'get_convo_info':
        $other = (int)($_GET['user_id'] ?? 0);
        if (!$other) { echo json_encode(['success' => false]); exit; }
        $ck      = convo_key($uid, $other);
        $lock_id = $uid . '_' . $ck;
        $lock    = check_lockout($conn, $lock_id, 'convo_key');
        if ($lock['locked']) {
            echo json_encode(['success' => true, 'locked' => true, 'seconds_left' => $lock['seconds_left']]);
            exit;
        }
        $stmt = $conn->prepare("SELECT salt, verifier, verifier_iv FROM conversation_keys WHERE convo_key = ?");
        $stmt->bind_param("s", $ck);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
        if ($res->num_rows === 0) {
            $salt = base64_encode(random_bytes(16));
            $ins  = $conn->prepare("INSERT INTO conversation_keys (convo_key, salt) VALUES (?, ?)");
            $ins->bind_param("ss", $ck, $salt);
            $ins->execute();
            $ins->close();
            echo json_encode(['success' => true, 'salt' => $salt, 'has_verifier' => false]);
        } else {
            $row = $res->fetch_assoc();
            echo json_encode([
                'success'      => true,
                'salt'         => $row['salt'],
                'has_verifier' => !empty($row['verifier']),
                'verifier'     => $row['verifier'],
                'verifier_iv'  => $row['verifier_iv']
            ]);
        }
        break;

    case 'set_convo_verifier':
        $other    = (int)($_POST['other_id'] ?? 0);
        $verifier = $_POST['verifier']    ?? '';
        $viv      = $_POST['verifier_iv'] ?? '';
        if (!$other || !$verifier || !$viv) { echo json_encode(['success' => false]); exit; }
        $ck   = convo_key($uid, $other);
        $stmt = $conn->prepare("UPDATE conversation_keys SET verifier = ?, verifier_iv = ?
                                WHERE convo_key = ? AND (verifier IS NULL OR verifier = '')");
        $stmt->bind_param("sss", $verifier, $viv, $ck);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true]);
        break;

    case 'get_users':
        $r     = $conn->query("SELECT ID, Username FROM users WHERE ID != $uid AND Username != 'admin' ORDER BY Username");
        $users = [];
        while ($row = $r->fetch_assoc()) $users[] = $row;
        echo json_encode(['success' => true, 'users' => $users]);
        break;

    case 'get_conversations':
        $r = $conn->query("
            SELECT u.ID AS other_id, u.Username AS other_name, lm.sent_at,
                   (SELECT COUNT(*) FROM messages
                    WHERE sender_id = u.ID AND recipient_id = $uid AND is_read = 0) AS unread
            FROM (
                SELECT CASE WHEN sender_id = $uid THEN recipient_id ELSE sender_id END AS other_id,
                       MAX(id) AS last_id
                FROM messages
                WHERE sender_id = $uid OR recipient_id = $uid
                GROUP BY other_id
            ) conv
            JOIN users    u  ON u.ID  = conv.other_id
            JOIN messages lm ON lm.id = conv.last_id
            ORDER BY lm.sent_at DESC
        ");
        $convs = [];
        while ($row = $r->fetch_assoc()) $convs[] = $row;
        echo json_encode(['success' => true, 'conversations' => $convs, 'my_id' => $uid]);
        break;

    case 'get_messages':
        $other = (int)($_GET['user_id'] ?? 0);
        if (!$other) { echo json_encode(['success' => false]); exit; }
        $conn->query("UPDATE messages SET is_read = 1 WHERE sender_id = $other AND recipient_id = $uid");
        $r = $conn->query("
            SELECT id, sender_id, encrypted_content, content_iv, sent_at
            FROM messages
            WHERE (sender_id = $uid AND recipient_id = $other)
               OR (sender_id = $other AND recipient_id = $uid)
            ORDER BY sent_at ASC
        ");
        $msgs = [];
        while ($row = $r->fetch_assoc()) $msgs[] = $row;
        echo json_encode(['success' => true, 'messages' => $msgs, 'my_id' => $uid]);
        break;

    case 'send_message':
        $recipient_id = (int)($_POST['recipient_id'] ?? 0);
        $ec = $_POST['encrypted_content'] ?? '';
        $iv = $_POST['content_iv']        ?? '';
        if (!$recipient_id || !$ec || !$iv) { echo json_encode(['success' => false, 'error' => 'Missing fields']); exit; }
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, encrypted_content, content_iv) VALUES (?,?,?,?)");
        $stmt->bind_param("iiss", $uid, $recipient_id, $ec, $iv);
        $stmt->execute();
        $new_id = $conn->insert_id;
        $stmt->close();
        echo json_encode(['success' => true, 'id' => $new_id]);
        break;

    case 'rekey_messages':
        $other    = (int)($_POST['other_id']   ?? 0);
        $msgs_raw = $_POST['messages']          ?? '';
        $verifier = $_POST['verifier']          ?? '';
        $viv      = $_POST['verifier_iv']       ?? '';
        if (!$other || !$msgs_raw || !$verifier || !$viv) { echo json_encode(['success' => false, 'error' => 'Missing fields']); exit; }
        $msgs = json_decode($msgs_raw, true);
        if (!is_array($msgs)) { echo json_encode(['success' => false, 'error' => 'Invalid messages']); exit; }
        $stmt = $conn->prepare("UPDATE messages SET encrypted_content = ?, content_iv = ?
                                WHERE id = ? AND (sender_id = ? OR recipient_id = ?)");
        foreach ($msgs as $m) {
            $id = (int)($m['id'] ?? 0);
            $ec = $m['encrypted_content'] ?? '';
            $iv = $m['content_iv']        ?? '';
            if (!$id || !$ec || !$iv) continue;
            $stmt->bind_param("ssiii", $ec, $iv, $id, $uid, $uid);
            $stmt->execute();
        }
        $stmt->close();
        $ck   = convo_key($uid, $other);
        $stmt = $conn->prepare("UPDATE conversation_keys SET verifier = ?, verifier_iv = ? WHERE convo_key = ?");
        $stmt->bind_param("sss", $verifier, $viv, $ck);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true]);
        break;

    case 'delete_conversation':
        $other = (int)($_POST['other_id'] ?? 0);
        if (!$other) { echo json_encode(['success' => false, 'error' => 'Missing other_id']); exit; }
        // Delete every message between the two users (both directions)
        $stmt = $conn->prepare("DELETE FROM messages WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)");
        $stmt->bind_param("iiii", $uid, $other, $other, $uid);
        $stmt->execute();
        $stmt->close();
        // Delete the shared conversation key so no trace remains
        $ck   = convo_key($uid, $other);
        $stmt = $conn->prepare("DELETE FROM conversation_keys WHERE convo_key = ?");
        $stmt->bind_param("s", $ck);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true]);
        break;

    case 'unread_count':
        $r = $conn->query("SELECT COUNT(*) AS c FROM messages WHERE recipient_id = $uid AND is_read = 0");
        echo json_encode(['count' => (int)$r->fetch_assoc()['c']]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}
