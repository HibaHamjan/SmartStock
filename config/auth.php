
<?php

require_once __DIR__ . "/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifier si le mot de passe partagé est configuré.
 */
function isAppPasswordConfigured(): bool
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT setting_value
         FROM app_settings
         WHERE setting_key = ?"
    );

    $stmt->execute(["shared_password_hash"]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Vérifier si l'utilisateur est connecté.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION["user_id"]);
}

/**
 * Récupérer les employés actifs.
 */
function getActiveUsers(): array
{
    global $pdo;

    $stmt = $pdo->query(
        "SELECT id, full_name
         FROM users
         WHERE active = 1
         ORDER BY full_name ASC"
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Vérifier le mot de passe partagé.
 */
function verifySharedPassword(string $password): bool
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT setting_value
         FROM app_settings
         WHERE setting_key = ?"
    );

    $stmt->execute(["shared_password_hash"]);

    $hash = $stmt->fetchColumn();

    return $hash !== false && password_verify($password, $hash);
}

/**
 * Vérifier si l'utilisateur possède un mot de passe personnel.
 */
function userHasPassword(int $userId): bool
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT password_hash
         FROM users
         WHERE id = ? AND active = 1"
    );

    $stmt->execute([$userId]);

    $hash = $stmt->fetchColumn();

    return $hash !== false && !empty($hash);
}

/**
 * Vérifier le mot de passe de l'utilisateur.
 * Ancien compte : mot de passe partagé.
 * Nouveau compte : mot de passe personnel.
 */
function verifyUserPassword(int $userId, string $password): bool
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT password_hash
         FROM users
         WHERE id = ? AND active = 1"
    );

    $stmt->execute([$userId]);

    $hash = $stmt->fetchColumn();

    if ($hash === false) {
        return false;
    }

    if (!empty($hash)) {
        return password_verify($password, $hash);
    }

    return verifySharedPassword($password);
}

/**
 * Définir l'utilisateur actif dans la session.
 */
function setCurrentUser(int $userId): bool
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id, full_name
         FROM users
         WHERE id = ? AND active = 1"
    );

    $stmt->execute([$userId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false;
    }

    session_regenerate_id(true);

    $_SESSION["user_id"] = (int) $user["id"];
    $_SESSION["full_name"] = $user["full_name"];

    return true;
}

/**
 * Récupérer l'utilisateur connecté.
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        "id" => $_SESSION["user_id"],
        "full_name" => $_SESSION["full_name"]
    ];
}

/**
 * Protéger une page.
 */
function requireLogin(string $redirect = "index.php"): void
{
    if (!isLoggedIn()) {
        header("Location: " . $redirect);
        exit;
    }
}

/**
 * Déconnecter l'utilisateur.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
