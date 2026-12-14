
<?php

require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (
    !isset($_SESSION["csrf_token"]) ||
    !isset($data["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $data["csrf_token"])
) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Invalid CSRF token"]);
    exit;
}

$user = getCurrentUser();

if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE notifications
    SET is_read = 1
    WHERE user_id = ?
      AND is_active = 1
");

$stmt->execute([(int) $user["id"]]);

echo json_encode(["success" => true]);
