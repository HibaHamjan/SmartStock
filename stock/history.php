<?php
require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

require_once __DIR__ . "/../includes/languages.php";

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

date_default_timezone_set("UTC");

$moroccoTimezone = new DateTimeZone("Africa/Casablanca");
$utcTimezone = new DateTimeZone("UTC");

/* =========================================================
   1. FONCTIONS
========================================================= */

function stockEscape($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function stockDateToUtc(string $date, bool $endOfDay = false): ?string
{
    if ($date === "") {
        return null;
    }

    $dateObject = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $date,
        new DateTimeZone("Africa/Casablanca")
    );

    if (!$dateObject || $dateObject->format("Y-m-d") !== $date) {
        return null;
    }

    if ($endOfDay) {
        $dateObject = $dateObject->modify("+1 day");
    }

    return $dateObject
        ->setTimezone(new DateTimeZone("UTC"))
        ->format("Y-m-d H:i:s");
}

function stockFormatDate($date): string
{
    if (empty($date)) {
        return "-";
    }

    try {
        return (new DateTimeImmutable(
            $date,
            new DateTimeZone("UTC")
        ))
            ->setTimezone(new DateTimeZone("Africa/Casablanca"))
            ->format("d/m/Y H:i");
    } catch (Throwable $e) {
        return "-";
    }
}

/* =========================================================
   2. TRADUCTIONS
========================================================= */

$text = [
    "fr" => [
        "title" => "Historique du stock",
        "subtitle" => "Suivez toutes les entrées et sorties du stock.",
        "search" => "Rechercher un produit",
        "search_placeholder" => "Nom, marque, barcode ou SKU",
        "type" => "Type de mouvement",
        "all_types" => "Tous les mouvements",
        "purchase" => "Achat / Entrée",
        "sale" => "Vente / Sortie",
        "adjustment" => "Ajustement",
        "from" => "Date de début",
        "to" => "Date de fin",
        "filter" => "Filtrer",
        "reset" => "Réinitialiser",
        "results" => "Mouvements enregistrés",
        "operation" => "opérations",
        "id" => "#",
        "product" => "Produit",
        "variant" => "Variante",
        "movement" => "Mouvement",
        "quantity" => "Quantité",
        "user" => "Utilisateur",
        "note" => "Note",
        "date" => "Date",
        "no_results" => "Aucun mouvement trouvé",
        "no_results_text" => "Aucune opération ne correspond à vos filtres.",
        "unknown" => "Non renseigné",
        "undefined" => "Non défini",
        "previous" => "Précédent",
        "next" => "Suivant",
        "page" => "Page",
        "of" => "sur",
        "sales_history" => "Historique des ventes",
        "dashboard" => "Tableau de bord",
        "barcode" => "Barcode",
        "sku" => "SKU",
        "color" => "Couleur",
        "size" => "Taille",
        "invalid_dates" => "La date de début ne peut pas être après la date de fin."
    ],

    "ar" => [
        "title" => "سجل المخزون",
        "subtitle" => "تتبع جميع عمليات إدخال وإخراج المخزون.",
        "search" => "البحث عن منتج",
        "search_placeholder" => "الاسم، العلامة التجارية، الباركود أو SKU",
        "type" => "نوع الحركة",
        "all_types" => "جميع الحركات",
        "purchase" => "شراء / إدخال",
        "sale" => "بيع / إخراج",
        "adjustment" => "تعديل",
        "from" => "من تاريخ",
        "to" => "إلى تاريخ",
        "filter" => "تصفية",
        "reset" => "إعادة ضبط",
        "results" => "حركات المخزون المسجلة",
        "operation" => "عملية",
        "id" => "#",
        "product" => "المنتج",
        "variant" => "النوع / النسخة",
        "movement" => "الحركة",
        "quantity" => "الكمية",
        "user" => "المستخدم",
        "note" => "ملاحظة",
        "date" => "التاريخ",
        "no_results" => "لم يتم العثور على أي حركة",
        "no_results_text" => "لا توجد أي عملية تطابق عوامل التصفية.",
        "unknown" => "غير محدد",
        "undefined" => "غير معروف",
        "previous" => "السابق",
        "next" => "التالي",
        "page" => "الصفحة",
        "of" => "من",
        "sales_history" => "سجل المبيعات",
        "dashboard" => "لوحة التحكم",
        "barcode" => "الباركود",
        "sku" => "SKU",
        "color" => "اللون",
        "size" => "المقاس",
        "invalid_dates" => "تاريخ البداية لا يمكن أن يكون بعد تاريخ النهاية."
    ]
];

$tr = $text[$isArabic ? "ar" : "fr"];

/* =========================================================
   3. FILTRES
========================================================= */

$type = trim($_GET["type"] ?? "");
$q = trim($_GET["q"] ?? "");

$allowedTypes = ["purchase", "sale", "adjustment"];

if (!in_array($type, $allowedTypes, true)) {
    $type = "";
}

$fromDate = trim($_GET["from"] ?? "");
$toDate = trim($_GET["to"] ?? "");

$fromUtc = stockDateToUtc($fromDate);
$toUtc = stockDateToUtc($toDate, true);

if ($fromDate !== "" && $fromUtc === null) {
    $fromDate = "";
}

if ($toDate !== "" && $toUtc === null) {
    $toDate = "";
}

/* Vérifier que la date de début ne dépasse pas la date de fin. */
if (
    $fromDate !== "" &&
    $toDate !== "" &&
    $fromDate > $toDate
) {
    $fromDate = "";
    $toDate = "";
    $fromUtc = null;
    $toUtc = null;

    $dateError = true;
} else {
    $dateError = false;
}

/* =========================================================
   4. CONSTRUCTION DES CONDITIONS SQL
========================================================= */

$where = ["1=1"];
$params = [];

if ($type !== "") {
    $where[] = "sm.movement_type = :type";
    $params[":type"] = $type;
}

if ($q !== "") {
    $where[] = "
        (
            p.name LIKE :search_name
            OR p.brand LIKE :search_brand
            OR pv.barcode LIKE :search_barcode
            OR pv.sku LIKE :search_sku
        )
    ";

    $like = "%" . $q . "%";

    $params[":search_name"] = $like;
    $params[":search_brand"] = $like;
    $params[":search_barcode"] = $like;
    $params[":search_sku"] = $like;
}

if ($fromUtc !== null) {
    $where[] = "sm.created_at >= :from_date";
    $params[":from_date"] = $fromUtc;
}

if ($toUtc !== null) {
    $where[] = "sm.created_at < :to_date";
    $params[":to_date"] = $toUtc;
}

$whereSql = implode(" AND ", $where);

/* =========================================================
   5. PAGINATION ET TOTAL
========================================================= */

$perPage = 30;

$countSql = "
    SELECT COUNT(*)
    FROM stock_movements sm
    INNER JOIN product_variants pv ON pv.id = sm.variant_id
    INNER JOIN products p ON p.id = pv.product_id
    LEFT JOIN users u ON u.id = sm.user_id
    WHERE $whereSql
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);

$totalMovements = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalMovements / $perPage));

$page = max(1, (int)($_GET["page"] ?? 1));
$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

/* =========================================================
   6. RÉCUPÉRER LES MOUVEMENTS
========================================================= */

$sql = "
    SELECT
        sm.id,
        sm.movement_type,
        sm.quantity_change,
        sm.note,
        sm.created_at,

        p.name AS product_name,
        p.brand,
        p.image_url AS product_image,

        pv.color,
        pv.size,
        pv.barcode,
        pv.sku,

        u.full_name

    FROM stock_movements sm

    INNER JOIN product_variants pv
        ON pv.id = sm.variant_id

    INNER JOIN products p
        ON p.id = pv.product_id

    LEFT JOIN users u
        ON u.id = sm.user_id

    WHERE $whereSql

    ORDER BY sm.created_at DESC, sm.id DESC

    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(":limit", $perPage, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);

$stmt->execute();

$movements = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   7. LIBELLÉS DES MOUVEMENTS
========================================================= */

$movementLabels = [
    "purchase" => $tr["purchase"],
    "sale" => $tr["sale"],
    "adjustment" => $tr["adjustment"]
];

?>

<!DOCTYPE html>
<html lang="<?= $isArabic ? "ar" : "fr" ?>" dir="<?= $dir ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= stockEscape($tr["title"]) ?> - SmartStock</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>
        :root {
            --primary: #6c63ff;
            --primary-light: #f0efff;
            --background: #f8f9fc;
            --text: #292d32;
        }

        body {
            background: var(--background);
            color: var(--text);
            font-family: Arial, sans-serif;
            margin: 0;
            direction: <?= $dir ?>;
        }

        .stock-page {
            width: 100%;
            min-width: 0;
            padding: 30px;
        }

        .stock-container {
            max-width: 1500px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-title {
            font-size: 26px;
            font-weight: 750;
            margin-bottom: 7px;
        }

        .page-title i {
            color: var(--primary);
        }

        .page-subtitle {
            color: #85858f;
            margin: 0;
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .btn-purple {
            background: var(--primary);
            color: #fff;
            border: 1px solid var(--primary);
        }

        .btn-purple:hover {
            background: #574fe0;
            border-color: #574fe0;
            color: #fff;
        }

        .filter-card,
        .history-card {
            background: #fff;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, .045);
            margin-bottom: 22px;
        }

        .filter-title {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .form-control,
        .form-select {
            min-height: 43px;
            border-radius: 9px;
            border-color: #e3e3ec;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(108, 99, 255, .13);
        }

        .history-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .history-heading h5 {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }

        .total-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }

        .table-responsive {
            border-radius: 10px;
        }

        .table {
            vertical-align: middle;
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--primary-light);
            color: #555;
            font-size: 13px;
            white-space: nowrap;
            padding: 14px;
            border-bottom: 0;
        }

        .table tbody td {
            padding: 13px;
            font-size: 14px;
        }

        .quantity-positive {
            color: #198754;
            font-weight: 800;
        }

        .quantity-negative {
            color: #dc3545;
            font-weight: 800;
        }

        .movement-badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-purchase {
            background: #d1e7dd;
            color: #0f5132;
        }

        .badge-sale {
            background: #f8d7da;
            color: #842029;
        }

        .badge-adjustment {
            background: #fff3cd;
            color: #664d03;
        }

        .product-name {
            font-weight: 700;
        }

        .product-meta {
            color: #888;
            font-size: 12px;
            margin-top: 4px;
        }

        /* Image du produit */
        .stock-product-image {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #eee;
            display: block;
            margin-bottom: 7px;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: #777;
        }

        .empty-state i {
            font-size: 43px;
            color: #c5c1ff;
            margin-bottom: 15px;
        }

        .empty-state h5 {
            font-weight: 700;
            color: #555;
        }

        .pagination .page-link {
            color: var(--primary);
        }

        .pagination .active .page-link {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .pagination {
            margin-bottom: 0;
        }

        .date-cell {
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .stock-page {
                padding: 20px 13px;
            }

            .filter-card,
            .history-card {
                padding: 16px;
            }

            .page-title {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>

<?php
/*
 * Sidebar commune SmartStock.
 * Elle remplace complètement l'ancien menu de cette page.
 */
require_once __DIR__ . "/../includes/sidebar.php";
?>

<div class="ss-with-sidebar">

    <main class="stock-page">

        <div class="stock-container">

            <!-- EN-TÊTE -->

            <div class="page-header">

                <div>
                    <h1 class="page-title">
                        <i class="fa-solid fa-warehouse"></i>
                        <?= stockEscape($tr["title"]) ?>
                    </h1>

                    <p class="page-subtitle">
                        <?= stockEscape($tr["subtitle"]) ?>
                    </p>
                </div>

                <div class="header-actions">

                    <a href="../vendeur/history.php" class="btn btn-outline-primary">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                        <?= stockEscape($tr["sales_history"]) ?>
                    </a>

                    <a href="../admin/index.php" class="btn btn-purple">
                        <i class="fa-solid fa-gauge-high"></i>
                        <?= stockEscape($tr["dashboard"]) ?>
                    </a>

                </div>

            </div>

            <!-- FILTRES -->

            <section class="filter-card">

                <h2 class="filter-title">
                    <i class="fa-solid fa-filter" style="color:#6c63ff;"></i>
                    <?= stockEscape($tr["filter"]) ?>
                </h2>

                <?php if ($dateError): ?>
                    <div class="alert alert-warning">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <?= stockEscape($tr["invalid_dates"]) ?>
                    </div>
                <?php endif; ?>

                <form method="GET" action="history.php">

                    <div class="row g-3">

                        <div class="col-lg-4 col-md-6">

                            <label for="q" class="form-label">
                                <?= stockEscape($tr["search"]) ?>
                            </label>

                            <input
                                type="search"
                                name="q"
                                id="q"
                                class="form-control"
                                placeholder="<?= stockEscape($tr["search_placeholder"]) ?>"
                                value="<?= stockEscape($q) ?>"
                            >

                        </div>

                        <div class="col-lg-2 col-md-6">

                            <label for="type" class="form-label">
                                <?= stockEscape($tr["type"]) ?>
                            </label>

                            <select name="type" id="type" class="form-select">

                                <option value="">
                                    <?= stockEscape($tr["all_types"]) ?>
                                </option>

                                <option value="purchase" <?= $type === "purchase" ? "selected" : "" ?>>
                                    <?= stockEscape($tr["purchase"]) ?>
                                </option>

                                <option value="sale" <?= $type === "sale" ? "selected" : "" ?>>
                                    <?= stockEscape($tr["sale"]) ?>
                                </option>

                                <option value="adjustment" <?= $type === "adjustment" ? "selected" : "" ?>>
                                    <?= stockEscape($tr["adjustment"]) ?>
                                </option>

                            </select>

                        </div>

                        <div class="col-lg-2 col-md-6">

                            <label for="from" class="form-label">
                                <?= stockEscape($tr["from"]) ?>
                            </label>

                            <input
                                type="date"
                                name="from"
                                id="from"
                                class="form-control"
                                value="<?= stockEscape($fromDate) ?>"
                            >

                        </div>

                        <div class="col-lg-2 col-md-6">

                            <label for="to" class="form-label">
                                <?= stockEscape($tr["to"]) ?>
                            </label>

                            <input
                                type="date"
                                name="to"
                                id="to"
                                class="form-control"
                                value="<?= stockEscape($toDate) ?>"
                            >

                        </div>

                        <div class="col-lg-2 col-md-12 d-flex align-items-end gap-2">

                            <button type="submit" class="btn btn-purple flex-grow-1">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <?= stockEscape($tr["filter"]) ?>
                            </button>

                            <a
                                href="history.php"
                                class="btn btn-outline-secondary"
                                title="<?= stockEscape($tr["reset"]) ?>"
                            >
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>

                        </div>

                    </div>

                </form>

            </section>

            <!-- RÉSULTATS -->

            <section class="history-card">

                <div class="history-heading">

                    <h5>
                        <i class="fa-solid fa-list" style="color:#6c63ff;"></i>
                        <?= stockEscape($tr["results"]) ?>
                    </h5>

                    <span class="total-badge">
                        <?= number_format($totalMovements, 0, ",", " ") ?>
                        <?= stockEscape($tr["operation"]) ?>
                    </span>

                </div>

                <?php if (empty($movements)): ?>

                    <div class="empty-state">

                        <i class="fa-solid fa-box-open"></i>

                        <h5>
                            <?= stockEscape($tr["no_results"]) ?>
                        </h5>

                        <p class="mb-0">
                            <?= stockEscape($tr["no_results_text"]) ?>
                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover">

                            <thead>
                                <tr>
                                    <th><?= stockEscape($tr["id"]) ?></th>
                                    <th><?= stockEscape($tr["product"]) ?></th>
                                    <th><?= stockEscape($tr["variant"]) ?></th>
                                    <th><?= stockEscape($tr["movement"]) ?></th>
                                    <th><?= stockEscape($tr["quantity"]) ?></th>
                                    <th><?= stockEscape($tr["user"]) ?></th>
                                    <th><?= stockEscape($tr["note"]) ?></th>
                                    <th><?= stockEscape($tr["date"]) ?></th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($movements as $movement): ?>

                                <?php
                                $movementType = $movement["movement_type"];

                                $label = $movementLabels[$movementType]
                                    ?? $tr["undefined"];

                                $badgeClass = match ($movementType) {
                                    "purchase" => "badge-purchase",
                                    "sale" => "badge-sale",
                                    default => "badge-adjustment"
                                };

                                $quantity = (int)$movement["quantity_change"];

                                $quantityClass = $quantity >= 0
                                    ? "quantity-positive"
                                    : "quantity-negative";

                                $variantParts = [];

                                if (!empty($movement["color"])) {
                                    $variantParts[] = $tr["color"] . ": " . $movement["color"];
                                }

                                if (!empty($movement["size"])) {
                                    $variantParts[] = $tr["size"] . ": " . $movement["size"];
                                }

                                $productImage = trim((string)($movement["product_image"] ?? ""));
                                ?>

                                <tr>

                                    <td>
                                        <?= (int)$movement["id"] ?>
                                    </td>

                                    <td>

                                        <?php if ($productImage !== ""): ?>
                                            <img
                                                src="<?= stockEscape($productImage) ?>"
                                                alt="<?= stockEscape($movement["product_name"]) ?>"
                                                class="stock-product-image"
                                                loading="lazy"
                                                onerror="this.remove();"
                                            >
                                        <?php endif; ?>

                                        <div class="product-name">
                                            <?= stockEscape($movement["product_name"]) ?>
                                        </div>

                                        <?php if (!empty($movement["brand"])): ?>
                                            <div class="product-meta">
                                                <?= stockEscape($movement["brand"]) ?>
                                            </div>
                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?= stockEscape(
                                            implode(" | ", $variantParts) ?: "-"
                                        ) ?>

                                        <?php if (!empty($movement["barcode"])): ?>
                                            <div class="product-meta">
                                                <?= stockEscape($tr["barcode"]) ?>:
                                                <?= stockEscape($movement["barcode"]) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($movement["sku"])): ?>
                                            <div class="product-meta">
                                                <?= stockEscape($tr["sku"]) ?>:
                                                <?= stockEscape($movement["sku"]) ?>
                                            </div>
                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <span class="movement-badge <?= $badgeClass ?>">
                                            <?= stockEscape($label) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="<?= $quantityClass ?>">
                                            <?= $quantity > 0 ? "+" : "" ?><?= $quantity ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= stockEscape(
                                            $movement["full_name"] ?: $tr["unknown"]
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= stockEscape($movement["note"] ?: "-") ?>
                                    </td>

                                    <td class="date-cell">
                                        <?= stockEscape(stockFormatDate($movement["created_at"])) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- PAGINATION -->

                    <?php if ($totalPages > 1): ?>

                        <nav class="mt-4" aria-label="Pagination">

                            <ul class="pagination justify-content-center flex-wrap">

                                <?php if ($page > 1): ?>

                                    <li class="page-item">
                                        <a
                                            class="page-link"
                                            href="?<?= stockEscape(http_build_query(array_merge($_GET, ["page" => $page - 1]))) ?>"
                                        >
                                            <i class="fa-solid fa-chevron-<?= $isArabic ? "right" : "left" ?>"></i>
                                            <?= stockEscape($tr["previous"]) ?>
                                        </a>
                                    </li>

                                <?php endif; ?>

                                <li class="page-item active">
                                    <span class="page-link">
                                        <?= stockEscape($tr["page"]) ?>
                                        <?= $page ?>
                                        <?= stockEscape($tr["of"]) ?>
                                        <?= $totalPages ?>
                                    </span>
                                </li>

                                <?php if ($page < $totalPages): ?>

                                    <li class="page-item">
                                        <a
                                            class="page-link"
                                            href="?<?= stockEscape(http_build_query(array_merge($_GET, ["page" => $page + 1]))) ?>"
                                        >
                                            <?= stockEscape($tr["next"]) ?>
                                            <i class="fa-solid fa-chevron-<?= $isArabic ? "left" : "right" ?>"></i>
                                        </a>
                                    </li>

                                <?php endif; ?>

                            </ul>

                        </nav>

                    <?php endif; ?>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
