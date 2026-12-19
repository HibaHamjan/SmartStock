<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

// =====================================
// إعداد اللغة والاتجاه
// =====================================

$isArabic = ($lang === "ar");
$direction = $isArabic ? "rtl" : "ltr";

// =====================================
// الترجمات
// =====================================

$text = [
    "fr" => [
        "title" => "Stock faible",
        "subtitle" => "Consultez les variantes dont le stock atteint ou dépasse le seuil minimum.",
        "back" => "Retour au tableau de bord",
        "search" => "Recherche",
        "search_placeholder" => "Nom, marque, code-barres ou SKU...",
        "category" => "Catégorie",
        "all_categories" => "Toutes les catégories",
        "brand" => "Marque",
        "all_brands" => "Toutes les marques",
        "color" => "Couleur",
        "all_colors" => "Toutes les couleurs",
        "size" => "Taille",
        "all_sizes" => "Toutes les tailles",
        "status" => "État",
        "all_status" => "Tous les états",
        "low" => "Stock faible",
        "out" => "Rupture de stock",
        "filter" => "Filtrer",
        "reset" => "Réinitialiser",
        "product" => "Produit",
        "barcode" => "Code-barres",
        "sku" => "SKU",
        "quantity" => "Quantité actuelle",
        "minimum" => "Seuil minimum",
        "sale_price" => "Prix de vente",
        "total_variants" => "Variantes concernées",
        "total_quantity" => "Quantité restante",
        "no_products" => "Aucune variante trouvée.",
        "dh" => "DH",
        "unknown" => "Non renseigné",
        "low_badge" => "Stock faible",
        "out_badge" => "Épuisé"
    ],

    "ar" => [
        "title" => "المخزون المنخفض",
        "subtitle" => "النسخ التي وصلت كميتها إلى الحد الأدنى أو أقل منه.",
        "back" => "العودة إلى لوحة التحكم",
        "search" => "البحث",
        "search_placeholder" => "اسم المنتج أو الماركة أو الباركود أو SKU...",
        "category" => "التصنيف",
        "all_categories" => "جميع التصنيفات",
        "brand" => "الماركة",
        "all_brands" => "جميع الماركات",
        "color" => "اللون",
        "all_colors" => "جميع الألوان",
        "size" => "المقاس",
        "all_sizes" => "جميع المقاسات",
        "status" => "الحالة",
        "all_status" => "جميع الحالات",
        "low" => "مخزون منخفض",
        "out" => "نفدت الكمية",
        "filter" => "تصفية",
        "reset" => "إعادة ضبط",
        "product" => "المنتج",
        "barcode" => "الباركود",
        "sku" => "SKU",
        "quantity" => "الكمية الحالية",
        "minimum" => "الحد الأدنى",
        "sale_price" => "ثمن البيع",
        "total_variants" => "النسخ المعنية",
        "total_quantity" => "الكمية المتبقية",
        "no_products" => "لا توجد نسخ مطابقة.",
        "dh" => "درهم",
        "unknown" => "غير محدد",
        "low_badge" => "مخزون منخفض",
        "out_badge" => "نفدت الكمية"
    ]
];

$tr = $text[$lang] ?? $text["fr"];

// =====================================
// حماية النصوص
// =====================================

function escapeLowStock($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// =====================================
// قراءة الفلاتر بطريقة آمنة
// =====================================

function lowStockGetString(string $key): string
{
    $value = $_GET[$key] ?? "";

    if (!is_string($value)) {
        return "";
    }

    return trim($value);
}

$search = lowStockGetString("search");
$categoryFilter = lowStockGetString("category");
$brandFilter = lowStockGetString("brand");
$colorFilter = lowStockGetString("color");
$sizeFilter = lowStockGetString("size");
$statusFilter = lowStockGetString("status");

if (!ctype_digit($categoryFilter)) {
    $categoryFilter = "";
}

if (!in_array($statusFilter, ["low", "out"], true)) {
    $statusFilter = "";
}

// =====================================
// اختيارات الفلاتر
// =====================================

$categories = $pdo->query(
    "SELECT id, name
     FROM categories
     ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$brands = $pdo->query(
    "SELECT DISTINCT p.brand
     FROM products p
     INNER JOIN product_variants pv
        ON pv.product_id = p.id
     WHERE p.active = 1
       AND pv.active = 1
       AND p.brand IS NOT NULL
       AND TRIM(p.brand) <> ''
       AND pv.quantity <= pv.min_stock
     ORDER BY p.brand ASC"
)->fetchAll(PDO::FETCH_COLUMN);

$colors = $pdo->query(
    "SELECT DISTINCT pv.color
     FROM product_variants pv
     INNER JOIN products p
        ON p.id = pv.product_id
     WHERE pv.active = 1
       AND p.active = 1
       AND pv.quantity <= pv.min_stock
       AND pv.color IS NOT NULL
       AND TRIM(pv.color) <> ''
     ORDER BY pv.color ASC"
)->fetchAll(PDO::FETCH_COLUMN);

$sizes = $pdo->query(
    "SELECT DISTINCT pv.size
     FROM product_variants pv
     INNER JOIN products p
        ON p.id = pv.product_id
     WHERE pv.active = 1
       AND p.active = 1
       AND pv.quantity <= pv.min_stock
       AND pv.size IS NOT NULL
       AND TRIM(pv.size) <> ''
     ORDER BY pv.size ASC"
)->fetchAll(PDO::FETCH_COLUMN);

// =====================================
// شروط البحث
// =====================================

$where = [
    "p.active = 1",
    "pv.active = 1",
    "pv.quantity <= pv.min_stock"
];

$params = [];

if ($search !== "") {

    $where[] = "(
        p.name LIKE :search_name
        OR p.brand LIKE :search_brand
        OR pv.barcode LIKE :search_barcode
        OR pv.sku LIKE :search_sku
    )";

    $value = "%" . $search . "%";

    $params[":search_name"] = $value;
    $params[":search_brand"] = $value;
    $params[":search_barcode"] = $value;
    $params[":search_sku"] = $value;
}

if ($categoryFilter !== "") {
    $where[] = "p.category_id = :category_id";
    $params[":category_id"] = (int) $categoryFilter;
}

if ($brandFilter !== "") {
    $where[] = "p.brand = :brand";
    $params[":brand"] = $brandFilter;
}

if ($colorFilter !== "") {
    $where[] = "pv.color = :color";
    $params[":color"] = $colorFilter;
}

if ($sizeFilter !== "") {
    $where[] = "pv.size = :size";
    $params[":size"] = $sizeFilter;
}

if ($statusFilter === "low") {
    $where[] = "pv.quantity > 0";
}

if ($statusFilter === "out") {
    $where[] = "pv.quantity = 0";
}

$whereSQL = implode(" AND ", $where);

// =====================================
// الإحصائيات
// =====================================

$countQuery = $pdo->prepare(
    "SELECT COUNT(*)
     FROM product_variants pv
     INNER JOIN products p
        ON p.id = pv.product_id
     WHERE $whereSQL"
);

$countQuery->execute($params);

$totalVariants = (int) $countQuery->fetchColumn();

$quantityQuery = $pdo->prepare(
    "SELECT COALESCE(SUM(pv.quantity), 0)
     FROM product_variants pv
     INNER JOIN products p
        ON p.id = pv.product_id
     WHERE $whereSQL"
);

$quantityQuery->execute($params);

$totalQuantity = (int) $quantityQuery->fetchColumn();

// =====================================
// جلب تفاصيل المنتجات
// =====================================

$productsQuery = $pdo->prepare(
    "SELECT
        p.id AS product_id,
        p.name AS product_name,
        p.brand,
        c.name AS category_name,

        pv.id AS variant_id,
        pv.barcode,
        pv.sku,
        pv.color,
        pv.size,
        pv.quantity,
        pv.min_stock,
        pv.sale_price

     FROM product_variants pv

     INNER JOIN products p
        ON p.id = pv.product_id

     LEFT JOIN categories c
        ON c.id = p.category_id

     WHERE $whereSQL

     ORDER BY
        pv.quantity ASC,
        p.name ASC,
        pv.id ASC"
);

$productsQuery->execute($params);

$products = $productsQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="<?= escapeLowStock($lang) ?>" dir="<?= $direction ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        SmartStock | <?= escapeLowStock($tr["title"]) ?>
    </title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f8f9fa;
        }

        .page-container {
            max-width: 1350px;
            margin: 40px auto;
            padding: 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 27px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            margin: 0;
        }

        .back-button {
            display: inline-block;
            padding: 11px 17px;
            background: #6c63ff;
            color: white;
            border-radius: 9px;
            text-decoration: none;
        }

        .back-button:hover {
            background: #574ee8;
            color: white;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
        }

        .summary-card h3 {
            color: #777;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .summary-card .number {
            color: #6c63ff;
            font-size: 27px;
            font-weight: bold;
        }

        .filter-card,
        .table-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
            margin-bottom: 25px;
        }

        .filter-title,
        .table-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            align-items: end;
        }

        .filter-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .filter-field input,
        .filter-field select {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 9px;
            background: white;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        .filter-button,
        .reset-button {
            display: inline-block;
            border: none;
            border-radius: 9px;
            padding: 11px 17px;
            min-height: 44px;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
        }

        .filter-button {
            background: #6c63ff;
            color: white;
        }

        .filter-button:hover {
            background: #574ee8;
            color: white;
        }

        .reset-button {
            background: #eee;
            color: #555;
        }

        .reset-button:hover {
            background: #ddd;
            color: #333;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .products-table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        .products-table th {
            background: #f1f0ff;
            color: #5148d9;
            font-size: 13px;
            white-space: nowrap;
            padding: 14px 12px;
            text-align: start;
        }

        .products-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            vertical-align: middle;
        }

        .products-table tr:hover td {
            background: #fafaff;
        }

        .product-name {
            font-weight: bold;
            color: #333;
        }

        .category-badge {
            display: inline-block;
            padding: 5px 9px;
            background: #f1f0ff;
            color: #5148d9;
            border-radius: 7px;
        }

        .quantity-badge {
            display: inline-block;
            min-width: 35px;
            padding: 5px 9px;
            border-radius: 7px;
            background: #fff4df;
            color: #b7791f;
            font-weight: bold;
            text-align: center;
        }

        .quantity-zero {
            background: #fff0f0;
            color: #dc3545;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 7px;
            font-weight: bold;
            white-space: nowrap;
            background: #fff4df;
            color: #b7791f;
        }

        .status-out {
            background: #fff0f0;
            color: #dc3545;
        }

        .empty-state {
            text-align: center;
            padding: 45px 15px;
            color: #888;
        }

        .price {
            font-weight: bold;
            white-space: nowrap;
        }

        @media(max-width: 900px) {

            .filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        @media(max-width: 550px) {

            .filter-form {
                grid-template-columns: 1fr;
            }

            .page-container {
                margin: 15px auto;
                padding: 12px;
            }

            .page-header h1 {
                font-size: 22px;
            }

            .back-button {
                width: 100%;
                text-align: center;
            }

            .filter-actions {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }

        }

    </style>

</head>

<body>

<div class="page-container">

    <!-- HEADER -->

    <header class="page-header">

        <div>

            <h1>
                ⚠️ <?= escapeLowStock($tr["title"]) ?>
            </h1>

            <p class="subtitle">
                <?= escapeLowStock($tr["subtitle"]) ?>
            </p>

        </div>

        <a href="index.php" class="back-button">
            ← <?= escapeLowStock($tr["back"]) ?>
        </a>

    </header>

    <!-- STATISTICS -->

    <div class="summary-grid">

        <div class="summary-card">

            <h3>
                <?= escapeLowStock($tr["total_variants"]) ?>
            </h3>

            <div class="number">
                <?= $totalVariants ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= escapeLowStock($tr["total_quantity"]) ?>
            </h3>

            <div class="number">
                <?= $totalQuantity ?>
            </div>

        </div>

    </div>

    <!-- FILTERS -->

    <div class="filter-card">

        <div class="filter-title">
            🔎 <?= escapeLowStock($tr["filter"]) ?>
        </div>

        <form method="GET" class="filter-form">

            <div class="filter-field">

                <label for="search">
                    <?= escapeLowStock($tr["search"]) ?>
                </label>

                <input
                    type="text"
                    name="search"
                    id="search"
                    maxlength="150"
                    placeholder="<?= escapeLowStock($tr["search_placeholder"]) ?>"
                    value="<?= escapeLowStock($search) ?>"
                >

            </div>

            <div class="filter-field">

                <label for="category">
                    <?= escapeLowStock($tr["category"]) ?>
                </label>

                <select name="category" id="category">

                    <option value="">
                        <?= escapeLowStock($tr["all_categories"]) ?>
                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category["id"] ?>"
                            <?= $categoryFilter === (string) $category["id"] ? "selected" : "" ?>
                        >
                            <?= escapeLowStock($category["name"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="brand">
                    <?= escapeLowStock($tr["brand"]) ?>
                </label>

                <select name="brand" id="brand">

                    <option value="">
                        <?= escapeLowStock($tr["all_brands"]) ?>
                    </option>

                    <?php foreach ($brands as $brand): ?>

                        <option
                            value="<?= escapeLowStock($brand) ?>"
                            <?= $brandFilter === $brand ? "selected" : "" ?>
                        >
                            <?= escapeLowStock($brand) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="color">
                    <?= escapeLowStock($tr["color"]) ?>
                </label>

                <select name="color" id="color">

                    <option value="">
                        <?= escapeLowStock($tr["all_colors"]) ?>
                    </option>

                    <?php foreach ($colors as $color): ?>

                        <option
                            value="<?= escapeLowStock($color) ?>"
                            <?= $colorFilter === $color ? "selected" : "" ?>
                        >
                            <?= escapeLowStock($color) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="size">
                    <?= escapeLowStock($tr["size"]) ?>
                </label>

                <select name="size" id="size">

                    <option value="">
                        <?= escapeLowStock($tr["all_sizes"]) ?>
                    </option>

                    <?php foreach ($sizes as $size): ?>

                        <option
                            value="<?= escapeLowStock($size) ?>"
                            <?= $sizeFilter === $size ? "selected" : "" ?>
                        >
                            <?= escapeLowStock($size) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="status">
                    <?= escapeLowStock($tr["status"]) ?>
                </label>

                <select name="status" id="status">

                    <option value="">
                        <?= escapeLowStock($tr["all_status"]) ?>
                    </option>

                    <option
                        value="low"
                        <?= $statusFilter === "low" ? "selected" : "" ?>
                    >
                        <?= escapeLowStock($tr["low"]) ?>
                    </option>

                    <option
                        value="out"
                        <?= $statusFilter === "out" ? "selected" : "" ?>
                    >
                        <?= escapeLowStock($tr["out"]) ?>
                    </option>

                </select>

            </div>

            <div class="filter-actions">

                <button type="submit" class="filter-button">
                    🔎 <?= escapeLowStock($tr["filter"]) ?>
                </button>

                <a href="low_stock.php" class="reset-button">
                    <?= escapeLowStock($tr["reset"]) ?>
                </a>

            </div>

        </form>

    </div>

    <!-- TABLE -->

    <div class="table-card">

        <div class="table-title">

            <?= escapeLowStock($tr["title"]) ?>

            (<?= $totalVariants ?>)

        </div>

        <?php if (empty($products)): ?>

            <div class="empty-state">

                <div style="font-size:42px;">
                    📦
                </div>

                <p>
                    <?= escapeLowStock($tr["no_products"]) ?>
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="products-table">

                    <thead>

                        <tr>

                            <th><?= escapeLowStock($tr["product"]) ?></th>
                            <th><?= escapeLowStock($tr["category"]) ?></th>
                            <th><?= escapeLowStock($tr["brand"]) ?></th>
                            <th><?= escapeLowStock($tr["barcode"]) ?></th>
                            <th><?= escapeLowStock($tr["sku"]) ?></th>
                            <th><?= escapeLowStock($tr["color"]) ?></th>
                            <th><?= escapeLowStock($tr["size"]) ?></th>
                            <th><?= escapeLowStock($tr["quantity"]) ?></th>
                            <th><?= escapeLowStock($tr["minimum"]) ?></th>
                            <th><?= escapeLowStock($tr["status"]) ?></th>
                            <th><?= escapeLowStock($tr["sale_price"]) ?></th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <?php

                            $quantity = (int) $product["quantity"];
                            $minimum = (int) $product["min_stock"];

                            $isOut = ($quantity === 0);

                            ?>

                            <tr>

                                <td>

                                    <div class="product-name">
                                        <?= escapeLowStock($product["product_name"]) ?>
                                    </div>

                                </td>

                                <td>

                                    <?php if (!empty($product["category_name"])): ?>

                                        <span class="category-badge">
                                            <?= escapeLowStock($product["category_name"]) ?>
                                        </span>

                                    <?php else: ?>

                                        <?= escapeLowStock($tr["unknown"]) ?>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= escapeLowStock($product["brand"] ?: $tr["unknown"]) ?>
                                </td>

                                <td>
                                    <?= escapeLowStock($product["barcode"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= escapeLowStock($product["sku"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= escapeLowStock($product["color"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= escapeLowStock($product["size"] ?: "—") ?>
                                </td>

                                <td>

                                    <span class="quantity-badge <?= $isOut ? "quantity-zero" : "" ?>">
                                        <?= $quantity ?>
                                    </span>

                                </td>

                                <td>
                                    <?= $minimum ?>
                                </td>

                                <td>

                                    <?php if ($isOut): ?>

                                        <span class="status-badge status-out">
                                            <?= escapeLowStock($tr["out_badge"]) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="status-badge">
                                            <?= escapeLowStock($tr["low_badge"]) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="price">

                                    <?php if ($product["sale_price"] !== null): ?>

                                        <?= number_format(
                                            (float) $product["sale_price"],
                                            2,
                                            ",",
                                            " "
                                        ) ?>

                                        <?= escapeLowStock($tr["dh"]) ?>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
