<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/languages.php';
requireLogin('../index.php');

$currentUser = getCurrentUser();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

require_once __DIR__ . '/../includes/notifications.php';

$moroccoTimezone = new DateTimeZone('Africa/Casablanca');
$utcTimezone = new DateTimeZone('UTC');

$nowLocal = new DateTimeImmutable('now', $moroccoTimezone);

$todayLocal = $nowLocal->setTime(0, 0, 0);
$tomorrowLocal = $todayLocal->modify('+1 day');

$monthStartLocal = $nowLocal
    ->modify('first day of this month')
    ->setTime(0, 0, 0);

$nextMonthLocal = $monthStartLocal->modify('+1 month');

$todayStartUtc = $todayLocal
    ->setTimezone($utcTimezone)
    ->format('Y-m-d H:i:s');

$todayEndUtc = $tomorrowLocal
    ->setTimezone($utcTimezone)
    ->format('Y-m-d H:i:s');

$monthStartUtc = $monthStartLocal
    ->setTimezone($utcTimezone)
    ->format('Y-m-d H:i:s');

$monthEndUtc = $nextMonthLocal
    ->setTimezone($utcTimezone)
    ->format('Y-m-d H:i:s');

$isArabic = ($lang === 'ar');
$dir = $isArabic ? 'rtl' : 'ltr';

// حماية النصوص
function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| عدد المنتجات النشطة
|--------------------------------------------------------------------------
*/

$totalProducts = (int)$pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE active = 1
")->fetchColumn();

/*
|--------------------------------------------------------------------------
| عدد المتغيرات ذات المخزون المنخفض
|--------------------------------------------------------------------------
*/

$lowStock = (int)$pdo->query("
    SELECT COUNT(*)
    FROM product_variants pv
    INNER JOIN products p ON p.id = pv.product_id
    WHERE pv.active = 1
      AND p.active = 1
      AND pv.quantity <= pv.min_stock
")->fetchColumn();

/*
|--------------------------------------------------------------------------
| حساب صافي المبيعات بعد الإرجاعات
|--------------------------------------------------------------------------
| - المبيعات الملغاة مستثناة.
| - الكميات المرتجعة لا تدخل في المبيعات.
| - البيع المرتجع بالكامل يصبح صافي مبيعاته صفراً.
|--------------------------------------------------------------------------
*/

$salesAmountSql = "
    SELECT COALESCE(
        SUM(
            GREATEST(
                sd.quantity - COALESCE(ret.returned_quantity, 0),
                0
            ) * sd.unit_price
        ),
        0
    )
    FROM sales s

    INNER JOIN sale_details sd
        ON sd.sale_id = s.id

    LEFT JOIN (
        SELECT
            rd.sale_detail_id,
            SUM(rd.quantity) AS returned_quantity
        FROM return_details rd
        GROUP BY rd.sale_detail_id
    ) ret
        ON ret.sale_detail_id = sd.id

    WHERE s.status = 'completed'
";

// إجمالي المبيعات الصافي
$totalSales = (float)$pdo
    ->query($salesAmountSql)
    ->fetchColumn();

// مبيعات اليوم حسب توقيت المغرب
$stmt = $pdo->prepare(
    $salesAmountSql . "
        AND s.created_at >= ?
        AND s.created_at < ?
    "
);

$stmt->execute([
    $todayStartUtc,
    $todayEndUtc
]);

$todaySales = (float)$stmt->fetchColumn();

/*
|--------------------------------------------------------------------------
| حساب الربح الصافي بعد الإرجاعات وخصم Sayyar
|--------------------------------------------------------------------------
|
| الهامش = ثمن البيع - ثمن الشراء
|
| إذا كان الهامش أقل من 0:
| Sayyar = 0
|
| إذا كان الهامش من 0 إلى أقل من 100:
| Sayyar = 10
|
| إذا كان الهامش 100 أو أكثر:
| Sayyar = 20
|
| الربح = (الهامش - Sayyar) × الكمية المتبقية
|
|--------------------------------------------------------------------------
*/

$profitSql = "
    SELECT COALESCE(
        SUM(
            GREATEST(
                sd.quantity - COALESCE(ret.returned_quantity, 0),
                0
            ) * (
                (
                    sd.unit_price - COALESCE(sd.unit_cost, 0)
                )
                -
                CASE
                    WHEN (
                        sd.unit_price - COALESCE(sd.unit_cost, 0)
                    ) < 0
                        THEN 0

                    WHEN (
                        sd.unit_price - COALESCE(sd.unit_cost, 0)
                    ) >= 100
                        THEN 20

                    ELSE 10
                END
            )
        ),
        0
    )
    FROM sales s

    INNER JOIN sale_details sd
        ON sd.sale_id = s.id

    LEFT JOIN (
        SELECT
            rd.sale_detail_id,
            SUM(rd.quantity) AS returned_quantity
        FROM return_details rd
        GROUP BY rd.sale_detail_id
    ) ret
        ON ret.sale_detail_id = sd.id

    WHERE s.status = 'completed'
";

// الربح الصافي الإجمالي
$totalProfit = (float)$pdo
    ->query($profitSql)
    ->fetchColumn();

// ربح اليوم حسب توقيت المغرب
$stmt = $pdo->prepare(
    $profitSql . "
        AND s.created_at >= ?
        AND s.created_at < ?
    "
);

$stmt->execute([
    $todayStartUtc,
    $todayEndUtc
]);

$todayProfit = (float)$stmt->fetchColumn();

/*
|--------------------------------------------------------------------------
| ترتيب البائعين خلال الشهر الحالي
|--------------------------------------------------------------------------
| - المبيعات الملغاة مستثناة.
| - الكميات المرتجعة مستثناة.
| - البيع المرتجع بالكامل لا يدخل في عدد المبيعات.
|--------------------------------------------------------------------------
*/

$rankingSql = "
    SELECT
        u.id,
        u.full_name,

        COALESCE(
            SUM(
                GREATEST(
                    sd.quantity - COALESCE(ret.returned_quantity, 0),
                    0
                ) * sd.unit_price
            ),
            0
        ) AS total_sales,

        COUNT(
            DISTINCT CASE
                WHEN GREATEST(
                    sd.quantity - COALESCE(ret.returned_quantity, 0),
                    0
                ) > 0
                THEN s.id
                ELSE NULL
            END
        ) AS sales_count

    FROM users u

    LEFT JOIN sales s
        ON s.user_id = u.id
        AND s.status = 'completed'
        AND s.created_at >= ?
        AND s.created_at < ?

    LEFT JOIN sale_details sd
        ON sd.sale_id = s.id

    LEFT JOIN (
        SELECT
            rd.sale_detail_id,
            SUM(rd.quantity) AS returned_quantity
        FROM return_details rd
        GROUP BY rd.sale_detail_id
    ) ret
        ON ret.sale_detail_id = sd.id

    WHERE u.active = 1

    GROUP BY
        u.id,
        u.full_name

    ORDER BY
        total_sales DESC,
        sales_count DESC,
        u.full_name ASC
";

$stmt = $pdo->prepare($rankingSql);

$stmt->execute([
    $monthStartUtc,
    $monthEndUtc
]);

$sellerRanking = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>SmartStock | <?= h(t('dashboard')) ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        :root {
            --primary: #6c63ff;
        }

        body {
            background: #f6f7fb;
        }

        .ss-dashboard {
            max-width: 1250px;
            margin: 0 auto;
            padding: 32px 28px;
        }

        .ss-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .ss-user {
            color: #777;
            font-size: 14px;
            margin: 0;
        }

        .ss-notification {
            position: relative;
        }

        .ss-notification-btn {
            border: 0;
            background: #efeeff;
            color: #5148d9;
            border-radius: 11px;
            padding: 10px 15px;
            font-size: 22px;
        }

        .ss-notification-badge {
            position: absolute;
            top: -7px;
            inset-inline-end: -7px;
            background: #dc3545;
            color: #fff;
            border-radius: 50%;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            font-size: 11px;
            display: grid;
            place-items: center;
        }

        .ss-notification-dropdown {
            display: none;
            position: absolute;
            top: 50px;
            inset-inline-end: 0;
            width: 330px;
            max-width: 85vw;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 25px #0002;
            z-index: 1050;
            overflow: hidden;
        }

        .ss-notification-dropdown.show {
            display: block;
        }

        .ss-notification-heading,
        .ss-notification-item {
            padding: 13px;
            border-bottom: 1px solid #eee;
        }

        .ss-notification-item {
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .ss-notification-item.unread {
            background: #f1f0ff;
        }

        .ss-notification-item small {
            display: block;
            color: #888;
            margin-top: 5px;
        }

        .ss-notification-empty {
            text-align: center;
            padding: 20px;
            color: #888;
        }

        .ss-read-all {
            width: 100%;
            border: 0;
            background: #fff;
            color: #5148d9;
            padding: 12px;
            font-weight: 700;
        }

        .ss-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ss-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(205px, 1fr));
            gap: 18px;
        }

        .ss-stat-card {
            display: block;
            background: #fff;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 3px 15px #0000000a;
            text-decoration: none;
            color: inherit;
            transition: .2s;
        }

        .ss-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 22px #00000012;
            color: inherit;
        }

        .ss-stat-card h3 {
            font-size: 14px;
            color: #5148d9;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .ss-stat-number {
            font-size: 27px;
            font-weight: 800;
            color: var(--primary);
            overflow-wrap: anywhere;
        }

        .ss-stat-hint {
            font-size: 12px;
            color: #777;
            margin-top: 10px;
        }

        .ss-low-stock-card h3,
        .ss-low-stock-card .ss-stat-number {
            color: #dc3545;
        }

        .ss-profit-card h3,
        .ss-profit-card .ss-stat-number {
            color: #198754;
        }

        .ss-panel {
            background: #fff;
            padding: 22px;
            border-radius: 15px;
            box-shadow: 0 3px 15px #0000000a;
            margin-top: 26px;
        }

        .ss-panel h3 {
            font-size: 18px;
            font-weight: 750;
            margin-bottom: 8px;
        }

        .ss-scan-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--primary);
            color: #fff;
            border: 0;
            border-radius: 11px;
            padding: 12px 18px;
            font-weight: 700;
        }

        .ss-seller-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 14px 8px;
            border-bottom: 1px solid #eee;
            flex-wrap: wrap;
        }

        .ss-seller-row:last-child {
            border: 0;
        }

        .ss-seller-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ss-rank {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #efeeff;
            color: #5148d9;
            display: grid;
            place-items: center;
            font-weight: 800;
        }

        .ss-seller-name {
            color: #5148d9;
            text-decoration: none;
            font-weight: 700;
        }

        .ss-seller-count {
            font-size: 12px;
            color: #888;
            margin-top: 3px;
        }

        .ss-seller-total {
            font-weight: 800;
            color: #198754;
        }

        .ss-export-filters {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: end;
            margin: 15px 0;
        }

        .ss-export-filters label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .ss-export-filters input {
            padding: 9px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .ss-export-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ss-export-buttons a {
            padding: 10px 15px;
            border-radius: 9px;
            color: white;
            text-decoration: none;
            font-weight: 600;
        }

        .ss-danger summary {
            cursor: pointer;
            color: #777;
            font-weight: 700;
            padding: 15px;
        }

        .ss-danger-content {
            padding: 20px;
        }

        .ss-danger-content input[type=password],
        .ss-danger-content input[type=text] {
            width: 100%;
            max-width: 450px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .ss-danger-content .delete-btn {
            background: #dc3545;
            color: white;
            border: 0;
            border-radius: 8px;
            padding: 11px 16px;
            font-weight: 700;
        }

        .ss-alert {
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 15px;
        }

        .ss-alert.success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .ss-alert.error {
            background: #f8d7da;
            color: #842029;
        }

        .ss-empty {
            text-align: center;
            color: #777;
            padding: 22px;
        }

        @media(max-width:900px) {
            .ss-dashboard {
                padding: 72px 14px 22px;
            }
        }

        @media(max-width:600px) {
            .ss-export-filters,
            .ss-export-filters>div,
            .ss-export-filters input {
                width: 100%;
            }

            .ss-export-buttons a {
                width: 100%;
                text-align: center;
            }

            .ss-seller-total {
                width: 100%;
                padding-inline-start: 46px;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../includes/sidebar.php'; ?>

<main class="ss-dashboard ss-with-sidebar">

    <?php if (isset($_GET['delete_success'])): ?>
        <div class="ss-alert success">
            <?= h($_GET['delete_success']) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['delete_error'])): ?>
        <div class="ss-alert error">
            <?= h($_GET['delete_error']) ?>
        </div>
    <?php endif; ?>

    <header class="ss-topbar">

        <div>
            <h1 class="mb-1">SmartStock</h1>

            <p class="ss-user">
                <?= $isArabic ? 'متصل(ة) باسم:' : 'Connecté(e) en tant que :' ?>
                <strong><?= h($currentUser['full_name'] ?? '') ?></strong>
            </p>
        </div>

        <div class="ss-header-actions">

            <div class="ss-notification">

                <button
                    type="button"
                    class="ss-notification-btn"
                    id="notificationButton"
                    aria-label="Notifications"
                    aria-expanded="false"
                >
                    🔔

                    <?php if ($unreadNotifications > 0): ?>
                        <span class="ss-notification-badge" id="notificationBadge">
                            <?= (int)$unreadNotifications ?>
                        </span>
                    <?php endif; ?>

                </button>

                <div class="ss-notification-dropdown" id="notificationDropdown">

                    <div class="ss-notification-heading fw-bold">
                        <?= $isArabic ? 'الإشعارات' : 'Notifications' ?>
                    </div>

                    <div id="notificationList">

                        <?php if (empty($notifications)): ?>

                            <div class="ss-notification-empty">
                                <?= $isArabic ? 'لا توجد إشعارات.' : 'Aucune notification.' ?>
                            </div>

                        <?php else: ?>

                            <?php foreach ($notifications as $notification): ?>

                                <div class="ss-notification-item <?= empty($notification['is_read']) ? 'unread' : '' ?>">

                                    <strong><?= h($notification['title']) ?></strong>

                                    <div><?= h($notification['message']) ?></div>

                                    <small><?= h($notification['created_at'] ?? '') ?></small>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <?php if ($unreadNotifications > 0): ?>

                        <button
                            type="button"
                            class="ss-read-all"
                            id="markNotificationsRead"
                        >
                            <?= $isArabic ? 'تحديد الكل كمقروء' : 'Tout marquer comme lu' ?>
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </header>

    <h2 class="mb-2"><?= h(t('dashboard')) ?></h2>

    <p class="text-muted mb-4">
        <?= $isArabic
            ? 'مرحباً بك في لوحة تحكم SmartStock.'
            : 'Bienvenue dans votre espace de gestion SmartStock.'
        ?>
    </p>

    <!-- Scanner -->

    <section class="ss-panel mt-0 mb-4">

        <h3><?= $isArabic ? 'مسح الباركود' : 'Scanner un produit' ?></h3>

        <p class="text-muted small mb-3">
            <?= $isArabic
                ? 'امسح باركود المنتج للانتقال إلى صفحة البيع.'
                : 'Scannez le code-barres pour accéder à la page de vente.'
            ?>
        </p>

        <button
            type="button"
            id="dashboardScanButton"
            class="ss-scan-btn"
        >
            <span>📷</span>
            <?= $isArabic ? 'افتح الكاميرا' : 'Ouvrir la caméra' ?>
        </button>

        <div id="dashboardScannerMessage" class="small text-muted mt-2"></div>

    </section>

    <!-- Statistics -->

    <section class="ss-card-grid">

        <a href="../products/index.php" class="ss-stat-card">

            <h3><?= h(t('available_products')) ?></h3>

            <div class="ss-stat-number">
                <?= $totalProducts ?>
            </div>

            <div class="ss-stat-hint">
                <?= $isArabic ? 'عرض المنتجات' : 'Voir les produits' ?> ←
            </div>

        </a>

        <a href="sales.php" class="ss-stat-card">

            <h3><?= h(t('total_sales')) ?></h3>

            <div class="ss-stat-number">
                <?= number_format($totalSales, 2, ',', ' ') ?> DH
            </div>

            <div class="ss-stat-hint">
                <?= $isArabic ? 'صافي المبيعات بعد الإرجاعات' : 'Ventes nettes après retours' ?> ←
            </div>

        </a>

        <a href="sales.php" class="ss-stat-card ss-profit-card">

            <h3>
                <?= $isArabic ? 'الربح الصافي الإجمالي' : 'Bénéfice net total' ?>
            </h3>

            <div class="ss-stat-number">
                <?= number_format($totalProfit, 2, ',', ' ') ?> DH
            </div>

            <div class="ss-stat-hint">
                <?= $isArabic
                    ? 'بعد خصم Sayyar والمرتجعات'
                    : 'Après Sayyar et retours'
                ?> ←
            </div>

        </a>

        <a href="low_stock.php" class="ss-stat-card ss-low-stock-card">

            <h3><?= h(t('low_stock')) ?></h3>

            <div class="ss-stat-number">
                <?= $lowStock ?>
            </div>

            <div class="ss-stat-hint">
                <?= $isArabic
                    ? 'عرض المنتجات ذات المخزون المنخفض'
                    : 'Voir le stock faible'
                ?> ←
            </div>

        </a>

        <a
            href="sales.php?mode=daily&amp;date=<?= h($nowLocal->format('Y-m-d')) ?>"
            class="ss-stat-card"
        >

            <h3>
                <?= $isArabic ? 'مبيعات اليوم' : 'Ventes du jour' ?>
            </h3>

            <div class="ss-stat-number">
                <?= number_format($todaySales, 2, ',', ' ') ?> DH
            </div>

            <div class="ss-stat-hint">
                <?= $isArabic ? 'تفاصيل مبيعات اليوم' : 'Détails des ventes du jour' ?> ←
            </div>

        </a>

        <a
            href="sales.php?mode=daily&amp;date=<?= h($nowLocal->format('Y-m-d')) ?>"
            class="ss-stat-card ss-profit-card"
        >

            <h3>
                <?= $isArabic ? 'ربح اليوم' : 'Bénéfice du jour' ?>
            </h3>

            <div class="ss-stat-number">
                <?= number_format($todayProfit, 2, ',', ' ') ?> DH
            </div>

            <div class="ss-stat-hint">
                <?= $isArabic
                    ? 'الربح بعد Sayyar والمرتجعات'
                    : 'Bénéfice après Sayyar et retours'
                ?> ←
            </div>

        </a>

    </section>

    <!-- Seller ranking -->

    <section class="ss-panel">

        <h3>
            <?= $isArabic ? 'ترتيب البائعين' : 'Classement des vendeurs' ?>
        </h3>

        <p class="text-muted small">
            <?= $isArabic
                ? 'الترتيب حسب مجموع المبيعات خلال الشهر الحالي.'
                : 'Classement selon le total des ventes du mois en cours.'
            ?>
        </p>

        <?php if (empty($sellerRanking)): ?>

            <div class="ss-empty">
                <?= $isArabic ? 'لا يوجد مستخدمون نشطون.' : 'Aucun utilisateur actif.' ?>
            </div>

        <?php else: ?>

            <?php foreach ($sellerRanking as $index => $seller): ?>

                <div class="ss-seller-row">

                    <div class="ss-seller-left">

                        <span class="ss-rank">
                            <?= $index + 1 ?>
                        </span>

                        <div>

                            <a
                                class="ss-seller-name"
                                href="seller_details.php?user_id=<?= (int)$seller['id'] ?>&amp;month=<?= urlencode($nowLocal->format('Y-m')) ?>"
                            >
                                <?= h($seller['full_name']) ?>
                            </a>

                            <div class="ss-seller-count">
                                <?= $isArabic ? 'عدد المبيعات:' : 'Nombre de ventes :' ?>
                                <?= (int)$seller['sales_count'] ?>
                            </div>

                        </div>

                    </div>

                    <div class="ss-seller-total">
                        <?= number_format((float)$seller['total_sales'], 2, ',', ' ') ?> DH
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- Export reports -->

    <section class="ss-panel">

        <h3>
            <?= $isArabic ? 'تصدير التقارير' : 'Exporter les rapports' ?>
        </h3>

        <p class="text-muted small">
            <?= $isArabic
                ? 'حمّل تقارير المخزون والمبيعات والأرباح بصيغة Excel أو PDF.'
                : 'Téléchargez les rapports du stock, des ventes et des bénéfices en Excel ou PDF.'
            ?>
        </p>

        <div class="ss-export-filters">

            <div>
                <label for="exportFrom">
                    <?= $isArabic ? 'من تاريخ' : 'Date début' ?>
                </label>

                <input type="date" id="exportFrom">
            </div>

            <div>
                <label for="exportTo">
                    <?= $isArabic ? 'إلى تاريخ' : 'Date fin' ?>
                </label>

                <input type="date" id="exportTo">
            </div>

        </div>

        <div class="ss-export-buttons">

            <a id="exportExcel" href="export_excel.php" style="background:#198754">
                📊 Excel
            </a>

            <a
                class="export-link"
                href="export_pdf.php?type=stock"
                style="background:#dc3545"
            >
                📦 <?= $isArabic ? 'المخزون PDF' : 'Stock PDF' ?>
            </a>

            <a
                class="export-link"
                href="export_pdf.php?type=sales"
                style="background:#dc3545"
            >
                🧾 <?= $isArabic ? 'المبيعات PDF' : 'Ventes PDF' ?>
            </a>

            <a
                class="export-link"
                href="export_pdf.php?type=profit"
                style="background:#dc3545"
            >
                💰 <?= $isArabic ? 'الأرباح PDF' : 'Bénéfices PDF' ?>
            </a>

        </div>

        <p class="text-muted small mt-3 mb-0">
            <?= $isArabic
                ? 'الفترة المختارة تطبق على تقارير المبيعات والأرباح. تقرير المخزون يعرض الحالة الحالية.'
                : 'La période filtre les ventes et les bénéfices. Le rapport du stock affiche l’état actuel.'
            ?>
        </p>

    </section>

    <!-- Advanced settings -->

    <details class="ss-panel ss-danger">

        <summary>
            ⚙️ <?= $isArabic ? 'الإعدادات المتقدمة' : 'Paramètres avancés' ?>
        </summary>

        <div class="ss-danger-content">

            <h4 class="text-danger fs-6 fw-bold">
                🗑️ <?= $isArabic ? 'حذف جميع بيانات التطبيق' : 'Supprimer toutes les données' ?>
            </h4>

            <p class="text-muted small">
                <?= $isArabic
                    ? 'سيتم حذف المنتجات والفئات والمخزون والمبيعات والسجلات والإشعارات. ستبقى حسابات المستخدمين وكلمات مرورهم محفوظة.'
                    : 'Les produits, catégories, stocks, ventes, historiques et notifications seront supprimés. Les comptes utilisateurs et leurs mots de passe seront conservés.'
                ?>
            </p>

            <div class="alert alert-warning small">
                <?= $isArabic
                    ? 'الحذف نهائي. ننصح بإنشاء نسخة احتياطية قبل المتابعة.'
                    : 'Cette suppression est définitive. Créez une sauvegarde avant de continuer.'
                ?>
            </div>

            <form method="POST" action="delete_all_data.php" id="deleteAllDataForm">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($csrfToken) ?>"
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
                        <?= $isArabic
                            ? 'إنشاء نسخة احتياطية SQL قبل الحذف'
                            : 'Créer une sauvegarde SQL avant la suppression'
                        ?>
                    </label>

                </div>

                <div class="mb-3">

                    <label class="form-label fw-bold">
                        <?= $isArabic ? 'كلمة المرور الحالية' : 'Mot de passe actuel' ?>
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
                        <?= $isArabic
                            ? 'اكتبي عبارة التأكيد: SUPPRIMER TOUT'
                            : 'Tapez la confirmation : SUPPRIMER TOUT'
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

                <button type="submit" class="delete-btn">
                    🗑️ <?= $isArabic
                        ? 'حذف جميع البيانات نهائياً'
                        : 'Supprimer définitivement les données'
                    ?>
                </button>

            </form>

        </div>

    </details>

</main>

<!-- Scanner modal -->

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
                    <?= $isArabic ? 'مسح الباركود' : 'Scanner un code-barres' ?>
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
                    <?= $isArabic
                        ? 'وجهي الباركود نحو الكاميرا.'
                        : 'Placez le code-barres devant la caméra.'
                    ?>
                </p>

                <div
                    id="dashboardBarcodeReader"
                    style="width:100%;overflow:hidden;border-radius:12px"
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
const arMode = <?= json_encode($isArabic) ?>;

// Notifications
const notifyBtn = document.getElementById('notificationButton');
const notifyDrop = document.getElementById('notificationDropdown');

notifyBtn?.addEventListener('click', e => {
    e.stopPropagation();

    const open = notifyDrop.classList.toggle('show');

    notifyBtn.setAttribute('aria-expanded', String(open));
});

document.addEventListener('click', e => {
    if (!e.target.closest('.ss-notification')) {
        notifyDrop?.classList.remove('show');
        notifyBtn?.setAttribute('aria-expanded', 'false');
    }
});

// Mark notifications as read
const markRead = document.getElementById('markNotificationsRead');

markRead?.addEventListener('click', async () => {
    markRead.disabled = true;

    try {
        const response = await fetch('../api/mark_notifications_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                csrf_token: <?= json_encode($csrfToken) ?>
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Request failed');
        }

        document.querySelectorAll('.ss-notification-item.unread')
            .forEach(x => x.classList.remove('unread'));

        document.getElementById('notificationBadge')?.remove();
        markRead.remove();

    } catch (error) {
        alert(
            arMode
                ? 'تعذر تحديث الإشعارات.'
                : 'Impossible de mettre à jour les notifications.'
        );

        markRead.disabled = false;
        console.error(error);
    }
});

// Export filters
const fromInput = document.getElementById('exportFrom');
const toInput = document.getElementById('exportTo');
const excelLink = document.getElementById('exportExcel');
const pdfLinks = document.querySelectorAll('.export-link');

function updateExports() {
    const from = fromInput.value;
    const to = toInput.value;

    if (from && to && from > to) {
        toInput.setCustomValidity(
            arMode
                ? 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية.'
                : 'La date de fin doit être supérieure à la date de début.'
        );

        toInput.reportValidity();
        return;
    }

    toInput.setCustomValidity('');

    const params = new URLSearchParams();

    if (from) params.set('from', from);
    if (to) params.set('to', to);

    const query = params.toString();

    excelLink.href = 'export_excel.php' + (query ? '?' + query : '');

    pdfLinks.forEach(link => {
        const url = new URL(link.href, window.location.href);

        url.searchParams.delete('from');
        url.searchParams.delete('to');

        if (from) url.searchParams.set('from', from);
        if (to) url.searchParams.set('to', to);

        link.href = url.pathname + url.search;
    });
}

fromInput.addEventListener('change', updateExports);
toInput.addEventListener('change', updateExports);

// Barcode scanner
const scanButton = document.getElementById('dashboardScanButton');
const modalEl = document.getElementById('dashboardScannerModal');
const scanStatus = document.getElementById('dashboardScannerStatus');
const scanMessage = document.getElementById('dashboardScannerMessage');

const scanModal = new bootstrap.Modal(modalEl);

let scanner = null;
let scannerRunning = false;
let scannerStarting = false;
let barcodeFound = false;

async function stopScanner() {
    if (scanner) {
        try {
            if (scannerRunning) {
                await scanner.stop();
            }
        } catch (e) {
            console.warn(e);
        }

        try {
            await scanner.clear();
        } catch (e) {
            console.warn(e);
        }
    }

    scanner = null;
    scannerRunning = false;
    scannerStarting = false;
}

scanButton.addEventListener('click', async () => {
    if (scannerRunning || scannerStarting) return;

    scannerStarting = true;
    barcodeFound = false;

    scanModal.show();

    scanStatus.textContent = arMode
        ? 'جارٍ تجهيز الكاميرا...'
        : 'Préparation de la caméra...';

    scanMessage.textContent = '';

    if (typeof Html5Qrcode === 'undefined') {
        scanStatus.textContent = arMode
            ? 'تعذر تحميل الماسح. تحقق من الإنترنت.'
            : 'Impossible de charger le scanner. Vérifiez votre connexion.';

        scannerStarting = false;
        return;
    }

    try {
        scanner = new Html5Qrcode('dashboardBarcodeReader', {
            verbose: false
        });

        const cameras = await Html5Qrcode.getCameras();

        if (!cameras.length) {
            throw new Error('Aucune caméra détectée');
        }

        const camera = cameras.find(c =>
            /back|rear|environment|arrière|dos/i.test(c.label)
        ) || cameras[cameras.length - 1];

        scanStatus.textContent = arMode
            ? 'الكاميرا جاهزة، وجّه الباركود نحوها.'
            : 'Caméra activée. Placez le code-barres devant.';

        await scanner.start(
            camera.id,
            {
                fps: 15,
                disableFlip: false
            },
            async code => {
                if (barcodeFound) return;

                barcodeFound = true;

                scanStatus.textContent =
                    (arMode ? 'تم العثور على الرمز: ' : 'Code détecté : ') + code;

                await stopScanner();

                scanModal.hide();

                window.location.href =
                    '../vendeur/index.php?barcode=' + encodeURIComponent(code);
            },
            () => {}
        );

        scannerRunning = true;

    } catch (error) {
        console.error(error);

        scanStatus.textContent =
            (arMode ? 'خطأ في الكاميرا: ' : 'Erreur caméra : ') +
            (error.message || error);

        await stopScanner();

    } finally {
        scannerStarting = false;
    }
});

modalEl.addEventListener('hidden.bs.modal', stopScanner);

// Confirm delete all data
document.getElementById('deleteAllDataForm')?.addEventListener('submit', event => {
    const confirmed = confirm(
        arMode
            ? 'تحذير! سيتم حذف جميع بيانات التطبيق نهائياً، مع الاحتفاظ بحسابات المستخدمين. هل تريد المتابعة؟'
            : 'ATTENTION ! Toutes les données seront supprimées définitivement, sauf les comptes utilisateurs. Voulez-vous continuer ?'
    );

    if (!confirmed) {
        event.preventDefault();
    }
});
</script>

</body>
</html>
