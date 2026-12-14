
<?php

require_once __DIR__ . "/config/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

if (
    empty($_SESSION["password_verified"]) ||
    empty($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"])
) {
    header("Location: index.php");
    exit;
}

$userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);

if (!$userId || !setCurrentUser($userId)) {
    header("Location: index.php?choose=1");
    exit;
}

unset($_SESSION["password_verified"]);

header("Location: admin/index.php");
exit;
