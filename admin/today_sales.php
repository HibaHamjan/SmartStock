<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

date_default_timezone_set("UTC");

$utcTimezone = new DateTimeZone("UTC");
$moroccoTimezone = new DateTimeZone("Africa/Casablanca");

// =====================================
// DATE FILTER - MOROCCO TIMEZONE
// =====================================

$selectedDate = $_GET["date"] ?? "";

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = (new DateTimeImmutable(
        "now",
        $moroccoTimezone
    ))->format("Y-m-d");
}

$dateObject = DateTimeImmutable::createFromFormat(
    "!Y-m-d",
    $selectedDate,
    $moroccoTimezone
);

if (!$dateObject || $dateObject->format("Y-m-d") !== $selectedDate) {
    $dateObject = new DateTimeImmutable("today", $moroccoTimezone);
    $selectedDate = $dateObject->format("Y-m-d");
}

$nextDate = $dateObject->modify("+1 day");

$startUtc = $dateObject
    ->setTimezone($utcTimezone)
    ->format("Y-m-d H:i:s");

$endUtc = $nextDate
    ->setTimezone($utcTimezone)
    ->format("Y-m-d H:i:s");

$displayDate = $dateObject->format("d/m/Y");


// =====================================
// SEARCH AND STATUS FILTERS
// =====================================

$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";

if (!in_array($status, ["", "completed", "cancelled"], true)) {
    $status = "";
}


// =====================================
// FORMATTERS
// =====================================

function moneyFormat($amount): string
{
    return number_format(
        (float) $amount,
        2,
        ",",
        " "
    ) . " DH";
}

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatMoroccoTime($value): string
{
    if (empty($value)) {
        return "-";
    }

    try {
        $date = new DateTimeImmutable(
            $value,
            new DateTimeZone("UTC")
        );

        return $date
            ->setTimezone(new DateTimeZone("Africa/Casablanca"))
            ->format("H:i:s");

    } catch (Exception $e) {
        return "-";
    }
}


// =====================================
// SAYYAR CALCULATION
// =====================================

function calculateSayyar(float $grossProfit): float
{
    if ($grossProfit < 0) {
        return 0;
    }

    if ($grossProfit < 100) {
        return 10;
    }

    return 20;
}


// =====================================
// SEARCH CONDITIONS
// =====================================

$where = [
    "s.created_at >= :start_date",
    "s.created_at < :end_date"
];

$params = [
    "start_date" => $startUtc,
    "end_date" => $endUtc
];

if ($search !== "") {

    $where[] = "(
        CAST(s.id AS CHAR) LIKE :search_id
        OR u.full_name LIKE :search_name
    )";

    $searchValue = "%" . $search . "%";

    $params["search_id"] = $searchValue;
    $params["search_name"] = $searchValue;
}

if ($status !== "") {
    $where[] = "s.status = :status";
    $params["status"] = $status;
}

$whereSQL = implode(" AND ", $where);


// =====================================
// DAILY STATISTICS
// =====================================

$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_operations,

        SUM(
            CASE
                WHEN s.status = 'completed' THEN 1
                ELSE 0
            END
        ) AS completed_count,

        SUM(
            CASE
                WHEN s.status = 'cancelled' THEN 1
                ELSE 0
            END
        ) AS cancelled_count,

        COALESCE(
            SUM(
                CASE
                    WHEN s.status = 'completed'
                    THEN s.total - COALESCE(r.refunds, 0)
                    ELSE 0
                END
            ),
            0
        ) AS net_revenue

    FROM sales s

    LEFT JOIN (
        SELECT
            sale_id,
            SUM(total_refund) AS refunds
        FROM returns
        GROUP BY sale_id
    ) r ON r.sale_id = s.id

    WHERE s.created_at >= :start_date
      AND s.created_at < :end_date
");

$statsStmt->execute([
    "start_date" => $startUtc,
    "end_date" => $endUtc
]);

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);


// =====================================
// SALES LIST
// =====================================

$salesStmt = $pdo->prepare("
    SELECT
        s.id,
        s.user_id,
        s.total,
        s.status,
        s.created_at,
        u.full_name,

        COALESCE(r.refunds, 0) AS total_refunds

    FROM sales s

    LEFT JOIN users u
        ON u.id = s.user_id

    LEFT JOIN (
        SELECT
            sale_id,
            SUM(total_refund) AS refunds
        FROM returns
        GROUP BY sale_id
    ) r ON r.sale_id = s.id

    WHERE $whereSQL

    ORDER BY s.created_at DESC, s.id DESC
");

$salesStmt->execute($params);

$sales = $salesStmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// SALE DETAILS
// =====================================

$detailsStmt = $pdo->prepare("
    SELECT
        sd.id AS sale_detail_id,
        sd.sale_id,
        sd.variant_id,
        sd.quantity,
        sd.unit_price,
        sd.unit_cost,
        sd.subtotal,

        pv.sku,
        pv.barcode,
        pv.color,
        pv.size,

        p.name AS product_name,
        p.brand,

        COALESCE(rd.returned_quantity, 0) AS returned_quantity,
        COALESCE(rd.refund_amount, 0) AS refund_amount

    FROM sale_details sd

    INNER JOIN product_variants pv
        ON pv.id = sd.variant_id

    INNER JOIN products p
        ON p.id = pv.product_id

    LEFT JOIN (
        SELECT
            rd.sale_detail_id,
            SUM(rd.quantity) AS returned_quantity,
            SUM(rd.subtotal) AS refund_amount

        FROM return_details rd

        GROUP BY rd.sale_detail_id
    ) rd ON rd.sale_detail_id = sd.id

    WHERE sd.sale_id = :sale_id

    ORDER BY sd.id ASC
");


// =====================================
// CALCULATE DAILY PROFIT
// =====================================

$dailyGrossProfit = 0;
$dailySayyar = 0;
$dailyNetProfit = 0;
$missingCostCount = 0;

foreach ($sales as $sale) {

    if ($sale["status"] !== "completed") {
        continue;
    }

    $detailsStmt->execute([
        "sale_id" => $sale["id"]
    ]);

    $saleDetails = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($saleDetails as $detail) {

        $remainingQuantity = max(
            0,
            (int) $detail["quantity"] -
            (int) $detail["returned_quantity"]
        );

        if ($remainingQuantity <= 0) {
            continue;
        }

        if ($detail["unit_cost"] === null) {
            $missingCostCount++;
            continue;
        }

        $unitGrossProfit =
            (float) $detail["unit_price"] -
            (float) $detail["unit_cost"];

        $grossProfit = $unitGrossProfit * $remainingQuantity;

        $sayyar = calculateSayyar($unitGrossProfit)
            * $remainingQuantity;

        $dailyGrossProfit += $grossProfit;
        $dailySayyar += $sayyar;
        $dailyNetProfit += $grossProfit - $sayyar;
    }
}


// =====================================
// RELOAD DETAILS FOR DISPLAY
// =====================================

$allDetails = [];

foreach ($sales as $sale) {

    $detailsStmt->execute([
        "sale_id" => $sale["id"]
    ]);

    $allDetails[$sale["id"]] = $detailsStmt->fetchAll(
        PDO::FETCH_ASSOC
    );
}

?>

<!DOCTYPE html>
<html lang="<?= $isArabic ? "ar" : "fr" ?>"
      dir="<?= $dir ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $isArabic ? "تفاصيل المبيعات" : "Détails des ventes" ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
        }

        .page-container {
            max-width: 1450px;
            margin: 30px auto;
            padding: 0 18px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-header h2 {
            font-weight: 700;
            color: #25243a;
        }

        .back-btn {
            background: #6c63ff;
            color: white;
            text-decoration: none;
            padding: 10px 17px;
            border-radius: 9px;
        }

        .back-btn:hover {
            background: #574fe0;
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-box {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
            border: 1px solid #eee;
        }

        .stat-box h6 {
            color: #777;
            margin-bottom: 12px;
            font-size: 13px;
        }

        .stat-box .value {
            font-size: 23px;
            font-weight: 700;
            color: #6c63ff;
        }

        .stat-box.profit .value {
            color: #198754;
        }

        .content-box {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
            margin-bottom: 22px;
        }

        .sale-card {
            border: 1px solid #e9e9ef;
            border-radius: 12px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .sale-header {
            background: #f5f4ff;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .sale-body {
            padding: 15px;
        }

        .table th {
            background: #f5f4ff;
            color: #45415f;
            white-space: nowrap;
            font-size: 13px;
        }

        .table td {
            vertical-align: middle;
            font-size: 13px;
        }

        .status {
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .completed {
            background: #dff5e8;
            color: #198754;
        }

        .cancelled {
            background: #ffe2e2;
            color: #dc3545;
        }

        .returned {
            color: #dc3545;
            font-weight: 600;
        }

        .profit-positive {
            color: #198754;
            font-weight: 700;
        }

        .profit-negative {
            color: #dc3545;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            padding: 35px 10px;
            color: #888;
        }

        .filter-input {
            min-height: 43px;
            border-radius: 9px;
        }

        @media(max-width: 600px) {

            .content-box {
                padding: 12px;
            }

            .page-header h2 {
                font-size: 21px;
            }

            .sale-body {
                padding: 10px;
            }

        }

    </style>

</head>

<body>

<div class="page-container">

    <!-- HEADER -->

    <div class="page-header">

        <div>

            <h2>
                <?= $isArabic ? "تفاصيل المبيعات" : "Détails des ventes" ?>
            </h2>

            <p class="text-muted mb-0">
                <?= $isArabic
                    ? "تقرير المبيعات حسب التاريخ"
                    : "Rapport des ventes par date"
                ?>
                — <?= escapeHtml($displayDate) ?>
            </p>

        </div>

        <a href="index.php" class="back-btn">
            <?= $isArabic ? "العودة للوحة التحكم" : "Retour au tableau de bord" ?>
        </a>

    </div>


    <!-- DATE FILTER -->

    <div class="content-box">

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-4">

                <label class="form-label">
                    <?= $isArabic ? "اختيار التاريخ" : "Choisir une date" ?>
                </label>

                <input
                    type="date"
                    name="date"
                    class="form-control filter-input"
                    value="<?= escapeHtml($selectedDate) ?>"
                    required
                >

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    <?= $isArabic ? "البحث" : "Recherche" ?>
                </label>

                <input
                    type="text"
                    name="search"
                    class="form-control filter-input"
                    placeholder="<?= $isArabic
                        ? "رقم البيع أو اسم البائع"
                        : "N° vente ou vendeur"
                    ?>"
                    value="<?= escapeHtml($search) ?>"
                >

            </div>

            <div class="col-md-2">

                <label class="form-label">
                    <?= $isArabic ? "الحالة" : "Statut" ?>
                </label>

                <select name="status" class="form-select filter-input">

                    <option value="">
                        <?= $isArabic ? "الكل" : "Tous" ?>
                    </option>

                    <option
                        value="completed"
                        <?= $status === "completed" ? "selected" : "" ?>
                    >
                        <?= $isArabic ? "ناجحة" : "Terminées" ?>
                    </option>

                    <option
                        value="cancelled"
                        <?= $status === "cancelled" ? "selected" : "" ?>
                    >
                        <?= $isArabic ? "ملغاة" : "Annulées" ?>
                    </option>

                </select>

            </div>

            <div class="col-md-2 d-flex gap-2">

                <button type="submit" class="btn btn-primary flex-fill">
                    <?= $isArabic ? "بحث" : "Filtrer" ?>
                </button>

                <a href="today_sales.php" class="btn btn-outline-secondary">
                    <?= $isArabic ? "إعادة" : "Reset" ?>
                </a>

            </div>

        </form>

    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-box">

            <h6>
                <?= $isArabic ? "صافي المبيعات" : "Chiffre d'affaires net" ?>
            </h6>

            <div class="value">
                <?= moneyFormat($stats["net_revenue"] ?? 0) ?>
            </div>

        </div>

        <div class="stat-box">

            <h6>
                <?= $isArabic ? "المبيعات الناجحة" : "Ventes réussies" ?>
            </h6>

            <div class="value">
                <?= (int) ($stats["completed_count"] ?? 0) ?>
            </div>

        </div>

        <div class="stat-box">

            <h6>
                <?= $isArabic ? "العمليات الملغاة" : "Ventes annulées" ?>
            </h6>

            <div class="value">
                <?= (int) ($stats["cancelled_count"] ?? 0) ?>
            </div>

        </div>

        <div class="stat-box profit">

            <h6>
                <?= $isArabic ? "الربح الصافي بعد Sayyar" : "Bénéfice net après Sayyar" ?>
            </h6>

            <div class="value">
                <?= moneyFormat($dailyNetProfit) ?>
            </div>

        </div>

        <div class="stat-box">

            <h6>
                <?= $isArabic ? "مجموع Sayyar" : "Total Sayyar" ?>
            </h6>

            <div class="value">
                <?= moneyFormat($dailySayyar) ?>
            </div>

        </div>

        <div class="stat-box">

            <h6>
                <?= $isArabic ? "عدد العمليات" : "Total opérations" ?>
            </h6>

            <div class="value">
                <?= (int) ($stats["total_operations"] ?? 0) ?>
            </div>

        </div>

    </div>


    <?php if ($missingCostCount > 0): ?>

        <div class="alert alert-warning">

            <?= $isArabic
                ? "تنبيه: توجد أسطر مبيعات بدون ثمن شراء محفوظ، لذلك لم يتم احتساب ربحها."
                : "Attention : certaines lignes n'ont pas de coût d'achat enregistré. Leur bénéfice n'a pas été calculé."
            ?>

            (<?= $missingCostCount ?>)

        </div>

    <?php endif; ?>


    <!-- SALES DETAILS -->

    <div class="content-box">

        <h5 class="mb-4">
            <?= $isArabic ? "قائمة عمليات البيع" : "Liste des ventes" ?>
        </h5>

        <?php if (empty($sales)): ?>

            <div class="empty-state">

                <?= $isArabic
                    ? "لا توجد مبيعات في هذا التاريخ."
                    : "Aucune vente pour cette date."
                ?>

            </div>

        <?php else: ?>

            <?php foreach ($sales as $sale): ?>

                <div class="sale-card">

                    <div class="sale-header">

                        <div>

                            <strong>
                                #<?= (int) $sale["id"] ?>
                            </strong>

                            <span class="text-muted ms-2">
                                <?= escapeHtml($sale["full_name"] ?? (
                                    $isArabic ? "غير معروف" : "Inconnu"
                                )) ?>
                            </span>

                            <div class="small text-muted mt-1">

                                <?= escapeHtml(
                                    formatMoroccoTime($sale["created_at"])
                                ) ?>

                            </div>

                        </div>

                        <div class="text-end">

                            <strong>
                                <?= moneyFormat($sale["total"]) ?>
                            </strong>

                            <?php if ($sale["status"] === "completed"): ?>

                                <span class="status completed">
                                    <?= $isArabic ? "ناجحة" : "Terminée" ?>
                                </span>

                            <?php else: ?>

                                <span class="status cancelled">
                                    <?= $isArabic ? "ملغاة" : "Annulée" ?>
                                </span>

                            <?php endif; ?>

                            <?php if ((float) $sale["total_refunds"] > 0): ?>

                                <div class="small returned mt-1">
                                    <?= $isArabic ? "المبلغ المرجع: " : "Remboursé : " ?>
                                    <?= moneyFormat($sale["total_refunds"]) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="sale-body">

                        <div class="table-responsive">

                            <table class="table table-bordered table-hover">

                                <thead>

                                    <tr>

                                        <th>
                                            <?= $isArabic ? "المنتوج" : "Produit" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "الباركود" : "Code-barres" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "المتغير" : "Variante" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "الكمية المباعة" : "Qté vendue" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "الكمية المرجعة" : "Qté retournée" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "المتبقي" : "Qté restante" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "ثمن البيع" : "Prix vente" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "ثمن الشراء" : "Prix achat" ?>
                                        </th>

                                        <th>
                                            <?= $isArabic ? "الربح الصافي" : "Bénéfice net" ?>
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                <?php foreach ($allDetails[$sale["id"]] as $detail): ?>

                                    <?php

                                    $soldQuantity = (int) $detail["quantity"];

                                    $returnedQuantity = (int) $detail["returned_quantity"];

                                    $remainingQuantity = max(
                                        0,
                                        $soldQuantity - $returnedQuantity
                                    );

                                    $unitPrice = (float) $detail["unit_price"];

                                    $unitCost = $detail["unit_cost"] !== null
                                        ? (float) $detail["unit_cost"]
                                        : null;

                                    $lineGrossProfit = 0;
                                    $lineSayyar = 0;
                                    $lineNetProfit = 0;

                                    if (
                                        $sale["status"] === "completed"
                                        && $unitCost !== null
                                    ) {

                                        $unitGross = $unitPrice - $unitCost;

                                        $lineGrossProfit =
                                            $unitGross * $remainingQuantity;

                                        $lineSayyar =
                                            calculateSayyar($unitGross)
                                            * $remainingQuantity;

                                        $lineNetProfit =
                                            $lineGrossProfit - $lineSayyar;
                                    }

                                    $variantDescription = [];

                                    if (!empty($detail["color"])) {
                                        $variantDescription[] = $detail["color"];
                                    }

                                    if (!empty($detail["size"])) {
                                        $variantDescription[] = $detail["size"];
                                    }

                                    ?>

                                    <tr>

                                        <td>

                                            <strong>
                                                <?= escapeHtml($detail["product_name"]) ?>
                                            </strong>

                                            <?php if (!empty($detail["brand"])): ?>

                                                <div class="small text-muted">
                                                    <?= escapeHtml($detail["brand"]) ?>
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= escapeHtml($detail["barcode"] ?: $detail["sku"] ?: "-") ?>
                                        </td>

                                        <td>
                                            <?= escapeHtml(
                                                implode(" / ", $variantDescription) ?: "-"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $soldQuantity ?>
                                        </td>

                                        <td class="returned">
                                            <?= $returnedQuantity ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= $remainingQuantity ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= moneyFormat($unitPrice) ?>
                                        </td>

                                        <td>

                                            <?= $unitCost !== null
                                                ? moneyFormat($unitCost)
                                                : "-"
                                            ?>

                                        </td>

                                        <td>

                                            <?php if ($sale["status"] !== "completed"): ?>

                                                -

                                            <?php elseif ($unitCost === null): ?>

                                                <span class="text-warning">
                                                    <?= $isArabic ? "غير متوفر" : "Indisponible" ?>
                                                </span>

                                            <?php else: ?>

                                                <span class="<?= $lineNetProfit >= 0
                                                    ? "profit-positive"
                                                    : "profit-negative"
                                                ?>">
                                                    <?= moneyFormat($lineNetProfit) ?>
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

        <div class="text-muted small mt-3">

            <?= $isArabic
                ? "عدد عمليات البيع المعروضة: "
                : "Nombre de ventes affichées : "
            ?>

            <?= count($sales) ?>

        </div>

    </div>

</div>

</body>
</html>
