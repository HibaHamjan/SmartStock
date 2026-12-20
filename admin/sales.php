<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

date_default_timezone_set("UTC");

$moroccoTimezone = new DateTimeZone("Africa/Casablanca");
$utcTimezone = new DateTimeZone("UTC");

$nowMorocco = new DateTimeImmutable("now", $moroccoTimezone);
$currentYear = (int) $nowMorocco->format("Y");

function e($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function localDateToUtc(DateTimeImmutable $date): string
{
    return $date->setTimezone(new DateTimeZone("UTC"))->format("Y-m-d H:i:s");
}

function utcToMorocco($date): string
{
    if (!$date) {
        return "-";
    }

    try {
        return (new DateTimeImmutable($date, new DateTimeZone("UTC")))
            ->setTimezone(new DateTimeZone("Africa/Casablanca"))
            ->format("d/m/Y H:i");
    } catch (Throwable $e) {
        return "-";
    }
}

function getReturnedQuantitySql(): string
{
    return "
        SELECT sale_detail_id, SUM(quantity) AS returned_quantity
        FROM return_details
        GROUP BY sale_detail_id
    ";
}

/* =========================================================
   1. FILTRES ET DATES - HEURE DU MAROC
========================================================= */

$mode = $_GET["mode"] ?? "yearly";

if (!in_array($mode, ["daily", "weekly", "yearly"], true)) {
    $mode = "yearly";
}

$year = isset($_GET["year"]) ? (int)$_GET["year"] : $currentYear;

if ($year < 2000 || $year > 2100) {
    $year = $currentYear;
}

$selectedDate = $_GET["date"] ?? $nowMorocco->format("Y-m-d");

$dateObject = DateTimeImmutable::createFromFormat(
    "!Y-m-d",
    $selectedDate,
    $moroccoTimezone
);

if (!$dateObject || $dateObject->format("Y-m-d") !== $selectedDate) {
    $selectedDate = $nowMorocco->format("Y-m-d");
    $dateObject = new DateTimeImmutable($selectedDate, $moroccoTimezone);
}

$weekDate = $_GET["week_start"] ?? $selectedDate;

$weekObject = DateTimeImmutable::createFromFormat(
    "!Y-m-d",
    $weekDate,
    $moroccoTimezone
);

if (!$weekObject || $weekObject->format("Y-m-d") !== $weekDate) {
    $weekObject = $dateObject;
}

// Semaine du samedi au jeudi.
$daysFromSaturday = ((int)$weekObject->format("N") + 1) % 7;
$weekObject = $weekObject->modify("-" . $daysFromSaturday . " days");

$weekStart = $weekObject->format("Y-m-d");

if ($mode === "daily") {
    $localStart = $dateObject->setTime(0, 0);
    $localEnd = $localStart->modify("+1 day");
} elseif ($mode === "weekly") {
    $localStart = $weekObject->setTime(0, 0);
    $localEnd = $localStart->modify("+6 days");
} else {
    $localStart = new DateTimeImmutable(
        sprintf("%04d-01-01 00:00:00", $year),
        $moroccoTimezone
    );

    $localEnd = new DateTimeImmutable(
        sprintf("%04d-01-01 00:00:00", $year + 1),
        $moroccoTimezone
    );
}

// Les dates sont converties en UTC pour les requêtes SQL.
$startDate = localDateToUtc($localStart);
$endDate = localDateToUtc($localEnd);

$page = max(1, (int)($_GET["page"] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

/* =========================================================
   2. STATISTIQUES DES VENTES
   Les ventes annulées et totalement retournées sont exclues.
========================================================= */

$returnedSql = getReturnedQuantitySql();

$statsQuery = $pdo->prepare("
    SELECT
        COUNT(*) AS total_count,
        COALESCE(SUM(net_amount), 0) AS total_amount,
        COALESCE(AVG(net_amount), 0) AS average_sale
    FROM (
        SELECT
            s.id,
            SUM(
                GREATEST(
                    sd.quantity - COALESCE(rd.returned_quantity, 0),
                    0
                ) * sd.unit_price
            ) AS net_amount

        FROM sales s
        INNER JOIN sale_details sd ON sd.sale_id = s.id

        LEFT JOIN ($returnedSql) rd
            ON rd.sale_detail_id = sd.id

        WHERE s.status = 'completed'
          AND s.created_at >= ?
          AND s.created_at < ?

        GROUP BY s.id
        HAVING net_amount > 0
    ) AS net_sales
");

$statsQuery->execute([$startDate, $endDate]);

$stats = $statsQuery->fetch(PDO::FETCH_ASSOC);

$totalSalesCount = (int)($stats["total_count"] ?? 0);
$totalSalesAmount = (float)($stats["total_amount"] ?? 0);
$averageSale = (float)($stats["average_sale"] ?? 0);

/* =========================================================
   3. BÉNÉFICE NET ET SAYYAR
   Sayyar calculé par unité, comme dans api/sales.php.
========================================================= */

$profitQuery = $pdo->prepare("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN sd.unit_cost IS NOT NULL
                THEN
                    (sd.unit_price - sd.unit_cost)
                    * GREATEST(
                        sd.quantity - COALESCE(rd.returned_quantity, 0),
                        0
                    )
                ELSE 0
            END
        ), 0) AS gross_profit,

        COALESCE(SUM(
            CASE
                WHEN sd.unit_cost IS NOT NULL
                THEN
                    CASE
                        WHEN sd.unit_price - sd.unit_cost < 0 THEN 0
                        WHEN sd.unit_price - sd.unit_cost < 100 THEN 10
                        ELSE 20
                    END
                    * GREATEST(
                        sd.quantity - COALESCE(rd.returned_quantity, 0),
                        0
                    )
                ELSE 0
            END
        ), 0) AS sayyar_total,

        COALESCE(SUM(
            CASE
                WHEN sd.unit_cost IS NULL
                     AND sd.quantity > COALESCE(rd.returned_quantity, 0)
                THEN 1
                ELSE 0
            END
        ), 0) AS missing_cost_lines

    FROM sales s

    INNER JOIN sale_details sd ON sd.sale_id = s.id

    LEFT JOIN ($returnedSql) rd
        ON rd.sale_detail_id = sd.id

    WHERE s.status = 'completed'
      AND s.created_at >= ?
      AND s.created_at < ?
");

$profitQuery->execute([$startDate, $endDate]);

$profitData = $profitQuery->fetch(PDO::FETCH_ASSOC);

$grossProfit = (float)$profitData["gross_profit"];
$sayyarTotal = (float)$profitData["sayyar_total"];
$totalProfit = $grossProfit - $sayyarTotal;
$missingCostLines = (int)$profitData["missing_cost_lines"];

/* =========================================================
   4. PAGINATION
   L'historique garde aussi les ventes annulées et retournées.
========================================================= */

$countQuery = $pdo->prepare("
    SELECT COUNT(*)
    FROM sales
    WHERE created_at >= ?
      AND created_at < ?
");

$countQuery->execute([$startDate, $endDate]);

$totalRows = (int)$countQuery->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

/* =========================================================
   5. LISTE DES VENTES
========================================================= */

$salesQuery = $pdo->prepare("
    SELECT
        s.id,
        s.user_id,
        s.total,
        s.status,
        s.cancellation_reason,
        s.cancelled_at,
        s.created_at,
        u.full_name,

        CASE
            WHEN s.status = 'completed'
            THEN COALESCE(retained.retained_amount, 0)
            ELSE 0
        END AS retained_amount,

        COALESCE(retained.returned_amount, 0) AS returned_amount

    FROM sales s

    LEFT JOIN users u ON u.id = s.user_id

    LEFT JOIN (
        SELECT
            sd.sale_id,

            SUM(
                GREATEST(
                    sd.quantity - COALESCE(rd.returned_quantity, 0),
                    0
                ) * sd.unit_price
            ) AS retained_amount,

            SUM(
                COALESCE(rd.returned_subtotal, 0)
            ) AS returned_amount

        FROM sale_details sd

        LEFT JOIN (
            SELECT
                sale_detail_id,
                SUM(quantity) AS returned_quantity,
                SUM(subtotal) AS returned_subtotal
            FROM return_details
            GROUP BY sale_detail_id
        ) rd ON rd.sale_detail_id = sd.id

        GROUP BY sd.sale_id
    ) retained ON retained.sale_id = s.id

    WHERE s.created_at >= :start_date
      AND s.created_at < :end_date

    ORDER BY s.created_at DESC, s.id DESC

    LIMIT :limit OFFSET :offset
");

$salesQuery->bindValue(":start_date", $startDate);
$salesQuery->bindValue(":end_date", $endDate);
$salesQuery->bindValue(":limit", $perPage, PDO::PARAM_INT);
$salesQuery->bindValue(":offset", $offset, PDO::PARAM_INT);
$salesQuery->execute();

$sales = $salesQuery->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   6. DÉTAILS DES VENTES
========================================================= */

$saleDetails = [];

if (!empty($sales)) {

    $saleIds = array_column($sales, "id");
    $placeholders = implode(",", array_fill(0, count($saleIds), "?"));

    $productColumns = $pdo->query("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'products'
    ")->fetchAll(PDO::FETCH_COLUMN);

    $productImageColumn = null;

    foreach (["image", "image_path", "image_url", "photo", "picture"] as $candidate) {
        if (in_array($candidate, $productColumns, true)) {
            $productImageColumn = $candidate;
            break;
        }
    }

    $productBrandColumn = null;

    foreach (["brand", "marque"] as $candidate) {
        if (in_array($candidate, $productColumns, true)) {
            $productBrandColumn = $candidate;
            break;
        }
    }

    $imageSelect = $productImageColumn
        ? "p.`" . $productImageColumn . "` AS product_image,"
        : "NULL AS product_image,";

    $brandSelect = $productBrandColumn
        ? "p.`" . $productBrandColumn . "` AS product_brand,"
        : "NULL AS product_brand,";

    $detailsQuery = $pdo->prepare("
        SELECT
            sd.id AS sale_detail_id,
            sd.sale_id,
            sd.quantity,
            sd.unit_price,
            sd.unit_cost,
            sd.subtotal,

            p.name AS product_name,
            $imageSelect
            $brandSelect

            pv.color,
            pv.size,
            pv.barcode,

            COALESCE(rd.returned_quantity, 0) AS returned_quantity,
            COALESCE(rd.returned_subtotal, 0) AS returned_subtotal,

            GREATEST(
                sd.quantity - COALESCE(rd.returned_quantity, 0),
                0
            ) AS net_quantity,

            GREATEST(
                sd.quantity - COALESCE(rd.returned_quantity, 0),
                0
            ) * sd.unit_price AS retained_subtotal

        FROM sale_details sd

        LEFT JOIN product_variants pv ON pv.id = sd.variant_id
        LEFT JOIN products p ON p.id = pv.product_id

        LEFT JOIN (
            SELECT
                sale_detail_id,
                SUM(quantity) AS returned_quantity,
                SUM(subtotal) AS returned_subtotal
            FROM return_details
            GROUP BY sale_detail_id
        ) rd ON rd.sale_detail_id = sd.id

        WHERE sd.sale_id IN ($placeholders)

        ORDER BY sd.sale_id DESC, sd.id ASC
    ");

    $detailsQuery->execute($saleIds);

    foreach ($detailsQuery->fetchAll(PDO::FETCH_ASSOC) as $detail) {
        $saleDetails[$detail["sale_id"]][] = $detail;
    }
}

/* =========================================================
   7. DONNÉES DU GRAPHIQUE
   Chaque période est calculée avec ses vraies limites locales.
   Cela évite les erreurs de changement d'heure au Maroc.
========================================================= */

$chartLabels = [];
$chartSales = [];
$chartProfits = [];

$chartPeriods = [];

if ($mode === "daily") {

    for ($hour = 0; $hour < 24; $hour++) {
        $bucketStart = $localStart->modify("+{$hour} hours");
        $bucketEnd = $bucketStart->modify("+1 hour");

        $chartPeriods[] = [
            "start" => $bucketStart,
            "end" => $bucketEnd,
            "label" => sprintf("%02d:00", $hour)
        ];
    }

} elseif ($mode === "weekly") {

    $weekNames = $isArabic
        ? ["السبت", "الأحد", "الاثنين", "الثلاثاء", "الأربعاء", "الخميس"]
        : ["Samedi", "Dimanche", "Lundi", "Mardi", "Mercredi", "Jeudi"];

    for ($day = 0; $day < 6; $day++) {
        $bucketStart = $localStart->modify("+{$day} days");
        $bucketEnd = $bucketStart->modify("+1 day");

        $chartPeriods[] = [
            "start" => $bucketStart,
            "end" => $bucketEnd,
            "label" => $weekNames[$day]
        ];
    }

} else {

    $monthNames = $isArabic
        ? ["يناير", "فبراير", "مارس", "أبريل", "ماي", "يونيو", "يوليوز", "غشت", "شتنبر", "أكتوبر", "نونبر", "دجنبر"]
        : ["Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"];

    for ($month = 1; $month <= 12; $month++) {

        $bucketStart = new DateTimeImmutable(
            sprintf("%04d-%02d-01 00:00:00", $year, $month),
            $moroccoTimezone
        );

        $bucketEnd = $bucketStart->modify("+1 month");

        $chartPeriods[] = [
            "start" => $bucketStart,
            "end" => $bucketEnd,
            "label" => $monthNames[$month - 1]
        ];
    }
}

$chartQuery = $pdo->prepare("
    SELECT
        COALESCE(SUM(
            GREATEST(
                sd.quantity - COALESCE(rd.returned_quantity, 0),
                0
            ) * sd.unit_price
        ), 0) AS sales_amount,

        COALESCE(SUM(
            CASE
                WHEN sd.unit_cost IS NOT NULL
                THEN
                    (sd.unit_price - sd.unit_cost)
                    * GREATEST(
                        sd.quantity - COALESCE(rd.returned_quantity, 0),
                        0
                    )
                ELSE 0
            END
        ), 0) AS gross_profit,

        COALESCE(SUM(
            CASE
                WHEN sd.unit_cost IS NOT NULL
                THEN
                    CASE
                        WHEN sd.unit_price - sd.unit_cost < 0 THEN 0
                        WHEN sd.unit_price - sd.unit_cost < 100 THEN 10
                        ELSE 20
                    END
                    * GREATEST(
                        sd.quantity - COALESCE(rd.returned_quantity, 0),
                        0
                    )
                ELSE 0
            END
        ), 0) AS sayyar_total

    FROM sales s

    INNER JOIN sale_details sd ON sd.sale_id = s.id

    LEFT JOIN (
        SELECT sale_detail_id, SUM(quantity) AS returned_quantity
        FROM return_details
        GROUP BY sale_detail_id
    ) rd ON rd.sale_detail_id = sd.id

    WHERE s.status = 'completed'
      AND s.created_at >= ?
      AND s.created_at < ?
");

foreach ($chartPeriods as $period) {

    $bucketStartUtc = localDateToUtc($period["start"]);
    $bucketEndUtc = localDateToUtc($period["end"]);

    $chartQuery->execute([$bucketStartUtc, $bucketEndUtc]);

    $chartRow = $chartQuery->fetch(PDO::FETCH_ASSOC);

    $chartLabels[] = $period["label"];
    $chartSales[] = (float)$chartRow["sales_amount"];

    $chartProfits[] =
        (float)$chartRow["gross_profit"]
        - (float)$chartRow["sayyar_total"];
}

/* =========================================================
   8. TRADUCTIONS
========================================================= */

$text = [

    "fr" => [
        "title" => "Détails des ventes",
        "back" => "Retour au tableau de bord",
        "menu" => "Menu principal",
        "dashboard" => "Tableau de bord",
        "products" => "Produits",
        "categories" => "Catégories",
        "add_product" => "Ajouter un produit",
        "new_sale" => "Nouvelle vente",
        "sales_history" => "Historique des ventes",
        "stock_history" => "Historique du stock",
        "users" => "Utilisateurs",
        "logout" => "Déconnexion",
        "year" => "Année",
        "period_type" => "Période",
        "daily" => "Quotidien",
        "weekly" => "Hebdomadaire",
        "yearly" => "Annuel",
        "choose_date" => "Choisir une date",
        "choose_week" => "Choisir une semaine (samedi à jeudi)",
        "selected_period" => "Période sélectionnée",
        "total_sales" => "Total des ventes conservées",
        "sales_count" => "Nombre de ventes",
        "profit" => "Bénéfice net après Sayyar",
        "average" => "Vente moyenne",
        "purchase_price" => "Prix d'achat",
        "brand" => "Marque",
        "product_image" => "Image",
        "chart_title" => "Évolution de la période",
        "sales_chart" => "Ventes conservées",
        "profit_chart" => "Bénéfices nets",
        "history" => "Historique des ventes",
        "sale_id" => "N° vente",
        "seller" => "Vendeur",
        "date" => "Date",
        "amount" => "Montant net",
        "details" => "Détails",
        "product" => "Produit",
        "variant" => "Variante",
        "quantity" => "Quantité vendue",
        "returned_quantity" => "Quantité retournée",
        "net_quantity" => "Quantité restante",
        "unit_price" => "Prix unitaire",
        "subtotal" => "Sous-total net",
        "refund" => "Montant remboursé",
        "status" => "Statut",
        "completed" => "Terminée",
        "cancelled" => "Annulée",
        "cancellation_reason" => "Motif d'annulation",
        "no_sales" => "Aucune vente pour cette période.",
        "no_details" => "Aucun détail disponible.",
        "unknown_seller" => "Utilisateur inconnu",
        "unknown_product" => "Produit supprimé ou inconnu",
        "previous" => "Précédent",
        "next" => "Suivant",
        "page" => "Page",
        "of" => "sur",
        "cost_warning" => "Attention : certaines lignes n'ont pas de coût d'achat enregistré. Le bénéfice affiché est partiel.",
        "no_cost_warning" => "Les bénéfices sont calculés après déduction de Sayyar et des quantités retournées.",
        "barcode" => "Code-barres",
        "color" => "Couleur",
        "size" => "Taille",
        "dh" => "DH",
        "cancelled_notice" => "Cette vente a été annulée.",
        "original_amount" => "Montant original"
    ],

    "ar" => [
        "title" => "تفاصيل المبيعات",
        "back" => "العودة إلى لوحة التحكم",
        "menu" => "القائمة الرئيسية",
        "dashboard" => "لوحة التحكم",
        "products" => "المنتجات",
        "categories" => "الفئات",
        "add_product" => "إضافة منتج",
        "new_sale" => "عملية بيع جديدة",
        "sales_history" => "سجل المبيعات",
        "stock_history" => "سجل المخزون",
        "users" => "المستخدمون",
        "logout" => "تسجيل الخروج",
        "year" => "السنة",
        "period_type" => "نوع الفترة",
        "daily" => "يومي",
        "weekly" => "أسبوعي",
        "yearly" => "سنوي",
        "choose_date" => "اختر التاريخ",
        "choose_week" => "اختر أسبوعاً (من السبت إلى الخميس)",
        "selected_period" => "الفترة المختارة",
        "total_sales" => "مجموع المبيعات المحتفظ بها",
        "sales_count" => "عدد عمليات البيع",
        "profit" => "صافي الربح بعد السيار",
        "average" => "متوسط البيع",
        "purchase_price" => "ثمن الشراء",
        "brand" => "العلامة التجارية",
        "product_image" => "صورة المنتج",
        "chart_title" => "تطور المبيعات خلال الفترة",
        "sales_chart" => "المبيعات المحتفظ بها",
        "profit_chart" => "صافي الأرباح",
        "history" => "سجل المبيعات",
        "sale_id" => "رقم البيع",
        "seller" => "البائع",
        "date" => "التاريخ",
        "amount" => "المبلغ الصافي",
        "details" => "التفاصيل",
        "product" => "المنتج",
        "variant" => "النوع",
        "quantity" => "الكمية المباعة",
        "returned_quantity" => "الكمية المرجعة",
        "net_quantity" => "الكمية المتبقية",
        "unit_price" => "ثمن الوحدة",
        "subtotal" => "المجموع الصافي",
        "refund" => "المبلغ المسترجع",
        "status" => "الحالة",
        "completed" => "مكتملة",
        "cancelled" => "ملغاة",
        "cancellation_reason" => "سبب الإلغاء",
        "no_sales" => "لا توجد مبيعات خلال هذه الفترة.",
        "no_details" => "لا توجد تفاصيل متاحة.",
        "unknown_seller" => "مستخدم غير معروف",
        "unknown_product" => "منتج محذوف أو غير معروف",
        "previous" => "السابق",
        "next" => "التالي",
        "page" => "الصفحة",
        "of" => "من",
        "cost_warning" => "تنبيه: بعض تفاصيل البيع لا تتوفر على تكلفة الشراء. لذلك الأرباح المعروضة جزئية.",
        "no_cost_warning" => "يتم حساب الأرباح بعد خصم السيار والكميات المرجعة.",
        "barcode" => "الباركود",
        "color" => "اللون",
        "size" => "المقاس",
        "dh" => "درهم",
        "cancelled_notice" => "تم إلغاء عملية البيع هذه.",
        "original_amount" => "المبلغ الأصلي"
    ]
];

$tr = $text[$isArabic ? "ar" : "fr"];

?>

<!DOCTYPE html>
<html lang="<?= $isArabic ? "ar" : "fr" ?>" dir="<?= $dir ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($tr["title"]) ?> - SmartStock</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary: #6c63ff;
            --background: #f8f9fa;
            --text: #292d32;
        }

        body {
            background: var(--background);
            color: var(--text);
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .app-layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            flex: 0 0 250px;
            background: #fff;
            border-inline-end: 1px solid #ececf3;
            padding: 24px 15px;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-brand {
            font-size: 22px;
            font-weight: 800;
            color: var(--primary);
            padding: 0 12px 22px;
            border-bottom: 1px solid #eee;
            margin-bottom: 18px;
        }

        .sidebar-title {
            color: #888;
            font-size: 12px;
            font-weight: 700;
            padding: 0 12px 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 12px;
            margin: 4px 0;
            border-radius: 9px;
            color: #50515a;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #f0efff;
            color: var(--primary);
        }

        .page-content {
            flex: 1;
            min-width: 0;
        }

        .main-container {
            max-width: 1500px;
            margin: auto;
            padding: 30px 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 26px;
            font-weight: 700;
            margin: 0;
        }

        .back-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .filter-card,
        .chart-card,
        .history-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
            margin-bottom: 22px;
        }

        .filter-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-card label {
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-select {
            min-width: 140px;
            border-radius: 9px;
        }

        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(108,99,255,0.15);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 22px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
            min-width: 0;
        }

        .stat-card .icon {
            width: 43px;
            height: 43px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 12px;
            background: rgba(108,99,255,0.11);
            color: var(--primary);
            font-size: 19px;
            margin-bottom: 14px;
        }

        .stat-card h3 {
            font-size: 14px;
            color: #777;
            margin-bottom: 9px;
        }

        .stats-grid .stat-card:nth-child(1) h3,
        .stats-grid .stat-card:nth-child(1) .number {
            color: #6c63ff;
        }

        .stats-grid .stat-card:nth-child(3) h3,
        .stats-grid .stat-card:nth-child(3) .number {
            color: #198754;
        }

        .stat-card .number {
            font-size: 23px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .section-title {
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .chart-wrapper {
            position: relative;
            height: 340px;
            width: 100%;
        }

        .table-responsive {
            border-radius: 10px;
        }

        .table {
            vertical-align: middle;
            margin-bottom: 0;
        }

        .table thead th {
            background: #f4f3ff;
            color: #555;
            font-size: 13px;
            white-space: nowrap;
            padding: 14px;
        }

        .table tbody td {
            padding: 14px;
        }

        .sale-details {
            background: #f8f9ff;
            border-radius: 10px;
            padding: 13px;
            margin-top: 8px;
            min-width: 250px;
        }

        .sale-details summary {
            color: var(--primary);
            font-weight: 600;
            cursor: pointer;
        }

        .detail-table {
            margin-top: 12px;
            font-size: 13px;
            min-width: 850px;
        }

        .detail-table th {
            background: #eeeeff;
        }

        .product-thumb {
            width: 58px;
            height: 58px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e7e7ef;
            background: #fff;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: #777;
        }

        .empty-state i {
            font-size: 45px;
            color: #c5c1ff;
            margin-bottom: 15px;
        }

        .warning-box {
            background: #fff8e5;
            border: 1px solid #ffe3a3;
            color: #805b00;
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .pagination .page-link {
            color: var(--primary);
        }

        .pagination .active .page-link {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .status-completed {
            background: #d1e7dd;
            color: #0f5132;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #842029;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .returned-row {
            background: #fff9e9;
        }

        .cancelled-row {
            opacity: 0.85;
        }

        @media (max-width: 992px) {
            .app-layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 12px;
                border-inline-end: 0;
                border-bottom: 1px solid #ececf3;
            }

            .sidebar-brand {
                padding: 0 8px 10px;
                margin-bottom: 10px;
            }

            .sidebar-title {
                display: none;
            }

            .sidebar nav {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .sidebar a {
                padding: 9px 10px;
                margin: 0;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 576px) {
            .main-container {
                padding: 20px 12px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .page-header h1 {
                font-size: 22px;
            }

            .stat-card .number {
                font-size: 21px;
            }

            .chart-wrapper {
                height: 280px;
            }
        }
    </style>
</head>

<body>

<div class="app-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <i class="fa-solid fa-boxes-stacked"></i> SmartStock
        </div>

        <div class="sidebar-title"><?= e($tr["menu"]) ?></div>

        <nav>
            <a href="index.php"><i class="fa-solid fa-gauge-high"></i><?= e($tr["dashboard"]) ?></a>
            <a href="../products/index.php"><i class="fa-solid fa-box"></i><?= e($tr["products"]) ?></a>
            <a href="../categories/index.php"><i class="fa-solid fa-tags"></i><?= e($tr["categories"]) ?></a>
            <a href="../products/create.php"><i class="fa-solid fa-plus"></i><?= e($tr["add_product"]) ?></a>
            <a href="../vendeur/index.php"><i class="fa-solid fa-cart-plus"></i><?= e($tr["new_sale"]) ?></a>
            <a href="../vendeur/history.php"><i class="fa-solid fa-clock-rotate-left"></i><?= e($tr["sales_history"]) ?></a>
            <a href="../stock/history.php"><i class="fa-solid fa-warehouse"></i><?= e($tr["stock_history"]) ?></a>
            <a href="../add_user.php"><i class="fa-solid fa-users"></i><?= e($tr["users"]) ?></a>
            <a class="active" href="sales.php"><i class="fa-solid fa-chart-line"></i><?= e($tr["title"]) ?></a>
            <a href="../logout.php"><i class="fa-solid fa-right-from-bracket"></i><?= e($tr["logout"]) ?></a>
        </nav>

    </aside>

    <div class="page-content">

        <div class="main-container">

            <div class="page-header">

                <div>
                    <h1>
                        <i class="fa-solid fa-chart-line" style="color:#6c63ff;"></i>
                        <?= e($tr["title"]) ?>
                    </h1>
                </div>

                <a href="index.php" class="back-link">
                    <i class="fa-solid fa-arrow-<?= $isArabic ? "right" : "left" ?>"></i>
                    <?= e($tr["back"]) ?>
                </a>

            </div>

            <!-- FILTRES -->

            <form method="GET" class="filter-card" id="periodFilter">

                <div>
                    <label for="mode"><?= e($tr["period_type"]) ?></label>

                    <select name="mode" id="mode" class="form-select" onchange="this.form.submit()">
                        <option value="daily" <?= $mode === "daily" ? "selected" : "" ?>><?= e($tr["daily"]) ?></option>
                        <option value="weekly" <?= $mode === "weekly" ? "selected" : "" ?>><?= e($tr["weekly"]) ?></option>
                        <option value="yearly" <?= $mode === "yearly" ? "selected" : "" ?>><?= e($tr["yearly"]) ?></option>
                    </select>
                </div>

                <?php if ($mode === "daily"): ?>

                    <div>
                        <label for="date"><?= e($tr["choose_date"]) ?></label>
                        <input
                            type="date"
                            class="form-control"
                            id="date"
                            name="date"
                            value="<?= e($selectedDate) ?>"
                            onchange="this.form.submit()"
                        >
                    </div>

                    <div class="text-muted small align-self-end">
                        <?= e($tr["selected_period"]) ?>:
                        <strong><?= e($selectedDate) ?></strong>
                    </div>

                <?php elseif ($mode === "weekly"): ?>

                    <div>
                        <label for="week_start"><?= e($tr["choose_week"]) ?></label>
                        <input
                            type="date"
                            class="form-control"
                            id="week_start"
                            name="week_start"
                            value="<?= e($weekStart) ?>"
                            onchange="this.form.submit()"
                        >
                    </div>

                    <div class="text-muted small align-self-end">
                        <?= e($tr["selected_period"]) ?>:
                        <strong>
                            <?= e($weekObject->format("d/m/Y")) ?> -
                            <?= e($weekObject->modify("+5 days")->format("d/m/Y")) ?>
                        </strong>
                    </div>

                <?php else: ?>

                    <div>
                        <label for="year"><?= e($tr["year"]) ?></label>

                        <select name="year" id="year" class="form-select" onchange="this.form.submit()">
                            <?php for ($y = $currentYear; $y >= 2000; $y--): ?>
                                <option value="<?= $y ?>" <?= $year === $y ? "selected" : "" ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="text-muted small align-self-end">
                        <?= e($tr["selected_period"]) ?>:
                        <strong><?= $year ?></strong>
                    </div>

                <?php endif; ?>

            </form>

            <!-- STATISTIQUES -->

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="icon">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </div>

                    <h3><?= e($tr["total_sales"]) ?></h3>

                    <div class="number">
                        <?= number_format($totalSalesAmount, 2, ",", " ") ?> DH
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon">
                        <i class="fa-solid fa-receipt"></i>
                    </div>

                    <h3><?= e($tr["sales_count"]) ?></h3>

                    <div class="number">
                        <?= number_format($totalSalesCount, 0, ",", " ") ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>

                    <h3><?= e($tr["profit"]) ?></h3>

                    <div class="number">
                        <?= number_format($totalProfit, 2, ",", " ") ?> DH
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon">
                        <i class="fa-solid fa-calculator"></i>
                    </div>

                    <h3><?= e($tr["average"]) ?></h3>

                    <div class="number">
                        <?= number_format($averageSale, 2, ",", " ") ?> DH
                    </div>
                </div>

            </div>

            <?php if ($missingCostLines > 0): ?>

                <div class="warning-box">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <?= e($tr["cost_warning"]) ?>
                    (<?= $missingCostLines ?>)
                </div>

            <?php else: ?>

                <div class="text-muted small mb-3">
                    <i class="fa-solid fa-circle-info"></i>
                    <?= e($tr["no_cost_warning"]) ?>
                </div>

            <?php endif; ?>

            <!-- GRAPHIQUE -->

            <div class="chart-card">

                <h2 class="section-title">
                    <i class="fa-solid fa-chart-column" style="color:#6c63ff;"></i>
                    <?= e($tr["chart_title"]) ?>
                </h2>

                <div class="chart-wrapper">
                    <canvas id="salesChart"></canvas>
                </div>

            </div>

            <!-- HISTORIQUE -->

            <div class="history-card">

                <h2 class="section-title">
                    <i class="fa-solid fa-clock-rotate-left" style="color:#6c63ff;"></i>
                    <?= e($tr["history"]) ?>
                </h2>

                <?php if (empty($sales)): ?>

                    <div class="empty-state">
                        <i class="fa-solid fa-receipt"></i>

                        <h4><?= e($tr["no_sales"]) ?></h4>

                        <p class="mb-0">
                            <?php if ($mode === "yearly"): ?>
                                <?= $year ?>
                            <?php elseif ($mode === "daily"): ?>
                                <?= e($selectedDate) ?>
                            <?php else: ?>
                                <?= e($weekStart) ?>
                            <?php endif; ?>
                        </p>
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-hover">

                            <thead>
                                <tr>
                                    <th><?= e($tr["sale_id"]) ?></th>
                                    <th><?= e($tr["seller"]) ?></th>
                                    <th><?= e($tr["date"]) ?></th>
                                    <th><?= e($tr["status"]) ?></th>
                                    <th><?= e($tr["original_amount"]) ?></th>
                                    <th><?= e($tr["refund"]) ?></th>
                                    <th><?= e($tr["amount"]) ?></th>
                                    <th><?= e($tr["details"]) ?></th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($sales as $sale): ?>

                                <?php
                                $isCancelled = ($sale["status"] === "cancelled");
                                ?>

                                <tr class="<?= $isCancelled ? "cancelled-row" : "" ?>">

                                    <td>
                                        <strong>#<?= (int)$sale["id"] ?></strong>
                                    </td>

                                    <td>
                                        <?= e($sale["full_name"] ?: $tr["unknown_seller"]) ?>
                                    </td>

                                    <td>
                                        <?= e(utcToMorocco($sale["created_at"])) ?>
                                    </td>

                                    <td>

                                        <?php if ($isCancelled): ?>

                                            <span class="status-cancelled">
                                                <?= e($tr["cancelled"]) ?>
                                            </span>

                                        <?php else: ?>

                                            <span class="status-completed">
                                                <?= e($tr["completed"]) ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= number_format((float)$sale["total"], 2, ",", " ") ?> DH
                                    </td>

                                    <td>
                                        <?= number_format((float)$sale["returned_amount"], 2, ",", " ") ?> DH
                                    </td>

                                    <td>
                                        <strong>
                                            <?= number_format((float)$sale["retained_amount"], 2, ",", " ") ?> DH
                                        </strong>
                                    </td>

                                    <td>

                                        <details class="sale-details">

                                            <summary><?= e($tr["details"]) ?></summary>

                                            <?php if ($isCancelled): ?>

                                                <div class="alert alert-danger mt-3 mb-2">

                                                    <?= e($tr["cancelled_notice"]) ?>

                                                    <?php if (!empty($sale["cancellation_reason"])): ?>
                                                        <hr>

                                                        <strong>
                                                            <?= e($tr["cancellation_reason"]) ?>:
                                                        </strong>

                                                        <?= e($sale["cancellation_reason"]) ?>
                                                    <?php endif; ?>

                                                    <?php if (!empty($sale["cancelled_at"])): ?>
                                                        <hr>

                                                        <?= e(utcToMorocco($sale["cancelled_at"])) ?>
                                                    <?php endif; ?>

                                                </div>

                                            <?php endif; ?>

                                            <?php $details = $saleDetails[$sale["id"]] ?? []; ?>

                                            <?php if (empty($details)): ?>

                                                <p class="text-muted small mt-2 mb-0">
                                                    <?= e($tr["no_details"]) ?>
                                                </p>

                                            <?php else: ?>

                                                <div class="table-responsive">

                                                    <table class="table table-bordered detail-table">

                                                        <thead>
                                                            <tr>
                                                                <th><?= e($tr["product_image"]) ?></th>
                                                                <th><?= e($tr["product"]) ?></th>
                                                                <th><?= e($tr["brand"]) ?></th>
                                                                <th><?= e($tr["variant"]) ?></th>
                                                                <th><?= e($tr["quantity"]) ?></th>
                                                                <th><?= e($tr["returned_quantity"]) ?></th>
                                                                <th><?= e($tr["net_quantity"]) ?></th>
                                                                <th><?= e($tr["purchase_price"]) ?></th>
                                                                <th><?= e($tr["unit_price"]) ?></th>
                                                                <th><?= e($tr["refund"]) ?></th>
                                                                <th><?= e($tr["subtotal"]) ?></th>
                                                            </tr>
                                                        </thead>

                                                        <tbody>

                                                        <?php foreach ($details as $detail): ?>

                                                            <?php

                                                            $variantParts = [];

                                                            if (!empty($detail["color"])) {
                                                                $variantParts[] =
                                                                    $tr["color"] . ": " . $detail["color"];
                                                            }

                                                            if (!empty($detail["size"])) {
                                                                $variantParts[] =
                                                                    $tr["size"] . ": " . $detail["size"];
                                                            }

                                                            if (!empty($detail["barcode"])) {
                                                                $variantParts[] =
                                                                    $tr["barcode"] . ": " . $detail["barcode"];
                                                            }

                                                            $hasReturns =
                                                                (int)$detail["returned_quantity"] > 0;

                                                            $netQuantity = $isCancelled
                                                                ? 0
                                                                : (int)$detail["net_quantity"];

                                                            $retainedSubtotal = $isCancelled
                                                                ? 0
                                                                : (float)$detail["retained_subtotal"];

                                                            ?>

                                                            <tr class="<?= $hasReturns ? "returned-row" : "" ?>">

                                                                <td>

                                                                    <?php if (!empty($detail["product_image"])): ?>

                                                                        <?php

                                                                        $imagePath = trim(
                                                                            (string)$detail["product_image"]
                                                                        );

                                                                        $imageUrl = preg_match(
                                                                            '/^(https?:)?\/\//i',
                                                                            $imagePath
                                                                        ) || str_starts_with($imagePath, '/')
                                                                            ? $imagePath
                                                                            : '../' . ltrim($imagePath, './');

                                                                        ?>

                                                                        <img
                                                                            class="product-thumb"
                                                                            src="<?= e($imageUrl) ?>"
                                                                            alt="<?= e($detail["product_name"]) ?>"
                                                                            loading="lazy"
                                                                        >

                                                                    <?php endif; ?>

                                                                </td>

                                                                <td>
                                                                    <?= e(
                                                                        $detail["product_name"]
                                                                        ?: $tr["unknown_product"]
                                                                    ) ?>
                                                                </td>

                                                                <td>
                                                                    <?= e($detail["product_brand"] ?: "-") ?>
                                                                </td>

                                                                <td>
                                                                    <?= e(
                                                                        implode(" | ", $variantParts) ?: "-"
                                                                    ) ?>
                                                                </td>

                                                                <td>
                                                                    <?= (int)$detail["quantity"] ?>
                                                                </td>

                                                                <td>
                                                                    <span class="<?= $hasReturns ? "text-danger fw-bold" : "" ?>">
                                                                        <?= (int)$detail["returned_quantity"] ?>
                                                                    </span>
                                                                </td>

                                                                <td>
                                                                    <strong><?= $netQuantity ?></strong>
                                                                </td>

                                                                <td>
                                                                    <?= number_format(
                                                                        (float)$detail["unit_cost"],
                                                                        2,
                                                                        ",",
                                                                        " "
                                                                    ) ?> DH
                                                                </td>

                                                                <td>
                                                                    <?= number_format(
                                                                        (float)$detail["unit_price"],
                                                                        2,
                                                                        ",",
                                                                        " "
                                                                    ) ?> DH
                                                                </td>

                                                                <td>
                                                                    <?= number_format(
                                                                        (float)$detail["returned_subtotal"],
                                                                        2,
                                                                        ",",
                                                                        " "
                                                                    ) ?> DH
                                                                </td>

                                                                <td>
                                                                    <strong>
                                                                        <?= number_format(
                                                                            $retainedSubtotal,
                                                                            2,
                                                                            ",",
                                                                            " "
                                                                        ) ?> DH
                                                                    </strong>
                                                                </td>

                                                            </tr>

                                                        <?php endforeach; ?>

                                                        </tbody>

                                                    </table>

                                                </div>

                                            <?php endif; ?>

                                        </details>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- PAGINATION -->

                    <?php if ($totalPages > 1): ?>

                        <nav class="mt-4">

                            <ul class="pagination justify-content-center flex-wrap">

                                <?php if ($page > 1): ?>

                                    <li class="page-item">
                                        <a
                                            class="page-link"
                                            href="?<?= e(http_build_query(array_merge($_GET, ["page" => $page - 1]))) ?>"
                                        >
                                            <?= e($tr["previous"]) ?>
                                        </a>
                                    </li>

                                <?php endif; ?>

                                <li class="page-item active">
                                    <span class="page-link">
                                        <?= e($tr["page"]) ?>
                                        <?= $page ?>
                                        <?= e($tr["of"]) ?>
                                        <?= $totalPages ?>
                                    </span>
                                </li>

                                <?php if ($page < $totalPages): ?>

                                    <li class="page-item">
                                        <a
                                            class="page-link"
                                            href="?<?= e(http_build_query(array_merge($_GET, ["page" => $page + 1]))) ?>"
                                        >
                                            <?= e($tr["next"]) ?>
                                        </a>
                                    </li>

                                <?php endif; ?>

                            </ul>

                        </nav>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<script>
const chartLabels = <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>;
const salesData = <?= json_encode($chartSales) ?>;
const profitData = <?= json_encode($chartProfits) ?>;
const isArabic = <?= $isArabic ? "true" : "false" ?>;

const ctx = document.getElementById("salesChart");

new Chart(ctx, {
    type: "bar",

    data: {
        labels: chartLabels,

        datasets: [
            {
                label: <?= json_encode($tr["sales_chart"], JSON_UNESCAPED_UNICODE) ?>,
                data: salesData,
                backgroundColor: "rgba(108, 99, 255, 0.75)",
                borderColor: "#6c63ff",
                borderWidth: 1,
                borderRadius: 6
            },
            {
                label: <?= json_encode($tr["profit_chart"], JSON_UNESCAPED_UNICODE) ?>,
                data: profitData,
                backgroundColor: "rgba(40, 167, 69, 0.65)",
                borderColor: "#28a745",
                borderWidth: 1,
                borderRadius: 6
            }
        ]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: "top",
                rtl: isArabic,
                labels: {
                    usePointStyle: true
                }
            },

            tooltip: {
                rtl: isArabic,

                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ": "
                            + Number(context.raw).toLocaleString()
                            + " DH";
                    }
                }
            }
        },

        scales: {
            y: {
                beginAtZero: true,

                ticks: {
                    callback: function(value) {
                        return Number(value).toLocaleString() + " DH";
                    }
                }
            }
        }
    }
});
</script>

</body>
</html>
