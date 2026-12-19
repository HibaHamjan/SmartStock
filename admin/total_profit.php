<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");

date_default_timezone_set("UTC");

$utcTimezone = new DateTimeZone("UTC");

$search = trim($_GET["search"] ?? "");
$fromDate = trim($_GET["from"] ?? "");
$toDate = trim($_GET["to"] ?? "");

/*
|--------------------------------------------------------------------------
| VALIDATE DATE
|--------------------------------------------------------------------------
*/

function isValidDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parts = explode("-", $date);

    return checkdate(
        (int)$parts[1],
        (int)$parts[2],
        (int)$parts[0]
    );
}

if ($fromDate !== "" && !isValidDate($fromDate)) {
    $fromDate = "";
}

if ($toDate !== "" && !isValidDate($toDate)) {
    $toDate = "";
}

/*
|--------------------------------------------------------------------------
| SAYYAR CALCULATION
|--------------------------------------------------------------------------
*/

function calculateSayyar(float $unitPrice, float $unitCost): float
{
    $grossProfit = $unitPrice - $unitCost;

    if ($grossProfit < 0) {
        return 0;
    }

    if ($grossProfit < 100) {
        return 10;
    }

    return 20;
}

/*
|--------------------------------------------------------------------------
| RETURNED QUANTITIES
|--------------------------------------------------------------------------
*/

$returnJoin = "
    LEFT JOIN (
        SELECT
            sale_detail_id,
            SUM(quantity) AS returned_quantity,
            SUM(subtotal) AS refunded_amount,
            SUM(sayyar_reversed) AS sayyar_reversed
        FROM return_details
        GROUP BY sale_detail_id
    ) rd ON rd.sale_detail_id = sd.id
";

/*
|--------------------------------------------------------------------------
| CONDITIONS
|--------------------------------------------------------------------------
*/

$where = [
    "s.status = 'completed'",
    "sd.unit_cost IS NOT NULL",
    "(sd.quantity - COALESCE(rd.returned_quantity, 0)) > 0"
];

$params = [];

/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

if ($search !== "") {

    $where[] = "(
        CAST(s.id AS CHAR) LIKE :sale_id
        OR p.name LIKE :product_name
        OR p.brand LIKE :brand
        OR pv.barcode LIKE :barcode
        OR pv.sku LIKE :sku
        OR u.full_name LIKE :seller
    )";

    $searchValue = "%" . $search . "%";

    $params["sale_id"] = $searchValue;
    $params["product_name"] = $searchValue;
    $params["brand"] = $searchValue;
    $params["barcode"] = $searchValue;
    $params["sku"] = $searchValue;
    $params["seller"] = $searchValue;
}

/*
|--------------------------------------------------------------------------
| DATE FILTERS
|--------------------------------------------------------------------------
*/

if ($fromDate !== "") {

    $fromLocal = new DateTimeImmutable(
        $fromDate . " 00:00:00",
        $utcTimezone
    );

    $where[] = "s.created_at >= :from_date";

    $params["from_date"] = $fromLocal->format("Y-m-d H:i:s");
}

if ($toDate !== "") {

    $toLocal = new DateTimeImmutable(
        $toDate . " 00:00:00",
        $utcTimezone
    );

    $nextDay = $toLocal->modify("+1 day");

    $where[] = "s.created_at < :to_date";

    $params["to_date"] = $nextDay->format("Y-m-d H:i:s");
}

$whereSQL = implode(" AND ", $where);

/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$statsSQL = "
    SELECT
        COALESCE(
            SUM(
                (sd.unit_price - sd.unit_cost)
                * (sd.quantity - COALESCE(rd.returned_quantity, 0))
            ),
            0
        ) AS gross_profit,

        COALESCE(
            SUM(
                CASE
                    WHEN (sd.unit_price - sd.unit_cost) < 0
                        THEN 0
                    WHEN (sd.unit_price - sd.unit_cost) < 100
                        THEN 10
                    ELSE 20
                END
                * (sd.quantity - COALESCE(rd.returned_quantity, 0))
            ),
            0
        ) AS total_sayyar,

        COALESCE(
            SUM(
                (
                    (sd.unit_price - sd.unit_cost)
                    -
                    CASE
                        WHEN (sd.unit_price - sd.unit_cost) < 0
                            THEN 0
                        WHEN (sd.unit_price - sd.unit_cost) < 100
                            THEN 10
                        ELSE 20
                    END
                )
                * (sd.quantity - COALESCE(rd.returned_quantity, 0))
            ),
            0
        ) AS net_profit,

        COALESCE(
            SUM(sd.quantity - COALESCE(rd.returned_quantity, 0)),
            0
        ) AS total_quantity,

        COUNT(DISTINCT s.id) AS total_sales,

        COUNT(sd.id) AS total_lines

    FROM sale_details sd

    INNER JOIN sales s
        ON s.id = sd.sale_id

    INNER JOIN product_variants pv
        ON pv.id = sd.variant_id

    INNER JOIN products p
        ON p.id = pv.product_id

    LEFT JOIN users u
        ON u.id = s.user_id

    $returnJoin

    WHERE $whereSQL
";

$statsStmt = $pdo->prepare($statsSQL);

foreach ($params as $key => $value) {
    $statsStmt->bindValue(
        ":" . $key,
        $value,
        PDO::PARAM_STR
    );
}

$statsStmt->execute();

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| DETAILS
|--------------------------------------------------------------------------
*/

$detailsSQL = "
    SELECT
        s.id AS sale_id,
        s.created_at,
        u.full_name,

        p.name AS product_name,
        p.brand,

        pv.barcode,
        pv.sku,
        pv.color,
        pv.size,

        sd.quantity AS sold_quantity,

        COALESCE(rd.returned_quantity, 0) AS returned_quantity,

        (
            sd.quantity - COALESCE(rd.returned_quantity, 0)
        ) AS remaining_quantity,

        sd.unit_price,
        sd.unit_cost,

        (
            (sd.unit_price - sd.unit_cost)
            *
            (sd.quantity - COALESCE(rd.returned_quantity, 0))
        ) AS gross_profit,

        (
            CASE
                WHEN (sd.unit_price - sd.unit_cost) < 0
                    THEN 0
                WHEN (sd.unit_price - sd.unit_cost) < 100
                    THEN 10
                ELSE 20
            END
            *
            (sd.quantity - COALESCE(rd.returned_quantity, 0))
        ) AS sayyar,

        (
            (
                (sd.unit_price - sd.unit_cost)
                -
                CASE
                    WHEN (sd.unit_price - sd.unit_cost) < 0
                        THEN 0
                    WHEN (sd.unit_price - sd.unit_cost) < 100
                        THEN 10
                    ELSE 20
                END
            )
            *
            (sd.quantity - COALESCE(rd.returned_quantity, 0))
        ) AS net_profit

    FROM sale_details sd

    INNER JOIN sales s
        ON s.id = sd.sale_id

    INNER JOIN product_variants pv
        ON pv.id = sd.variant_id

    INNER JOIN products p
        ON p.id = pv.product_id

    LEFT JOIN users u
        ON u.id = s.user_id

    $returnJoin

    WHERE $whereSQL

    ORDER BY s.created_at DESC, s.id DESC
";

$detailsStmt = $pdo->prepare($detailsSQL);

foreach ($params as $key => $value) {
    $detailsStmt->bindValue(
        ":" . $key,
        $value,
        PDO::PARAM_STR
    );
}

$detailsStmt->execute();

$details = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| FORMATTERS
|--------------------------------------------------------------------------
*/

function profitMoney($value): string
{
    return number_format(
        (float)$value,
        2,
        ",",
        " "
    ) . " DH";
}

function profitDate($value): string
{
    if (empty($value)) {
        return "-";
    }

    try {
        $date = new DateTimeImmutable(
            $value,
            new DateTimeZone("UTC")
        );

        return $date->format("d/m/Y H:i");

    } catch (Exception $e) {
        return "-";
    }
}

?>

<!DOCTYPE html>
<html lang="<?= $isArabic ? "ar" : "fr" ?>"
      dir="<?= $isArabic ? "rtl" : "ltr" ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= $isArabic ? "تفاصيل الأرباح" : "Détails des bénéfices" ?>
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
            margin: 35px auto;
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
            color: #25243a;
            font-weight: 700;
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
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-box {
            background: white;
            border: 1px solid #eee;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
        }

        .stat-box h6 {
            color: #777;
            margin-bottom: 12px;
        }

        .stat-box .value {
            font-size: 24px;
            font-weight: 700;
        }

        .gross-value {
            color: #198754;
        }

        .sayyar-value {
            color: #dc3545;
        }

        .net-value {
            color: #6c63ff;
        }

        .content-box {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
        }

        .form-control {
            min-height: 43px;
            border-radius: 9px;
        }

        .table th {
            background: #f5f4ff;
            color: #45415f;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            white-space: nowrap;
        }

        .profit-value {
            color: #198754;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            padding: 35px 10px;
            color: #888;
        }

        .note {
            background: #f5f4ff;
            padding: 13px 16px;
            border-radius: 9px;
            color: #555;
            margin-bottom: 20px;
        }

        @media(max-width: 600px) {

            .content-box {
                padding: 12px;
            }

            .page-header h2 {
                font-size: 21px;
            }

        }

    </style>

</head>

<body>

<div class="page-container">

    <div class="page-header">

        <div>

            <h2>
                <?= $isArabic ? "تفاصيل الأرباح" : "Détails des bénéfices" ?>
            </h2>

            <p class="text-muted mb-0">
                <?= $isArabic
                    ? "الأرباح الصافية بعد المرتجعات وخصم Sayyar"
                    : "Bénéfices nets après retours et déduction du Sayyar"
                ?>
            </p>

        </div>

        <a href="index.php" class="back-btn">
            <?= $isArabic
                ? "العودة للوحة التحكم"
                : "Retour au tableau de bord"
            ?>
        </a>

    </div>

    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-box">
            <h6>
                <?= $isArabic ? "الربح الخام" : "Bénéfice brut" ?>
            </h6>

            <div class="value gross-value">
                <?= profitMoney($stats["gross_profit"] ?? 0) ?>
            </div>
        </div>

        <div class="stat-box">
            <h6>
                <?= $isArabic ? "إجمالي Sayyar" : "Total Sayyar" ?>
            </h6>

            <div class="value sayyar-value">
                <?= profitMoney($stats["total_sayyar"] ?? 0) ?>
            </div>
        </div>

        <div class="stat-box">
            <h6>
                <?= $isArabic ? "الربح الصافي" : "Bénéfice net" ?>
            </h6>

            <div class="value net-value">
                <?= profitMoney($stats["net_profit"] ?? 0) ?>
            </div>
        </div>

        <div class="stat-box">
            <h6>
                <?= $isArabic ? "عدد عمليات البيع" : "Nombre de ventes" ?>
            </h6>

            <div class="value">
                <?= (int)($stats["total_sales"] ?? 0) ?>
            </div>
        </div>

        <div class="stat-box">
            <h6>
                <?= $isArabic ? "الكمية المتبقية المباعة" : "Quantité nette vendue" ?>
            </h6>

            <div class="value">
                <?= (int)($stats["total_quantity"] ?? 0) ?>
            </div>
        </div>

        <div class="stat-box">
            <h6>
                <?= $isArabic ? "تفاصيل المنتجات" : "Lignes de vente" ?>
            </h6>

            <div class="value">
                <?= (int)($stats["total_lines"] ?? 0) ?>
            </div>
        </div>

    </div>

    <div class="content-box">

        <div class="note">

            <strong>
                <?= $isArabic ? "طريقة الحساب:" : "Calcul :" ?>
            </strong>

            <br>

            <?= $isArabic
                ? "الربح الخام = (ثمن البيع - تكلفة الشراء) × الكمية المتبقية."
                : "Bénéfice brut = (Prix de vente - coût d'achat) × quantité restante."
            ?>

            <br>

            <?= $isArabic
                ? "Sayyar للوحدة: 0 DH إذا كان الربح سالباً، 10 DH إذا كان أقل من 100 DH، و20 DH إذا كان 100 DH أو أكثر."
                : "Sayyar par unité : 0 DH si le bénéfice est négatif, 10 DH s'il est inférieur à 100 DH, et 20 DH à partir de 100 DH."
            ?>

            <br>

            <strong>
                <?= $isArabic
                    ? "الربح الصافي = الربح الخام - Sayyar."
                    : "Bénéfice net = bénéfice brut - Sayyar."
                ?>
            </strong>

        </div>

        <!-- FILTERS -->

        <form method="GET" class="row g-3 mb-4">

            <div class="col-lg-4 col-md-6">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="<?= $isArabic
                        ? "بحث برقم البيع أو المنتج أو البائع أو الباركود..."
                        : "Rechercher vente, produit, vendeur ou code-barres..."
                    ?>"
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                >

            </div>

            <div class="col-lg-2 col-md-6">

                <input
                    type="date"
                    name="from"
                    class="form-control"
                    value="<?= htmlspecialchars($fromDate, ENT_QUOTES, 'UTF-8') ?>"
                    title="<?= $isArabic ? "من تاريخ" : "Date de début" ?>"
                >

            </div>

            <div class="col-lg-2 col-md-6">

                <input
                    type="date"
                    name="to"
                    class="form-control"
                    value="<?= htmlspecialchars($toDate, ENT_QUOTES, 'UTF-8') ?>"
                    title="<?= $isArabic ? "إلى تاريخ" : "Date de fin" ?>"
                >

            </div>

            <div class="col-lg-4 col-md-6 d-flex gap-2">

                <button type="submit"
                        class="btn btn-primary flex-fill">
                    <?= $isArabic ? "بحث وتصفية" : "Filtrer" ?>
                </button>

                <a href="total_profit.php"
                   class="btn btn-outline-secondary">
                    <?= $isArabic ? "إعادة" : "Réinitialiser" ?>
                </a>

            </div>

        </form>

        <!-- DETAILS TABLE -->

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>

                    <tr>

                        <th><?= $isArabic ? "رقم البيع" : "N° vente" ?></th>
                        <th><?= $isArabic ? "التاريخ" : "Date" ?></th>
                        <th><?= $isArabic ? "البائع" : "Vendeur" ?></th>
                        <th><?= $isArabic ? "المنتج" : "Produit" ?></th>
                        <th><?= $isArabic ? "الباركود" : "Code-barres" ?></th>
                        <th><?= $isArabic ? "اللون" : "Couleur" ?></th>
                        <th><?= $isArabic ? "المقاس" : "Taille" ?></th>
                        <th><?= $isArabic ? "المباعة" : "Vendue" ?></th>
                        <th><?= $isArabic ? "المرتجعة" : "Retournée" ?></th>
                        <th><?= $isArabic ? "المتبقية" : "Restante" ?></th>
                        <th><?= $isArabic ? "ثمن البيع" : "Prix vente" ?></th>
                        <th><?= $isArabic ? "تكلفة الشراء" : "Coût achat" ?></th>
                        <th><?= $isArabic ? "الربح الخام" : "Bénéfice brut" ?></th>
                        <th>Sayyar</th>
                        <th><?= $isArabic ? "الربح الصافي" : "Bénéfice net" ?></th>

                    </tr>

                </thead>

                <tbody>

                <?php if (empty($details)): ?>

                    <tr>
                        <td colspan="15" class="empty-state">
                            <?= $isArabic
                                ? "لا توجد تفاصيل أرباح مطابقة."
                                : "Aucun détail de bénéfice trouvé."
                            ?>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($details as $item): ?>

                        <tr>

                            <td>
                                #<?= (int)$item["sale_id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(profitDate($item["created_at"]), ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $item["full_name"] ?? ($isArabic ? "غير معروف" : "Inconnu"),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars($item["product_name"], ENT_QUOTES, 'UTF-8') ?>
                                </strong>

                                <?php if (!empty($item["brand"])): ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($item["brand"], ENT_QUOTES, 'UTF-8') ?>
                                    </small>
                                <?php endif; ?>

                            </td>

                            <td>
                                <?= htmlspecialchars($item["barcode"] ?? "-", ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item["color"] ?? "-", ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item["size"] ?? "-", ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= (int)$item["sold_quantity"] ?>
                            </td>

                            <td class="text-danger">
                                <?= (int)$item["returned_quantity"] ?>
                            </td>

                            <td>
                                <?= (int)$item["remaining_quantity"] ?>
                            </td>

                            <td>
                                <?= profitMoney($item["unit_price"]) ?>
                            </td>

                            <td>
                                <?= profitMoney($item["unit_cost"]) ?>
                            </td>

                            <td>
                                <?= profitMoney($item["gross_profit"]) ?>
                            </td>

                            <td class="text-danger">
                                <?= profitMoney($item["sayyar"]) ?>
                            </td>

                            <td class="profit-value">
                                <?= profitMoney($item["net_profit"]) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="text-muted small">
            <?= $isArabic
                ? "عدد النتائج: " . count($details)
                : "Nombre de résultats : " . count($details)
            ?>
        </div>

    </div>

</div>

</body>
</html>
