<?php

require_once __DIR__ . "/../config/auth.php";

requireLogin("../index.php");

$currentUser = getCurrentUser();

/**
 * Redirect avec message.
 */
function deleteAllRedirect(string $type, string $message): void
{
    header(
        "Location: index.php?"
        . $type
        . "="
        . urlencode($message)
    );

    exit;
}

// POST uniquement
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    deleteAllRedirect("delete_error", "Invalid request.");
}

// Vérification utilisateur
if (!is_array($currentUser) || empty($currentUser["id"])) {
    deleteAllRedirect("delete_error", "User session is invalid.");
}

// =====================================
// CSRF
// =====================================

$sessionToken = $_SESSION["csrf_token"] ?? "";
$submittedToken = $_POST["csrf_token"] ?? "";

if (
    !is_string($sessionToken)
    || !is_string($submittedToken)
    || $sessionToken === ""
    || !hash_equals($sessionToken, $submittedToken)
) {
    deleteAllRedirect(
        "delete_error",
        "Security verification failed. Please reload the page."
    );
}

// =====================================
// CONFIRMATION
// =====================================

$confirmation = $_POST["confirmation"] ?? "";

if (
    !is_string($confirmation)
    || trim($confirmation) !== "SUPPRIMER TOUT"
) {
    deleteAllRedirect(
        "delete_error",
        "Confirmation phrase is incorrect."
    );
}

// =====================================
// PASSWORD
// =====================================

$password = $_POST["password"] ?? "";

if (
    !is_string($password)
    || $password === ""
    || !verifyUserPassword((int)$currentUser["id"], $password)
) {
    deleteAllRedirect(
        "delete_error",
        "Incorrect password."
    );
}

// =====================================
// BACKUP OPTIONNEL
// =====================================

$backupCreated = false;
$backupFilename = null;

$createBackup = isset($_POST["create_backup"]);

if ($createBackup) {
    try {
        require_once __DIR__ . "/../scripts/backup.php";

        $backupResult = createSmartStockBackup($pdo);

        if (
            empty($backupResult["success"])
            || empty($backupResult["path"])
            || !is_file($backupResult["path"])
            || filesize($backupResult["path"]) <= 0
        ) {
            throw new RuntimeException(
                "Backup file could not be verified."
            );
        }

        $backupCreated = true;
        $backupFilename = $backupResult["filename"] ?? null;

    } catch (Throwable $e) {
        error_log(
            "SmartStock backup before deletion failed: "
            . $e->getMessage()
        );

        deleteAllRedirect(
            "delete_error",
            "Backup failed. No application data was deleted."
        );
    }
}

// =====================================
// DELETE APPLICATION DATA
// =====================================

$inTransaction = false;
$innoDbDeletionCommitted = false;

try {

    /*
     * Vérifier les tables nécessaires avant suppression.
     * Ne jamais supposer qu'une table existe.
     */

    $requiredTables = [
        "return_details",
        "returns",
        "sale_details",
        "stock_movements",
        "sales",
        "product_variants",
        "products",
        "categories",
        "notifications",
        "app_settings"
    ];

    $checkStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = ?
    ");

    foreach ($requiredTables as $table) {
        $checkStmt->execute([$table]);

        if ((int)$checkStmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                "Required table is missing: " . $table
            );
        }
    }

    /*
     * Vérifier que les tables transactionnelles
     * utilisent InnoDB.
     */

    $engineStmt = $pdo->query("
        SELECT TABLE_NAME, ENGINE
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND TABLE_NAME IN (
              'return_details',
              'returns',
              'sale_details',
              'stock_movements',
              'sales',
              'product_variants',
              'products',
              'categories',
              'app_settings'
          )
    ");

    $engines = [];

    foreach ($engineStmt->fetchAll(PDO::FETCH_ASSOC) as $tableInfo) {
        $engines[$tableInfo["TABLE_NAME"]] = strtoupper(
            (string)$tableInfo["ENGINE"]
        );
    }

    foreach ($requiredTables as $table) {
        if ($table === "notifications") {
            continue;
        }

        if (($engines[$table] ?? "") !== "INNODB") {
            throw new RuntimeException(
                "Unexpected storage engine for table: " . $table
            );
        }
    }

    /*
     * Vérifier le moteur réel de notifications.
     */

    $notificationEngine = $engines["notifications"] ?? "";

    if (!in_array($notificationEngine, ["INNODB", "MYISAM"], true)) {
        throw new RuntimeException(
            "Unsupported notifications storage engine."
        );
    }

    // =====================================
    // TRANSACTION
    // =====================================

    $pdo->beginTransaction();
    $inTransaction = true;

    // Détails المرتجعات
    $pdo->exec("DELETE FROM return_details");

    // المرتجعات
    $pdo->exec("DELETE FROM returns");

    // تفاصيل المبيعات
    $pdo->exec("DELETE FROM sale_details");

    // حركات المخزون
    $pdo->exec("DELETE FROM stock_movements");

    // المبيعات
    $pdo->exec("DELETE FROM sales");

    // متغيرات المنتجات
    $pdo->exec("DELETE FROM product_variants");

    // المنتجات
    $pdo->exec("DELETE FROM products");

    // الفئات
    $pdo->exec("DELETE FROM categories");

    // الاحتفاظ بكلمة المرور المشتركة
    $pdo->exec("
        DELETE FROM app_settings
        WHERE setting_key <> 'shared_password_hash'
    ");

    $pdo->commit();

    $inTransaction = false;
    $innoDbDeletionCommitted = true;

    /*
     * حذف الإشعارات بعد التأكد من محركها.
     * إذا كانت InnoDB نحذفها في transaction مستقلة.
     */

    $pdo->beginTransaction();

    $pdo->exec("DELETE FROM notifications");

    $pdo->commit();

    $successMessage = $backupCreated
        ? "All application data was deleted successfully. Backup: "
            . ($backupFilename ?? "Created")
        : "All application data was deleted successfully.";

    deleteAllRedirect(
        "delete_success",
        $successMessage
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "SmartStock delete-all error: "
        . $e->getMessage()
    );

    if ($innoDbDeletionCommitted) {
        deleteAllRedirect(
            "delete_error",
            "Application data was deleted but notification cleanup failed. Check the database."
        );
    }

    deleteAllRedirect(
        "delete_error",
        "Deletion failed. InnoDB changes were rolled back."
    );
}
