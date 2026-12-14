
<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");

// =====================================
// TIMEZONE: MOROCCO UTC+0
// =====================================

date_default_timezone_set("UTC");

$utcTimezone = new DateTimeZone("UTC");

$todayStart = new DateTimeImmutable(
    "today",
    $utcTimezone
);

$tomorrowStart = $todayStart->modify("+1 day");

$todayStartUtc = $todayStart->format("Y-m-d H:i:s");
$tomorrowStartUtc = $tomorrowStart->format("Y-m-d H:i:s");

$todayDate = $todayStart->format("d/m/Y");


// =====================================
// SEARCH AND FILTERS
// =====================================

$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";

if (!in_array($status, ["", "completed", "cancelled"], true)) {
    $status = "";
}


// =====================================
// SQL CONDITIONS
// =====================================

$where = [
    "s.created_at >= :today_start",
    "s.created_at < :tomorrow_start"
];

$params = [
    "today_start" => $todayStartUtc,
    "tomorrow_start" => $tomorrowStartUtc
];


// البحث برقم البيع أو اسم البائع
if ($search !== "") {

    $where[] = "(
        CAST(s.id AS CHAR) LIKE :search_id
        OR u.full_name LIKE :search_name
    )";

    $searchValue = "%" . $search . "%";

    $params["search_id"] = $searchValue;
    $params["search_name"] = $searchValue;
}


// التصفية حسب الحالة
if ($status !== "") {

    $where[] = "s.status = :status";

    $params["status"] = $status;
}

$whereSQL = implode(" AND ", $where);


// =====================================
// TODAY STATISTICS
// =====================================

$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_operations,

        COALESCE(
            SUM(
                CASE
                    WHEN status = 'completed' THEN total
                    ELSE 0
                END
            ),
            0
        ) AS completed_total,

        COALESCE(
            SUM(
                CASE
                    WHEN status = 'completed' THEN 1
                    ELSE 0
                END
            ),
            0
        ) AS completed_count,

        COALESCE(
            SUM(
                CASE
                    WHEN status = 'cancelled' THEN 1
                    ELSE 0
                END
            ),
            0
        ) AS cancelled_count

     FROM sales

     WHERE created_at >= ?
       AND created_at < ?"
);

$statsStmt->execute([
    $todayStartUtc,
    $tomorrowStartUtc
]);

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);


// =====================================
// SALES LIST
// =====================================

$sql = "
    SELECT
        s.id,
        s.user_id,
        s.total,
        s.status,
        s.created_at,
        u.full_name

    FROM sales s

    LEFT JOIN users u
        ON u.id = s.user_id

    WHERE $whereSQL

    ORDER BY s.created_at DESC, s.id DESC
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {

    $stmt->bindValue(
        ":" . $key,
        $value,
        PDO::PARAM_STR
    );

}

$stmt->execute();

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================
// FORMATTERS
// =====================================

function moneyFormat($amount): string
{
    return number_format(
        (float)$amount,
        2,
        ",",
        " "
    ) . " DH";
}


function salesDateTime($value): string
{
    if (empty($value)) {
        return "-";
    }

    try {

        $date = new DateTimeImmutable(
            $value,
            new DateTimeZone("UTC")
        );

        return $date->format("H:i");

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

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $isArabic ? "مبيعات اليوم" : "Ventes du jour" ?>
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
            max-width: 1200px;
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
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-box {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
            border: 1px solid #eee;
        }

        .stat-box h6 {
            color: #777;
            margin-bottom: 12px;
        }

        .stat-box .value {
            font-size: 25px;
            font-weight: 700;
            color: #6c63ff;
        }

        .content-box {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 14px rgba(0,0,0,.05);
        }

        .search-input,
        .filter-select {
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

        .empty-state {
            text-align: center;
            padding: 35px 10px;
            color: #888;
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

    <!-- HEADER -->

    <div class="page-header">

        <div>

            <h2>
                <?= $isArabic ? "مبيعات اليوم" : "Ventes du jour" ?>
            </h2>

            <p class="text-muted mb-0">
                <?= htmlspecialchars($todayDate, ENT_QUOTES, "UTF-8") ?>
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
                <?= $isArabic
                    ? "مجموع المبيعات الناجحة"
                    : "Total des ventes réussies"
                ?>
            </h6>

            <div class="value">
                <?= moneyFormat($stats["completed_total"] ?? 0) ?>
            </div>

        </div>


        <div class="stat-box">

            <h6>
                <?= $isArabic
                    ? "عدد عمليات البيع الناجحة"
                    : "Ventes réussies"
                ?>
            </h6>

            <div class="value">
                <?= (int)($stats["completed_count"] ?? 0) ?>
            </div>

        </div>


        <div class="stat-box">

            <h6>
                <?= $isArabic
                    ? "العمليات الملغاة"
                    : "Ventes annulées"
                ?>
            </h6>

            <div class="value">
                <?= (int)($stats["cancelled_count"] ?? 0) ?>
            </div>

        </div>


        <div class="stat-box">

            <h6>
                <?= $isArabic
                    ? "مجموع العمليات"
                    : "Total des opérations"
                ?>
            </h6>

            <div class="value">
                <?= (int)($stats["total_operations"] ?? 0) ?>
            </div>

        </div>

    </div>


    <!-- FILTERS AND SALES TABLE -->

    <div class="content-box">

        <form method="GET" class="row g-3 mb-4">

            <div class="col-md-6">

                <input
                    type="text"
                    name="search"
                    class="form-control search-input"
                    placeholder="<?= $isArabic
                        ? "البحث برقم البيع أو اسم البائع..."
                        : "Rechercher par ID ou vendeur..."
                    ?>"
                    value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>"
                >

            </div>


            <div class="col-md-3">

                <select
                    name="status"
                    class="form-select filter-select"
                >

                    <option value="">

                        <?= $isArabic
                            ? "جميع الحالات"
                            : "Tous les statuts"
                        ?>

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


            <div class="col-md-3 d-flex gap-2">

                <button
                    type="submit"
                    class="btn btn-primary flex-fill"
                >

                    <?= $isArabic ? "بحث" : "Filtrer" ?>

                </button>

                <a
                    href="today_sales.php"
                    class="btn btn-outline-secondary"
                >

                    <?= $isArabic ? "إعادة" : "Réinitialiser" ?>

                </a>

            </div>

        </form>


        <!-- SALES TABLE -->

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>

                        <th>
                            <?= $isArabic ? "رقم البيع" : "N° vente" ?>
                        </th>

                        <th>
                            <?= $isArabic ? "البائع" : "Vendeur" ?>
                        </th>

                        <th>
                            <?= $isArabic ? "الوقت" : "Heure" ?>
                        </th>

                        <th>
                            <?= $isArabic ? "المجموع" : "Total" ?>
                        </th>

                        <th>
                            <?= $isArabic ? "الحالة" : "Statut" ?>
                        </th>

                    </tr>

                </thead>


                <tbody>

                <?php if (empty($sales)): ?>

                    <tr>

                        <td colspan="5" class="empty-state">

                            <?= $isArabic
                                ? "لا توجد مبيعات مطابقة."
                                : "Aucune vente trouvée."
                            ?>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($sales as $sale): ?>

                        <tr>

                            <td>
                                #<?= (int)$sale["id"] ?>
                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $sale["full_name"] ?? (
                                        $isArabic ? "غير معروف" : "Inconnu"
                                    ),
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </td>


                            <td>
                                <?= salesDateTime($sale["created_at"]) ?>
                            </td>


                            <td>
                                <strong>
                                    <?= moneyFormat($sale["total"]) ?>
                                </strong>
                            </td>


                            <td>

                                <?php if ($sale["status"] === "completed"): ?>

                                    <span class="status completed">

                                        <?= $isArabic
                                            ? "ناجحة"
                                            : "Terminée"
                                        ?>

                                    </span>

                                <?php else: ?>

                                    <span class="status cancelled">

                                        <?= $isArabic
                                            ? "ملغاة"
                                            : "Annulée"
                                        ?>

                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>


        <div class="text-muted small mt-3">

            <?= $isArabic
                ? "عدد النتائج: " . count($sales)
                : "Nombre de résultats : " . count($sales)
            ?>

        </div>

    </div>

</div>

</body>
</html>
