<?php
// router.php - Full PHP Backend & Static File Router for ParkEase

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Admin Credentials & Config
$ADMIN_PASSWORD = getenv('ADMIN_PASSWORD') ?: 'admin';
$ADMIN_TOKEN = getenv('ADMIN_TOKEN') ?: 'secure-admin-token-12345';

$SLOTS_CONFIG = [
    'A1' => ['id' => 'A1', 'type' => 'Car', 'rate' => 50, 'icon' => '🚗'],
    'A2' => ['id' => 'A2', 'type' => 'Car', 'rate' => 50, 'icon' => '🚗'],
    'A3' => ['id' => 'A3', 'type' => 'Car', 'rate' => 50, 'icon' => '🚗'],
    'A4' => ['id' => 'A4', 'type' => 'Car', 'rate' => 50, 'icon' => '🚗'],
    'A5' => ['id' => 'A5', 'type' => 'Car', 'rate' => 50, 'icon' => '🚗'],
    'B1' => ['id' => 'B1', 'type' => 'Bike', 'rate' => 20, 'icon' => '🏍️'],
    'B2' => ['id' => 'B2', 'type' => 'Bike', 'rate' => 20, 'icon' => '🏍️'],
    'B3' => ['id' => 'B3', 'type' => 'Bike', 'rate' => 20, 'icon' => '🏍️'],
    'B4' => ['id' => 'B4', 'type' => 'Bike', 'rate' => 20, 'icon' => '🏍️'],
    'B5' => ['id' => 'B5', 'type' => 'Bike', 'rate' => 20, 'icon' => '🏍️'],
    'C1' => ['id' => 'C1', 'type' => 'SUV', 'rate' => 80, 'icon' => '🚙'],
    'C2' => ['id' => 'C2', 'type' => 'SUV', 'rate' => 80, 'icon' => '🚙'],
    'C3' => ['id' => 'C3', 'type' => 'SUV', 'rate' => 80, 'icon' => '🚙'],
    'C4' => ['id' => 'C4', 'type' => 'EV', 'rate' => 120, 'icon' => '⚡'],
    'C5' => ['id' => 'C5', 'type' => 'EV', 'rate' => 120, 'icon' => '⚡']
];

// Helper: Get SQLite PDO Connection
function getDb() {
    $dbFile = __DIR__ . '/parkease.db';
    $pdo = new PDO("sqlite:" . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Create table if missing
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        bookingId TEXT PRIMARY KEY,
        slotId TEXT NOT NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        vehicleNumber TEXT NOT NULL,
        vehicleType TEXT NOT NULL,
        arrivalDate TEXT NOT NULL,
        arrivalTime TEXT NOT NULL,
        duration INTEGER NOT NULL,
        paymentMethod TEXT NOT NULL,
        cost INTEGER NOT NULL,
        timestamp TEXT NOT NULL
    )");

    // Seed if empty
    $count = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    if ($count == 0) {
        $today = date('Y-m-d');
        $now = date('n/j/Y, g:i:s A');
        $stmt = $pdo->prepare("INSERT INTO bookings 
            (bookingId, slotId, name, phone, vehicleNumber, vehicleType, arrivalDate, arrivalTime, duration, paymentMethod, cost, timestamp)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['PE-10482', 'A2', 'Rahul Sharma', '9876543210', 'DL-3C-AS-9876', 'Car', $today, '10:00', 3, 'UPI', 150, $now]);
        $stmt->execute(['PE-39281', 'B4', 'Vikram Singh', '9988776655', 'HR-26-Z-1122', 'Bike', $today, '14:30', 2, 'Card', 40, $now]);
        $stmt->execute(['PE-88421', 'C4', 'Priyanka Sen', '9560123456', 'UP-16-EV-5544', 'EV', $today, '11:15', 4, 'Wallet', 480, $now]);
    }

    return $pdo;
}

// Helper: Check Admin Authorization
function checkAdmin($ADMIN_TOKEN) {
    $headers = getallheaders();
    $auth = isset($headers['Authorization']) ? $headers['Authorization'] : (isset($headers['authorization']) ? $headers['authorization'] : '');
    if ($auth === "Bearer " . $ADMIN_TOKEN) {
        return true;
    }
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access. Valid admin token required.']);
    exit;
}

// Route API Requests
if (strpos($uri, '/api') === 0) {
    header('Content-Type: application/json');
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Health check
    if ($uri === '/api/health') {
        echo json_encode([
            'status' => 'healthy',
            'service' => 'ParkEase PHP API Server',
            'timestamp' => date('c')
        ]);
        exit;
    }

    // Slot Config
    if ($uri === '/api/slots') {
        echo json_encode([
            'totalSlots' => count($SLOTS_CONFIG),
            'slots' => $SLOTS_CONFIG
        ]);
        exit;
    }

    // Admin Login
    if ($uri === '/api/login' && $method === 'POST') {
        $password = isset($input['password']) ? $input['password'] : '';
        if (!$password) {
            http_response_code(400);
            echo json_encode(['error' => 'Password is required']);
            exit;
        }
        if ($password === $ADMIN_PASSWORD) {
            echo json_encode(['message' => 'Login successful', 'token' => $ADMIN_TOKEN]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid admin password']);
        }
        exit;
    }

    // Admin Verify Token
    if ($uri === '/api/admin/verify' && $method === 'GET') {
        checkAdmin($ADMIN_TOKEN);
        echo json_encode(['valid' => true, 'message' => 'Admin token is valid']);
        exit;
    }

    // Admin Get All Bookings
    if ($uri === '/api/admin/bookings' && $method === 'GET') {
        checkAdmin($ADMIN_TOKEN);
        $pdo = getDb();
        $stmt = $pdo->query("SELECT * FROM bookings ORDER BY timestamp DESC");
        echo json_encode($stmt->fetchAll());
        exit;
    }

    // Admin Delete Booking
    if (preg_match('#^/api/admin/bookings/([^/]+)$#', $uri, $m) && $method === 'DELETE') {
        checkAdmin($ADMIN_TOKEN);
        $slotId = strtoupper($m[1]);
        $pdo = getDb();
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE UPPER(slotId) = ?");
        $stmt->execute([$slotId]);
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => "No active booking found for slot $slotId"]);
        } else {
            echo json_encode(['message' => "Booking for slot $slotId cancelled successfully by admin"]);
        }
        exit;
    }

    // Get Active Bookings (Public)
    if ($uri === '/api/bookings' && $method === 'GET') {
        $pdo = getDb();
        $stmt = $pdo->query("SELECT * FROM bookings");
        $rows = $stmt->fetchAll();

        if (isset($_GET['format']) && $_GET['format'] === 'array') {
            echo json_encode($rows);
            exit;
        }

        $obj = new stdClass();
        foreach ($rows as $r) {
            $slot = $r['slotId'];
            $obj->$slot = $r;
        }
        echo json_encode($obj);
        exit;
    }

    // Search Bookings
    if ($uri === '/api/bookings/search' && $method === 'GET') {
        $query = isset($_GET['query']) ? trim($_GET['query']) : '';
        if (!$query) {
            http_response_code(400);
            echo json_encode(['error' => 'Search query parameter "query" is required']);
            exit;
        }
        $pdo = getDb();
        $term = "%$query%";
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE UPPER(slotId) LIKE UPPER(?) OR UPPER(bookingId) LIKE UPPER(?) OR UPPER(name) LIKE UPPER(?) OR UPPER(vehicleNumber) LIKE UPPER(?) OR phone LIKE ?");
        $stmt->execute([$term, $term, $term, $term, $term]);
        $rows = $stmt->fetchAll();
        echo json_encode(['count' => count($rows), 'results' => $rows]);
        exit;
    }

    // Get Specific Booking Details by Slot ID
    if (preg_match('#^/api/bookings/([^/]+)$#', $uri, $m) && $method === 'GET') {
        $slotId = strtoupper($m[1]);
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE UPPER(slotId) = ?");
        $stmt->execute([$slotId]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => "Slot $slotId is currently available"]);
        } else {
            echo json_encode($row);
        }
        exit;
    }

    // Create Booking
    if ($uri === '/api/bookings' && $method === 'POST') {
        $slotId = isset($input['slotId']) ? strtoupper($input['slotId']) : '';
        $name = isset($input['name']) ? $input['name'] : '';
        $phone = isset($input['phone']) ? $input['phone'] : '';
        $vehicleNumber = isset($input['vehicleNumber']) ? strtoupper($input['vehicleNumber']) : '';
        $arrivalDate = isset($input['arrivalDate']) ? $input['arrivalDate'] : '';
        $arrivalTime = isset($input['arrivalTime']) ? $input['arrivalTime'] : '';
        $duration = isset($input['duration']) ? (int)$input['duration'] : 0;
        $vehicleType = isset($input['vehicleType']) ? $input['vehicleType'] : '';
        $paymentMethod = isset($input['paymentMethod']) ? $input['paymentMethod'] : 'UPI';
        $bookingId = isset($input['bookingId']) ? $input['bookingId'] : '';
        $cost = isset($input['cost']) ? (int)$input['cost'] : 0;
        $timestamp = isset($input['timestamp']) ? $input['timestamp'] : date('n/j/Y, g:i:s A');

        if (!$slotId || !$name || !$phone || !$vehicleNumber || !$arrivalDate || !$arrivalTime || $duration <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required booking parameters.']);
            exit;
        }

        if (!isset($SLOTS_CONFIG[$slotId])) {
            http_response_code(400);
            echo json_encode(['error' => "Invalid slot ID $slotId"]);
            exit;
        }

        if (!$bookingId) {
            $bookingId = 'PE-' . rand(10000, 99999);
        }

        if (!$vehicleType) {
            $vehicleType = $SLOTS_CONFIG[$slotId]['type'];
        }

        if ($cost <= 0) {
            $rate = $SLOTS_CONFIG[$slotId]['rate'];
            $cost = $rate * $duration;
        }

        $pdo = getDb();
        // Check existing
        $check = $pdo->prepare("SELECT * FROM bookings WHERE UPPER(slotId) = ?");
        $check->execute([$slotId]);
        if ($existing = $check->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => "Slot $slotId is already reserved by " . $existing['name']]);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO bookings 
            (bookingId, slotId, name, phone, vehicleNumber, vehicleType, arrivalDate, arrivalTime, duration, paymentMethod, cost, timestamp)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$bookingId, $slotId, $name, $phone, $vehicleNumber, $vehicleType, $arrivalDate, $arrivalTime, $duration, $paymentMethod, $cost, $timestamp]);

        http_response_code(201);
        echo json_encode([
            'message' => 'Booking created successfully',
            'bookingId' => $bookingId,
            'slotId' => $slotId,
            'cost' => $cost
        ]);
        exit;
    }

    // Cancel Booking (Public)
    if (preg_match('#^/api/bookings/([^/]+)$#', $uri, $m) && $method === 'DELETE') {
        $slotId = strtoupper($m[1]);
        $pdo = getDb();
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE UPPER(slotId) = ?");
        $stmt->execute([$slotId]);
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => "Booking not found for slot $slotId"]);
        } else {
            echo json_encode(['message' => "Booking for slot $slotId cancelled successfully"]);
        }
        exit;
    }

    // System Analytics & Stats
    if ($uri === '/api/stats' && $method === 'GET') {
        $pdo = getDb();
        $rows = $pdo->query("SELECT * FROM bookings")->fetchAll();
        $totalSlots = count($SLOTS_CONFIG);
        $bookedSlots = count($rows);
        $availableSlots = $totalSlots - $bookedSlots;
        $occupancyRate = round(($bookedSlots / $totalSlots) * 100);
        $totalRevenue = array_reduce($rows, function($sum, $r) { return $sum + ($r['cost'] ?? 0); }, 0);

        $typeBreakdown = ['Car' => 0, 'Bike' => 0, 'SUV' => 0, 'EV' => 0];
        foreach ($rows as $r) {
            $vt = $r['vehicleType'] ?? '';
            if (isset($typeBreakdown[$vt])) {
                $typeBreakdown[$vt]++;
            }
        }

        echo json_encode([
            'totalSlots' => $totalSlots,
            'bookedSlots' => $bookedSlots,
            'availableSlots' => $availableSlots,
            'occupancyRate' => "{$occupancyRate}%",
            'totalRevenue' => "₹{$totalRevenue}",
            'vehicleBreakdown' => $typeBreakdown
        ]);
        exit;
    }

    // Contact form
    if ($uri === '/api/contact' && $method === 'POST') {
        $name = isset($input['name']) ? $input['name'] : '';
        $email = isset($input['email']) ? $input['email'] : '';
        $message = isset($input['message']) ? $input['message'] : '';
        if (!$name || !$email || !$message) {
            http_response_code(400);
            echo json_encode(['error' => 'Please provide name, email, and message.']);
            exit;
        }
        echo json_encode(['message' => 'Thank you for reaching out! Your message has been received.']);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
    exit;
}

// Serve Static Frontend Files from public/
$publicDir = __DIR__ . '/public';
$filePath = $publicDir . $uri;

if ($uri === '/' || $uri === '') {
    $filePath = $publicDir . '/index.html';
} elseif ($uri === '/admin' || $uri === '/admin.html') {
    $filePath = $publicDir . '/admin.html';
}

if (file_exists($filePath) && !is_dir($filePath)) {
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    $mimeTypes = [
        'html' => 'text/html; charset=utf-8',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'ico' => 'image/x-icon',
        'svg' => 'image/svg+xml'
    ];
    if (isset($mimeTypes[$ext])) {
        header("Content-Type: " . $mimeTypes[$ext]);
    }
    readfile($filePath);
    exit;
}

// Fallback to index.html or 404
if (file_exists($publicDir . '/index.html')) {
    header("Content-Type: text/html; charset=utf-8");
    readfile($publicDir . '/index.html');
    exit;
}

http_response_code(404);
echo "404 Not Found";
