<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$currentUser = getCurrentUser();

// =====================================
// CSRF
// =====================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// =====================================
// NOTIFICATIONS
// =====================================

require_once __DIR__ . "/../includes/notifications.php";

// =====================================
// TIMEZONE: MOROCCO
// =====================================

$moroccoTimezone = new DateTimeZone("Africa/Casablanca");
$utcTimezone = new DateTimeZone("UTC");

$nowLocal = new DateTimeImmutable("now", $moroccoTimezone);

$todayLocalDate = $nowLocal->format("Y-m-d");
$currentMonth = $nowLocal->format("Y-m");

$todayStartLocal = $nowLocal->setTime(0, 0, 0);
$todayEndLocal = $todayStartLocal->modify("+1 day");

$todayStartUtc = $todayStartLocal
    ->setTimezone($utcTimezone)
    ->format("Y-m-d H:i:s");

$todayEndUtc = $todayEndLocal
    ->setTimezone($utcTimezone)
    ->format("Y-m-d H:i:s");

// الشهر الحالي حسب توقيت المغرب
$monthStartLocal = $nowLocal->modify("first day of this month")
    ->setTime(0, 0, 0);

$monthEndLocal = $monthStartLocal->modify("+1 month");

$monthStartUtc = $monthStartLocal
    ->setTimezone($utcTimezone)
    ->format("Y-m-d H:i:s");

$monthEndUtc = $monthEndLocal
    ->setTimezone($utcTimezone)
    ->format("Y-m-d H:i:s");

// =====================================
// TOTAL ACTIVE PRODUCTS
// =====================================

$totalProducts = (int) $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE active = 1
")->fetchColumn();

// =====================================
// LOW STOCK
// =====================================

$lowStock = (int) $pdo->query("
    SELECT COUNT(*)
    FROM product_variants pv
    INNER JOIN products p ON p.id = pv.product_id
    WHERE pv.active = 1
      AND p.active = 1
      AND pv.quantity <= pv.min_stock
")->fetchColumn();

// =====================================
// TOTAL SALES AFTER RETURNS
// =====================================

$totalSales = (float) $pdo->query("
    SELECT COALESCE(
        SUM(s.total - COALESCE(r.total_refund, 0)),
        0
    )
    FROM sales s
    LEFT JOIN (
        SELECT
            sale_id,
            SUM(total_refund) AS total_refund
        FROM returns
        GROUP BY sale_id
    ) r ON r.sale_id = s.id
    WHERE s.status = 'completed'
")->fetchColumn();

// =====================================
// TODAY SALES AFTER RETURNS
// =====================================

$stmt = $pdo->prepare("
    SELECT COALESCE(
        SUM(s.total - COALESCE(r.total_refund, 0)),
        0
    )
    FROM sales s
    LEFT JOIN (
        SELECT
            sale_id,
            SUM(total_refund) AS total_refund
        FROM returns
        GROUP BY sale_id
    ) r ON r.sale_id = s.id
    WHERE s.status = 'completed'
      AND s.created_at >= ?
      AND s.created_at < ?
");

$stmt->execute([
    $todayStartUtc,
    $todayEndUtc
]);

$todaySales = (float) $stmt->fetchColumn();

// =====================================
// SELLER RANKING
// CURRENT MONTH - NET SALES
// =====================================

$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.full_name,
        COALESCE(ss.total_sales, 0) AS total_sales,
        COALESCE(ss.sales_count, 0) AS sales_count

    FROM users u

    LEFT JOIN (
        SELECT
            s.user_id,
            SUM(
                s.total - COALESCE(r.total_refund, 0)
            ) AS total_sales,
            COUNT(*) AS sales_count

        FROM sales s

        LEFT JOIN (
            SELECT
                sale_id,
                SUM(total_refund) AS total_refund
            FROM returns
            GROUP BY sale_id
        ) r ON r.sale_id = s.id

        WHERE s.status = 'completed'
          AND s.created_at >= ?
          AND s.created_at < ?

        GROUP BY s.user_id

    ) ss ON ss.user_id = u.id

    WHERE u.active = 1

    ORDER BY
        total_sales DESC,
        sales_count DESC,
        u.full_name ASC
");

$stmt->execute([
    $monthStartUtc,
    $monthEndUtc
]);

$sellerRanking = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, "UTF-8") ?>"
      dir="<?= htmlspecialchars($direction, ENT_QUOTES, "UTF-8") ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SmartStock | <?= t("dashboard") ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        .dashboard-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
        }

        .user-info {
            color: #777;
            font-size: 14px;
        }

        .dashboard-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .dashboard-actions > a {
            padding: 10px 16px;
            border-radius: 9px;
            text-decoration: none;
            background: #6c63ff;
            color: white;
        }

        .dashboard-actions .logout {
            background: #dc3545;
        }

        /* NOTIFICATIONS */

        .notification-wrapper {
            position: relative;
        }

        .notification-button {
            position: relative;
            border: none;
            background: #f1f0ff;
            color: #5148d9;
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 22px;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -7px;
            right: -7px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-dropdown {
            display: none;
            position: absolute;
            top: 48px;
            right: 0;
            width: 330px;
            max-width: 85vw;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,.15);
            z-index: 1050;
            overflow: hidden;
        }

        .notification-dropdown.show {
            display: block;
        }

        .notification-heading {
            padding: 14px;
            font-weight: bold;
            border-bottom: 1px solid #eee;
        }

        .notification-item {
            padding: 13px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .notification-item.unread {
            background: #f1f0ff;
        }

        .notification-item small {
            display: block;
            color: #888;
            margin-top: 5px;
        }

        .notification-empty {
            padding: 20px;
            text-align: center;
            color: #888;
            font-size: 13px;
        }

        .notification-read-all {
            width: 100%;
            border: none;
            background: white;
            color: #5148d9;
            padding: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .notification-read-all:hover {
            background: #f1f0ff;
        }

        [dir="rtl"] .notification-dropdown {
            right: auto;
            left: 0;
        }

        [dir="rtl"] .notification-badge {
            right: auto;
            left: -7px;
        }

        /* MENU */

        .main-menu {
            background: white;
            padding: 16px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 28px;
        }

        .main-menu-title {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 13px;
            color: #555;
        }

        .menu-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .menu-links a {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 9px;
            background: #f1f0ff;
            color: #5148d9;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }

        .menu-links a:hover {
            background: #6c63ff;
            color: white;
        }

        /* STATISTICS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .stat-card-link {
            display: block;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card-link:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 22px rgba(0,0,0,0.10);
            color: inherit;
        }

        .stat-card-link:focus-visible {
            outline: 3px solid #6c63ff;
            outline-offset: 3px;
        }

        .stat-card h3 {
            color: #dc3545;
            font-size: 14px;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .stat-card .number {
            font-size: 27px;
            font-weight: bold;
            color: #6c63ff;
            overflow-wrap: anywhere;
        }

        .stat-card-hint {
            color: #6c63ff;
            font-size: 12px;
            font-weight: 600;
            margin-top: 12px;
        }

        .dashboard-welcome {
            color: #777;
            margin-bottom: 25px;
        }

        /* EXPORT */

        .export-section {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 28px;
        }

        .export-section h3 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .export-description {
            color: #777;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .export-filters {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .export-filters .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .export-filters label {
            font-size: 13px;
            font-weight: 600;
            color: #555;
        }

        .export-filters input {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 9px 12px;
        }

        .export-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .export-buttons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 16px;
            border-radius: 9px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: .2s;
        }

        .export-buttons a:hover {
            opacity: .88;
            transform: translateY(-2px);
            color: white;
        }

        .export-excel {
            background: #198754;
        }

        .export-pdf {
            background: #dc3545;
        }

        .export-note {
            color: #888;
            font-size: 12px;
            margin-top: 15px;
            margin-bottom: 0;
        }

        /* SCANNER */

        .scan-section {
            background: white;
            padding: 20px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 28px;
        }

        .dashboard-scan-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            border-radius: 12px;
            padding: 14px 20px;
            background: #6c63ff;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        .dashboard-scan-button:hover {
            background: #574ee8;
            transform: translateY(-2px);
        }

        /* SELLER RANKING */

        .seller-ranking {
            margin-top: 35px;
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .seller-ranking h3 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .seller-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 15px 10px;
            border-bottom: 1px solid #eee;
            flex-wrap: wrap;
        }

        .seller-row:last-child {
            border-bottom: none;
        }

        .seller-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .seller-position {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #f1f0ff;
            color: #5148d9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }

        .seller-name {
            color: #5148d9;
            text-decoration: none;
            font-weight: bold;
        }

        .seller-name:hover {
            text-decoration: underline;
        }

        .seller-count {
            color: #777;
            font-size: 12px;
            margin-top: 4px;
        }

        .seller-amount {
            font-weight: bold;
            color: #198754;
            font-size: 16px;
        }

        .empty-ranking {
            text-align: center;
            color: #777;
            padding: 25px 10px;
        }

        /* DELETE ALL DATA */

        .danger-tools {
            margin-top: 35px;
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            overflow: hidden;
        }

        .danger-tools summary {
            padding: 15px 20px;
            cursor: pointer;
            font-weight: 600;
            color: #777;
            background: #f8f9fa;
        }

        .danger-tools summary:hover {
            background: #f1f1f1;
        }

        .danger-tools-content {
            padding: 22px;
        }

        .danger-tools-content h4 {
            color: #dc3545;
            font-size: 17px;
            margin-bottom: 12px;
        }

        .danger-tools-content p {
            color: #777;
            font-size: 13px;
        }

        .danger-delete-button {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-weight: 600;
            cursor: pointer;
        }

        .danger-delete-button:hover {
            background: #bb2d3b;
        }

        .danger-tools input[type="password"],
        .danger-tools input[type="text"] {
            width: 100%;
            max-width: 450px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .delete-alert {
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .delete-alert.success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .delete-alert.error {
            background: #f8d7da;
            color: #842029;
        }

        [dir="rtl"] .dashboard-actions,
        [dir="rtl"] .menu-links {
            direction: rtl;
        }

        @media(max-width: 600px) {

            .dashboard-container {
                margin: 15px auto;
                padding: 12px;
            }

            .dashboard-scan-button {
                width: 100%;
            }

            .seller-row {
                align-items: flex-start;
            }

            .seller-amount {
                width: 100%;
                padding-inline-start: 47px;
            }

            .export-filters {
                align-items: stretch;
                flex-direction: column;
            }

            .export-filters .filter-group,
            .export-filters input {
                width: 100%;
            }

            .export-buttons a {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="dashboard-container">

    <!-- DELETE MESSAGES -->

    <?php if (isset($_GET["delete_success"])): ?>

        <div class="delete-alert success">
            <?= htmlspecialchars($_GET["delete_success"], ENT_QUOTES, "UTF-8") ?>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET["delete_error"])): ?>

        <div class="delete-alert error">
            <?= htmlspecialchars($_GET["delete_error"], ENT_QUOTES, "UTF-8") ?>
        </div>

    <?php endif; ?>

    <!-- HEADER -->

    <header class="dashboard-header">

        <div>

            <h1>SmartStock</h1>

            <p class="user-info">

                <?= $lang === "ar"
                    ? "متصل(ة) باسم: "
                    : "Connecté(e) en tant que : "
                ?>

                <strong>
                    <?= htmlspecialchars(
                        $currentUser["full_name"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </strong>

            </p>

        </div>

        <div class="dashboard-actions">

            <!-- NOTIFICATIONS -->

            <div class="notification-wrapper">

                <button
                    type="button"
                    class="notification-button"
                    id="notificationButton"
                    aria-label="Notifications"
                    aria-expanded="false"
                >

                    🔔

                    <?php if ($unreadNotifications > 0): ?>

                        <span class="notification-badge" id="notificationBadge">
                            <?= $unreadNotifications ?>
                        </span>

                    <?php endif; ?>

                </button>

                <div class="notification-dropdown" id="notificationDropdown">

                    <div class="notification-heading">

                        <?= $lang === "ar"
                            ? "الإشعارات"
                            : "Notifications"
                        ?>

                    </div>

                    <div id="notificationList">

                        <?php if (empty($notifications)): ?>

                            <div class="notification-empty">

                                <?= $lang === "ar"
                                    ? "لا توجد إشعارات."
                                    : "Aucune notification."
                                ?>

                            </div>

                        <?php else: ?>

                            <?php foreach ($notifications as $notification): ?>

                                <div class="notification-item <?= !$notification["is_read"] ? "unread" : "" ?>">

                                    <strong>
                                        <?= htmlspecialchars(
                                            $notification["title"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </strong>

                                    <div>
                                        <?= htmlspecialchars(
                                            $notification["message"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </div>

                                    <small>
                                        <?= htmlspecialchars(
                                            $notification["created_at"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </small>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <?php if ($unreadNotifications > 0): ?>

                        <button
                            type="button"
                            class="notification-read-all"
                            id="markNotificationsRead"
                        >

                            <?= $lang === "ar"
                                ? "تحديد الكل كمقروء"
                                : "Tout marquer comme lu"
                            ?>

                        </button>

                    <?php endif; ?>

                </div>

            </div>

            <a href="../change_password.php">

                <?= $lang === "ar"
                    ? "تغيير كلمة المرور"
                    : "Changer mon mot de passe"
                ?>

            </a>

            <a href="../logout.php" class="logout">
                <?= t("logout") ?>
            </a>

        </div>

    </header>

    <!-- MAIN MENU -->

    <nav class="main-menu">

        <div class="main-menu-title">

            <?= $lang === "ar"
                ? "القائمة الرئيسية"
                : "Menu principal"
            ?>

        </div>

        <div class="menu-links">

            <a href="../admin/index.php">
                <?= t("dashboard") ?>
            </a>

            <a href="../products/index.php">
                <?= $lang === "ar" ? "المنتجات" : "Produits" ?>
            </a>

            <a href="../categories/index.php">
                <?= $lang === "ar" ? "الفئات" : "Catégories" ?>
            </a>

            <a href="../products/create.php">
                <?= $lang === "ar" ? "إضافة منتج" : "Ajouter produit" ?>
            </a>

            <a href="../vendeur/index.php">
                <?= $lang === "ar" ? "بيع جديد" : "Nouvelle vente" ?>
            </a>

            <a href="../vendeur/history.php">
                <?= $lang === "ar" ? "سجل المبيعات" : "Historique ventes" ?>
            </a>

            <a href="sales.php">
                <?= $lang === "ar" ? "تقارير المبيعات" : "Rapports des ventes" ?>
            </a>

            <a href="../stock/history.php">
                <?= $lang === "ar" ? "سجل المخزون" : "Historique stock" ?>
            </a>

            <a href="../add_user.php">
                <?= $lang === "ar" ? "المستخدمون" : "Utilisateurs" ?>
            </a>

        </div>

    </nav>

    <!-- EXPORT SECTION -->

    <section class="export-section">

        <h3>
            <?= $lang === "ar"
                ? "📁 تصدير وحفظ التقارير"
                : "📁 Exporter et sauvegarder les rapports"
            ?>
        </h3>

        <p class="export-description">

            <?= $lang === "ar"
                ? "حمّل تقارير المخزون والمبيعات والأرباح بصيغ Excel أو PDF."
                : "Téléchargez les rapports du stock, des ventes et des bénéfices en Excel ou PDF."
            ?>

        </p>

        <div class="export-filters">

            <div class="filter-group">

                <label for="exportFrom">
                    <?= $lang === "ar" ? "من تاريخ" : "Date début" ?>
                </label>

                <input type="date" id="exportFrom">

            </div>

            <div class="filter-group">

                <label for="exportTo">
                    <?= $lang === "ar" ? "إلى تاريخ" : "Date fin" ?>
                </label>

                <input type="date" id="exportTo">

            </div>

        </div>

        <div class="export-buttons">

            <a
                href="export_excel.php"
                id="exportExcel"
                class="export-excel"
            >
                📊
                <?= $lang === "ar" ? "تحميل Excel" : "Télécharger Excel" ?>
            </a>

            <a
                href="export_pdf.php?type=stock"
                class="export-pdf export-link"
            >
                📦
                <?= $lang === "ar" ? "المخزون PDF" : "Stock PDF" ?>
            </a>

            <a
                href="export_pdf.php?type=sales"
                class="export-pdf export-link"
            >
                🧾
                <?= $lang === "ar" ? "المبيعات PDF" : "Ventes PDF" ?>
            </a>

            <a
                href="export_pdf.php?type=profit"
                class="export-pdf export-link"
            >
                💰
                <?= $lang === "ar" ? "الأرباح PDF" : "Bénéfices PDF" ?>
            </a>

        </div>

        <p class="export-note">

            <?= $lang === "ar"
                ? "اختيار الفترة يؤثر على تقارير المبيعات والأرباح. تقرير المخزون يعرض الحالة الحالية."
                : "La période filtre les ventes et les bénéfices. Le rapport du stock affiche l'état actuel."
            ?>

        </p>

    </section>

    <!-- SCANNER -->

    <div class="scan-section">

        <h4 class="fw-bold mb-2">

            <?= $lang === "ar"
                ? "مسح الباركود"
                : "Scanner un produit"
            ?>

        </h4>

        <p class="text-muted">

            <?= $lang === "ar"
                ? "امسح باركود المنتج للانتقال إلى صفحة البيع واختيار المنتج."
                : "Scannez le code-barres pour accéder à la page de vente et choisir le produit."
            ?>

        </p>

        <button
            type="button"
            id="dashboardScanButton"
            class="dashboard-scan-button"
        >

            <span style="font-size:23px;">&#128247;</span>

            <span>
                <?= $lang === "ar" ? "افتح الكاميرا" : "Ouvrir la caméra" ?>
            </span>

        </button>

        <div id="dashboardScannerMessage" class="small text-muted mt-3"></div>

    </div>

    <!-- DASHBOARD -->

    <h2><?= t("dashboard") ?></h2>

    <p class="dashboard-welcome">

        <?= $lang === "ar"
            ? "مرحباً بك في لوحة تحكم SmartStock."
            : "Bienvenue dans votre espace de gestion SmartStock."
        ?>

    </p>

    <!-- GENERAL STATISTICS -->

    <div class="stats-grid">

        <a href="../products/index.php" class="stat-card stat-card-link">

            <h3><?= t("available_products") ?></h3>

            <div class="number">
                <?= $totalProducts ?>
            </div>

            <div class="stat-card-hint">

                <?= $lang === "ar"
                    ? "عرض تفاصيل المنتجات ←"
                    : "Voir les détails des produits →"
                ?>

            </div>

        </a>

        <a href="sales.php" class="stat-card stat-card-link">

            <h3><?= t("total_sales") ?></h3>

            <div class="number">
                <?= number_format($totalSales, 2, ",", " ") ?> DH
            </div>

            <div class="stat-card-hint">

                <?= $lang === "ar"
                    ? "المبلغ بعد خصم المرتجعات - عرض التفاصيل ←"
                    : "Montant après retours - Voir les détails →"
                ?>

            </div>

        </a>

        <a href="low_stock.php" class="stat-card stat-card-link">

            <h3><?= t("low_stock") ?></h3>

            <div class="number">
                <?= $lowStock ?>
            </div>

            <div class="stat-card-hint">

                <?= $lang === "ar"
                    ? "عرض تفاصيل المخزون المنخفض ←"
                    : "Voir les détails du stock faible →"
                ?>

            </div>

        </a>

        <a href="today_sales.php" class="stat-card stat-card-link">

            <h3>

                <?= $lang === "ar"
                    ? "مبيعات اليوم"
                    : "Ventes du jour"
                ?>

            </h3>

            <div class="number">
                <?= number_format($todaySales, 2, ",", " ") ?> DH
            </div>

            <div class="stat-card-hint">

                <?= $lang === "ar"
                    ? "المبلغ بعد خصم مرتجعات اليوم - التفاصيل ←"
                    : "Après retours du jour - Voir les détails →"
                ?>

            </div>

        </a>

    </div>

    <!-- SELLER RANKING -->

    <section class="seller-ranking">

        <h3>

            <?= $lang === "ar"
                ? "ترتيب البائعين"
                : "Classement des vendeurs"
            ?>

        </h3>

        <p class="text-muted small">

            <?= $lang === "ar"
                ? "الترتيب حسب صافي المبيعات المكتملة خلال الشهر الحالي، بعد خصم المرتجعات."
                : "Classement selon les ventes nettes du mois actuel, après déduction des retours."
            ?>

        </p>

        <?php if (empty($sellerRanking)): ?>

            <div class="empty-ranking">

                <?= $lang === "ar"
                    ? "لا يوجد مستخدمون نشطون."
                    : "Aucun utilisateur actif."
                ?>

            </div>

        <?php else: ?>

            <?php foreach ($sellerRanking as $index => $seller): ?>

                <div class="seller-row">

                    <div class="seller-info">

                        <div class="seller-position">
                            <?= $index + 1 ?>
                        </div>

                        <div>

                            <a
                                class="seller-name"
                                href="seller_details.php?user_id=<?= (int) $seller["id"] ?>&month=<?= urlencode($currentMonth) ?>"
                            >
                                <?= htmlspecialchars(
                                    $seller["full_name"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </a>

                            <div class="seller-count">

                                <?= $lang === "ar"
                                    ? "عدد المبيعات: "
                                    : "Nombre de ventes : "
                                ?>

                                <?= (int) $seller["sales_count"] ?>

                            </div>

                        </div>

                    </div>

                    <div class="seller-amount">

                        <?= number_format(
                            (float) $seller["total_sales"],
                            2,
                            ",",
                            " "
                        ) ?>

                        DH

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- ADVANCED SETTINGS -->

    <details class="danger-tools">

        <summary>

            ⚙️

            <?= $lang === "ar"
                ? "الإعدادات المتقدمة"
                : "Paramètres avancés"
            ?>

        </summary>

        <div class="danger-tools-content">

            <h4>

                🗑️

                <?= $lang === "ar"
                    ? "حذف جميع بيانات التطبيق"
                    : "Supprimer toutes les données"
                ?>

            </h4>

            <p>

                <?= $lang === "ar"
                    ? "هذا الإجراء سيحذف المنتجات والفئات والمخزون والمبيعات والسجلات والإشعارات والإعدادات الأخرى. حسابات المستخدمين وكلمات مرورهم ستبقى محفوظة."
                    : "Cette action supprimera les produits, catégories, stocks, ventes, historiques, notifications et autres paramètres. Les comptes utilisateurs et leurs mots de passe seront conservés."
                ?>

            </p>

            <div class="alert alert-warning">

                <?= $lang === "ar"
                    ? "تحذير: الحذف نهائي. ننصح بإنشاء نسخة احتياطية قبل المتابعة."
                    : "Attention : cette suppression est définitive. Il est recommandé de créer une sauvegarde avant de continuer."
                ?>

            </div>

            <form
                method="POST"
                action="delete_all_data.php"
                id="deleteAllDataForm"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>"
                >

                <div class="form-check mb-3">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="create_backup"
                        id="createBackup"
                        checked
                    >

                    <label class="form-check-label" for="createBackup">

                        <?= $lang === "ar"
                            ? "إنشاء نسخة احتياطية SQL قبل الحذف"
                            : "Créer une sauvegarde SQL avant la suppression"
                        ?>

                    </label>

                </div>

                <div class="mb-3">

                    <label class="form-label fw-bold">

                        <?= $lang === "ar"
                            ? "كلمة المرور الحالية"
                            : "Mot de passe actuel"
                        ?>

                    </label>

                    <input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                    >

                </div>

                <div class="mb-3">

                    <label class="form-label fw-bold">

                        <?= $lang === "ar"
                            ? "اكتبي عبارة التأكيد: SUPPRIMER TOUT"
                            : "Tapez la confirmation : SUPPRIMER TOUT"
                        ?>

                    </label>

                    <input
                        type="text"
                        name="confirmation"
                        required
                        autocomplete="off"
                        placeholder="SUPPRIMER TOUT"
                    >

                </div>

                <button
                    type="submit"
                    class="danger-delete-button"
                >

                    🗑️

                    <?= $lang === "ar"
                        ? "حذف جميع البيانات نهائياً"
                        : "Supprimer définitivement les données"
                    ?>

                </button>

            </form>

        </div>

    </details>

</div>

<!-- CAMERA MODAL -->

<div
    class="modal fade"
    id="dashboardScannerModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">

                    <?= $lang === "ar"
                        ? "مسح الباركود"
                        : "Scanner un code-barres"
                    ?>

                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Fermer"
                ></button>

            </div>

            <div class="modal-body">

                <p class="text-muted small">

                    <?= $lang === "ar"
                        ? "وجهي الباركود نحو الكاميرا."
                        : "Placez le code-barres devant la caméra."
                    ?>

                </p>

                <div
                    id="dashboardBarcodeReader"
                    style="width:100%; overflow:hidden; border-radius:12px;"
                ></div>

                <div
                    id="dashboardScannerStatus"
                    class="small text-center text-muted mt-3"
                ></div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>

// =====================================
// NOTIFICATIONS
// =====================================

const notificationButton = document.getElementById("notificationButton");

const notificationDropdown = document.getElementById("notificationDropdown");

const markNotificationsRead = document.getElementById("markNotificationsRead");

notificationButton.addEventListener("click", function (event) {

    event.stopPropagation();

    const isOpen = notificationDropdown.classList.toggle("show");

    notificationButton.setAttribute(
        "aria-expanded",
        isOpen ? "true" : "false"
    );

});

document.addEventListener("click", function (event) {

    if (!event.target.closest(".notification-wrapper")) {

        notificationDropdown.classList.remove("show");

        notificationButton.setAttribute("aria-expanded", "false");

    }

});

if (markNotificationsRead) {

    markNotificationsRead.addEventListener("click", async function () {

        markNotificationsRead.disabled = true;

        try {

            const response = await fetch("../api/mark_notifications_read.php", {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({
                    csrf_token: <?= json_encode($csrfToken) ?>
                })

            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Request failed");
            }

            document.querySelectorAll(".notification-item.unread")
                .forEach(item => item.classList.remove("unread"));

            const badge = document.getElementById("notificationBadge");

            if (badge) {
                badge.remove();
            }

            markNotificationsRead.remove();

        } catch (error) {

            console.error(error);

            alert(
                <?= json_encode(
                    $lang === "ar"
                        ? "تعذر تحديث الإشعارات."
                        : "Impossible de mettre à jour les notifications."
                ) ?>
            );

            markNotificationsRead.disabled = false;

        }

    });

}

// =====================================
// EXPORT DATE FILTERS
// =====================================

const exportFrom = document.getElementById("exportFrom");
const exportTo = document.getElementById("exportTo");

const exportExcel = document.getElementById("exportExcel");
const exportLinks = document.querySelectorAll(".export-link");

function updateExportLinks() {

    const from = exportFrom.value;
    const to = exportTo.value;

    if (from && to && from > to) {

        exportTo.setCustomValidity(
            <?= json_encode(
                $lang === "ar"
                    ? "تاريخ النهاية يجب أن يكون بعد تاريخ البداية."
                    : "La date de fin doit être supérieure à la date de début."
            ) ?>
        );

        exportTo.reportValidity();

        return;
    }

    exportTo.setCustomValidity("");

    const params = new URLSearchParams();

    if (from) {
        params.set("from", from);
    }

    if (to) {
        params.set("to", to);
    }

    const query = params.toString();

    exportExcel.href = "export_excel.php" + (query ? "?" + query : "");

    exportLinks.forEach(link => {

        const url = new URL(link.href);

        url.searchParams.delete("from");
        url.searchParams.delete("to");

        if (from) {
            url.searchParams.set("from", from);
        }

        if (to) {
            url.searchParams.set("to", to);
        }

        link.href = url.pathname + url.search;

    });

}

exportFrom.addEventListener("change", updateExportLinks);
exportTo.addEventListener("change", updateExportLinks);

// =====================================
// BARCODE SCANNER
// =====================================

const scanButton = document.getElementById("dashboardScanButton");

const modalElement = document.getElementById("dashboardScannerModal");

const scannerStatus = document.getElementById("dashboardScannerStatus");

const generalMessage = document.getElementById("dashboardScannerMessage");

const scannerModal = new bootstrap.Modal(modalElement);

let dashboardScanner = null;
let scannerRunning = false;
let scannerStarting = false;
let barcodeDetected = false;

async function stopDashboardScanner() {

    if (dashboardScanner) {

        try {

            if (scannerRunning) {
                await dashboardScanner.stop();
            }

        } catch (error) {

            console.warn(error);

        }

        try {

            await dashboardScanner.clear();

        } catch (error) {

            console.warn(error);

        }

    }

    dashboardScanner = null;
    scannerRunning = false;
    scannerStarting = false;

}

scanButton.addEventListener("click", async () => {

    if (scannerRunning || scannerStarting) {
        return;
    }

    scannerStarting = true;
    barcodeDetected = false;

    scannerModal.show();

    scannerStatus.textContent = "Préparation de la caméra...";
    generalMessage.textContent = "";

    if (typeof Html5Qrcode === "undefined") {

        scannerStatus.textContent =
            "Impossible de charger le scanner. Vérifie ta connexion Internet.";

        scannerStarting = false;

        return;

    }

    try {

        dashboardScanner = new Html5Qrcode(
            "dashboardBarcodeReader",
            { verbose: false }
        );

        const cameras = await Html5Qrcode.getCameras();

        if (!cameras || cameras.length === 0) {
            throw new Error("Aucune caméra détectée.");
        }

        const selectedCamera =
            cameras.find(camera =>
                /back|rear|environment|arrière|dos/i.test(camera.label)
            ) || cameras[cameras.length - 1];

        scannerStatus.textContent =
            "Caméra activée. Place le code-barres devant la caméra.";

        await dashboardScanner.start(

            selectedCamera.id,

            {
                fps: 15,
                disableFlip: false
            },

            async (decodedText) => {

                if (barcodeDetected) {
                    return;
                }

                barcodeDetected = true;

                scannerStatus.textContent =
                    "Code détecté : " + decodedText;

                await stopDashboardScanner();

                scannerModal.hide();

                window.location.href =
                    "../vendeur/index.php?barcode=" +
                    encodeURIComponent(decodedText);

            },

            () => {}

        );

        scannerRunning = true;

    } catch (error) {

        console.error(error);

        scannerStatus.textContent =
            "Erreur caméra : " + (error.message || error);

        await stopDashboardScanner();

    } finally {

        scannerStarting = false;

    }

});

modalElement.addEventListener("hidden.bs.modal", async () => {

    await stopDashboardScanner();

});

// =====================================
// DELETE ALL DATA CONFIRMATION
// =====================================

const deleteAllDataForm = document.getElementById("deleteAllDataForm");

if (deleteAllDataForm) {

    deleteAllDataForm.addEventListener("submit", function (event) {

        const confirmed = confirm(
            "ATTENTION !\n\n" +
            "Toutes les données de SmartStock seront supprimées définitivement.\n\n" +
            "Les comptes utilisateurs et les mots de passe seront conservés.\n\n" +
            "Voulez-vous vraiment continuer ?"
        );

        if (!confirmed) {
            event.preventDefault();
        }

    });

}

</script>

</body>
</html>
