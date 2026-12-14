
<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");

/*
|--------------------------------------------------------------------------
| TIMEZONE
|--------------------------------------------------------------------------
| المغرب حالياً UTC+0.
| MySQL PDO session و PHP خاصهم يبقاو متوافقين مع UTC.
*/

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
| BUILD CONDITIONS
|--------------------------------------------------------------------------
*/

$where = [
    "s.status = 'completed'",
    "sd.unit_cost IS NOT NULL"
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
| created_at هو TIMESTAMP.
| PDO MySQL session مضبوط على UTC.
|
| from = بداية اليوم المختار.
| to   = بداية اليوم الموالي (exclusive).
|--------------------------------------------------------------------------
*/

if ($fromDate !== "") {

    $fromLocal = new DateTimeImmutable(
        $fromDate . " 00:00:00",
        $utcTimezone
    );

    $fromUtc = $fromLocal->format("Y-m-d H:i:s");

    $where[] = "s.created_at >= :from_date";

    $params["from_date"] = $fromUtc;
}

if ($toDate !== "") {

    $toLocal = new DateTimeImmutable(
        $toDate . " 00:00:00",
        $utcTimezone
    );

    $nextDay = $toLocal->modify("+1 day");

    $toUtc = $nextDay->format("Y-m-d H:i:s");

    $where[] = "s.created_at < :to_date";

    $params["to_date"] = $toUtc;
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
            SUM((sd.unit_price - sd.unit_cost) * sd.quantity),
            0
        ) AS total_profit,

        COALESCE(SUM(sd.quantity), 0) AS total_quantity,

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

        sd.quantity,
        sd.unit_price,
        sd.unit_cost,

        (sd.unit_price - sd.unit_cost) * sd.quantity AS profit

    FROM sale_details sd

    INNER JOIN sales s
        ON s.id = sd.sale_id

    INNER JOIN product_variants pv
        ON pv.id = sd.variant_id

    INNER JOIN products p
        ON p.id = pv.product_id

    LEFT JOIN users u
        ON u.id = s.user_id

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
            max-width: 1350px;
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
            color: #198754;
            font-size: 24px;
            font-weight: 700;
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
                    ? "تتبع الأرباح المحققة من المبيعات"
                    : "Suivi des bénéfices réalisés sur les ventes"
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
                <?= $isArabic ? "إجمالي الأرباح" : "Bénéfice total" ?>
            </h6>

            <div class="value">
                <?= profitMoney($stats["total_profit"] ?? 0) ?>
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
                <?= $isArabic ? "المنتجات المباعة" : "Quantité vendue" ?>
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

            <?= $isArabic
                ? "(ثمن البيع - تكلفة الشراء) × الكمية. يتم احتساب الأرباح فقط عندما تكون تكلفة الشراء مسجلة."
                : "(Prix de vente - coût d'achat) × quantité. Seules les lignes avec un coût d'achat enregistré sont prises en compte."
            ?>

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

                        <th><?= $isArabic ? "الكمية" : "Quantité" ?></th>

                        <th><?= $isArabic ? "ثمن البيع" : "Prix vente" ?></th>

                        <th><?= $isArabic ? "تكلفة الشراء" : "Coût achat" ?></th>

                        <th><?= $isArabic ? "الربح" : "Bénéfice" ?></th>

                    </tr>

                </thead>

                <tbody>

                <?php if (empty($details)): ?>

                    <tr>

                        <td colspan="11" class="empty-state">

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
                                <?= htmlspecialchars(profitDate($item["created_at"])) ?>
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
                                <?= (int)$item["quantity"] ?>
                            </td>

                            <td>
                                <?= profitMoney($item["unit_price"]) ?>
                            </td>

                            <td>
                                <?= profitMoney($item["unit_cost"]) ?>
                            </td>

                            <td class="profit-value">
                                <?= profitMoney($item["profit"]) ?>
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
