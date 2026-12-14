
<?php

// خاص config/auth.php يكون مستدعى قبل هذا الملف

if (!isset($pdo)) {
    require_once __DIR__ . "/../config/database.php";
}

$currentUser = getCurrentUser();

if (!$currentUser) {
    return;
}

// إنشاء CSRF token إذا ما كانش موجود
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// 1. جلب المنتجات ذات المخزون المنخفض
$lowStockProducts = $pdo->query("
    SELECT
        pv.id AS variant_id,
        p.name AS product_name,
        pv.color,
        pv.size,
        pv.quantity,
        pv.min_stock
    FROM product_variants pv
    INNER JOIN products p ON p.id = pv.product_id
    WHERE pv.active = 1
      AND p.active = 1
      AND pv.quantity <= pv.min_stock
")->fetchAll(PDO::FETCH_ASSOC);

// 2. تعطيل الإشعارات للمنتجات التي عاد مخزونها طبيعياً
$pdo->exec("
    UPDATE notifications n
    SET n.is_active = 0
    WHERE n.is_active = 1
      AND NOT EXISTS (
          SELECT 1
          FROM product_variants pv
          INNER JOIN products p ON p.id = pv.product_id
          WHERE pv.id = n.variant_id
            AND pv.active = 1
            AND p.active = 1
            AND pv.quantity <= pv.min_stock
      )
");

// 3. جلب المستخدمين النشيطين
$users = $pdo->query("
    SELECT id
    FROM users
    WHERE active = 1
")->fetchAll(PDO::FETCH_COLUMN);

// 4. التحقق من الإشعار لكل مستخدم ولكل منتج
$checkNotification = $pdo->prepare("
    SELECT id
    FROM notifications
    WHERE user_id = ?
      AND variant_id = ?
      AND is_active = 1
    LIMIT 1
");

$insertNotification = $pdo->prepare("
    INSERT INTO notifications
        (user_id, variant_id, title, message, is_read, is_active)
    VALUES
        (?, ?, ?, ?, 0, 1)
");

foreach ($lowStockProducts as $product) {

    $title = "تنبيه انخفاض المخزون";

    $message = $product["product_name"]
        . " - الكمية المتبقية: "
        . $product["quantity"]
        . " (الحد الأدنى: "
        . $product["min_stock"]
        . ")";

    foreach ($users as $userId) {

        $checkNotification->execute([
            (int) $userId,
            (int) $product["variant_id"]
        ]);

        if (!$checkNotification->fetch()) {

            $insertNotification->execute([
                (int) $userId,
                (int) $product["variant_id"],
                $title,
                $message
            ]);
        }
    }
}

// 5. جلب إشعارات المستخدم الحالي
$userId = (int) $currentUser["id"];

$getNotifications = $pdo->prepare("
    SELECT id, variant_id, title, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
      AND is_active = 1
    ORDER BY created_at DESC
    LIMIT 15
");

$getNotifications->execute([$userId]);

$notifications = $getNotifications->fetchAll(PDO::FETCH_ASSOC);

// 6. عدد الإشعارات غير المقروءة
$countNotifications = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
      AND is_active = 1
      AND is_read = 0
");

$countNotifications->execute([$userId]);

$unreadNotifications = (int) $countNotifications->fetchColumn();
