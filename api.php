<?php
session_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database Configuration
$host = 'localhost';
$db = 'personal_ledger';
$user = 'root'; // Change as needed
$pass = '';     // Change as needed

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die(json_encode(["error" => "Connection failed: " . $e->getMessage()]));
}

$method = $_SERVER['REQUEST_METHOD'];
$path = isset($_GET['action']) ? $_GET['action'] : '';

// --- LOGIN ROUTE ---
if ($method === 'POST' && $path === 'login') {
    $data = json_decode(file_get_contents("php://input"), true);
    $u = $data['username'] ?? '';
    $p = $data['password'] ?? '';

    $hashedPassword = md5($p);

    // Fetch id AND fullname
    $stmt = $pdo->prepare("SELECT id, fullname FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$u, $hashedPassword]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['fullname']; // Store fullname in session
        echo json_encode([
            "success" => true,
            "fullname" => $user['fullname']
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Invalid credentials"]);
    }
    exit;
}

// --- LOGOUT ROUTE ---
if ($path === 'logout') {
    session_destroy();
    echo json_encode(["success" => true]);
    exit;
}

// --- AUTH CHECK ---
// Stop here if user is not logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

// 1. GET ALL DATA
if ($method === 'GET' && $path === 'data') {
    $txs = $pdo->query("SELECT * FROM transactions ORDER BY tx_date DESC")->fetchAll();
    // Rename keys to match JS frontend expectations
    foreach ($txs as &$t) {
        $t['date'] = $t['tx_date'];
        $t['type'] = $t['tx_type'];
    }

    $pays = $pdo->query("SELECT * FROM payments ORDER BY payment_date DESC")->fetchAll();
    foreach ($pays as &$p) {
        $p['txId'] = $p['tx_id'];
        $p['date'] = $p['payment_date'];
    }

    echo json_encode(["transactions" => $txs, "payments" => $pays, "fullname" => $_SESSION['fullname'] ?? 'User']);
}

// 2. SAVE OR UPDATE TRANSACTION
if ($method === 'POST' && $path === 'transactions') {
    $data = json_decode(file_get_contents("php://input"), true);

    // Check if ID exists to determine if we Update or Insert
    $check = $pdo->prepare("SELECT id FROM transactions WHERE id = ?");
    $check->execute([$data['id']]);

    if ($check->fetch()) {
        // UPDATE existing record
        $stmt = $pdo->prepare("UPDATE transactions SET person=?, tx_date=?, tx_type=?, total=?, note=? WHERE id=?");
        $stmt->execute([
            $data['person'],
            $data['date'],
            $data['type'],
            $data['total'],
            $data['note'],
            $data['id']
        ]);
    } else {
        // INSERT new record
        $stmt = $pdo->prepare("INSERT INTO transactions (id, person, tx_date, tx_type, total, note) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['id'],
            $data['person'],
            $data['date'],
            $data['type'],
            $data['total'],
            $data['note']
        ]);
    }
    echo json_encode(["success" => true]);
    exit;
}

// 3. LOG NEW PAYMENT
if ($method === 'POST' && $path === 'payments') {
    $json = file_get_contents("php://input");
    $data = json_decode($json, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON input"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO payments (id, tx_id, amount, payment_date, note) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['id'],
            $data['txId'],    // JavaScript sends 'txId'
            $data['amount'],
            $data['date'],
            $data['note']
        ]);
        echo json_encode(["success" => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => $e->getMessage()]);
    }
    exit;
}

// 4. DELETE TRANSACTION
if ($method === 'DELETE' && $path === 'transactions') {
    $id = $_GET['id'];
    // You only need to delete the transaction. 
    // MySQL will handle deleting the related payments automatically.
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["success" => true]);
}

// 5. DELETE PAYMENT
if ($method === 'DELETE' && $path === 'payments') {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["success" => true]);
}
?>