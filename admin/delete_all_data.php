<?php

require_once __DIR__ . "/../config/auth.php";

requireLogin("../index.php");

$currentUser = getCurrentUser();

/**
 * الرجوع إلى لوحة التحكم مع رسالة.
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

// الطلب خاصو يكون POST فقط.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    deleteAllRedirect(
        "delete_error",
        "Invalid request."
    );
}

// التأكد من وجود المستخدم في الجلسة.
if (!is_array($currentUser) || empty($currentUser["id"])) {
    deleteAllRedirect(
        "delete_error",
        "User session is invalid."
    );
}

// =====================================
// CSRF PROTECTION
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
// CONFIRMATION PHRASE
// =====================================

$confirmation = trim(
    (string) ($_POST["confirmation"] ?? "")
);

if ($confirmation !== "SUPPRIMER TOUT") {
    deleteAllRedirect(
        "delete_error",
        "Confirmation phrase is incorrect."
    );
}

// =====================================
// VERIFY CURRENT USER PASSWORD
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
// OPTIONAL BACKUP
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
     * حذف بيانات InnoDB داخل transaction.
     *
     * الترتيب مهم بسبب Foreign Keys.
     */

    $pdo->beginTransaction();
    $inTransaction = true;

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

    /*
     * حذف إعدادات التطبيق الأخرى.
     *
     * الاحتفاظ بـ shared_password_hash ضروري
     * للحسابات القديمة التي تستعمل كلمة المرور المشتركة.
     */
    $pdo->exec(
        "DELETE FROM app_settings
         WHERE setting_key <> 'shared_password_hash'"
    );

    $pdo->commit();

    $inTransaction = false;
    $innoDbDeletionCommitted = true;

    /*
     * notifications محركها MyISAM.
     * لا يدعم rollback، لذلك نحذفها بعد commit.
     */
    $pdo->exec("DELETE FROM notifications");

    /*
     * لا نحذف جدول users.
     * لا نحذف كلمات مرور المستخدمين.
     * لا نحذف shared_password_hash.
     */

    $successMessage = $backupCreated
        ? "All application data was deleted successfully. Backup: " . $backupFilename
        : "All application data was deleted successfully.";

    deleteAllRedirect(
        "delete_success",
        $successMessage
    );

} catch (Throwable $e) {

    if (
        $inTransaction
        && $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    error_log(
        "SmartStock delete-all error: "
        . $e->getMessage()
    );

    if ($innoDbDeletionCommitted) {
        deleteAllRedirect(
            "delete_error",
            "Some data may already have been deleted. Restore the backup if needed and check the database."
        );
    }

    deleteAllRedirect(
        "delete_error",
        "Deletion failed. No InnoDB changes were committed."
    );
}