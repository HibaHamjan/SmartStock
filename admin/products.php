<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");
$direction = $isArabic ? "rtl" : "ltr";

// =====================================
// الترجمات
// =====================================

$text = [
    "fr" => [
        "title" => "Produits disponibles",
        "subtitle" => "Consultez et filtrez les produits enregistrés dans votre stock.",
        "products" => "Produits",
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
        "stock_status" => "État du stock",
        "all_stock" => "Tous les stocks",
        "available" => "Disponible",
        "low_stock" => "Stock faible",
        "out_of_stock" => "Rupture de stock",
        "filter" => "Filtrer",
        "reset" => "Réinitialiser",
        "product" => "Produit",
        "barcode" => "Code-barres",
        "sku" => "SKU",
        "quantity" => "Quantité",
        "sale_price" => "Prix de vente",
        "purchase_price" => "Prix d'achat",
        "no_variant" => "Aucune variante active",
        "no_products" => "Aucun produit trouvé.",
        "total_products" => "Produits trouvés",
        "total_quantity" => "Quantité totale",
        "back" => "Retour au tableau de bord",
        "dh" => "DH",
        "unknown" => "Non renseigné"
    ],

    "ar" => [
        "title" => "المنتجات المتوفرة",
        "subtitle" => "اطلعي على المنتجات المسجلة في المخزون وصفيها حسب الاختيارات.",
        "products" => "المنتجات",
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
        "stock_status" => "حالة المخزون",
        "all_stock" => "جميع الحالات",
        "available" => "متوفر",
        "low_stock" => "مخزون منخفض",
        "out_of_stock" => "نفدت الكمية",
        "filter" => "تصفية",
        "reset" => "إعادة ضبط",
        "product" => "المنتج",
        "barcode" => "الباركود",
        "sku" => "SKU",
        "quantity" => "الكمية",
        "sale_price" => "ثمن البيع",
        "purchase_price" => "ثمن الشراء",
        "no_variant" => "لا توجد نسخة نشيطة",
        "no_products" => "لم يتم العثور على منتجات.",
        "total_products" => "عدد المنتجات",
        "total_quantity" => "مجموع الكمية",
        "back" => "العودة إلى لوحة التحكم",
        "dh" => "درهم",
        "unknown" => "غير محدد"
    ]
];

$tr = $text[$lang] ?? $text["fr"];

// =====================================
// دوال مساعدة
// =====================================

function escapeProduct($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function getProductFilterString(string $key): string
{
    $value = $_GET[$key] ?? "";

    if (!is_string($value)) {
        return "";
    }

    return trim($value);
}

// =====================================
// قراءة الفلاتر بطريقة آمنة
// =====================================

$search = getProductFilterString("search");
$categoryFilter = getProductFilterString("category");
$brandFilter = getProductFilterString("brand");
$colorFilter = getProductFilterString("color");
$sizeFilter = getProductFilterString("size");
$stockFilter = getProductFilterString("stock");

if (strlen($search) > 150) {
    $search = substr($search, 0, 150);
}

if (!ctype_digit($categoryFilter)) {
    $categoryFilter = "";
}

$allowedStockFilters = [
    "available",
    "low",
    "out"
];

if (!in_array($stockFilter, $allowedStockFilters, true)) {
    $stockFilter = "";
}

// =====================================
// تحميل اختيارات الفلاتر
// =====================================

$categories = $pdo->query(
    "SELECT id, name
     FROM categories
     ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$brands = $pdo->query(
    "SELECT DISTINCT brand
     FROM products
     WHERE active = 1
       AND brand IS NOT NULL
       AND TRIM(brand) <> ''
     ORDER BY brand ASC"
)->fetchAll(PDO::FETCH_COLUMN);

$colors = $pdo->query(
    "SELECT DISTINCT pv.color
     FROM product_variants pv
     INNER JOIN products p
        ON p.id = pv.product_id
     WHERE pv.active = 1
       AND p.active = 1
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
       AND pv.size IS NOT NULL
       AND TRIM(pv.size) <> ''
     ORDER BY pv.size ASC"
)->fetchAll(PDO::FETCH_COLUMN);

// =====================================
// بناء شروط البحث والتصفية
// =====================================

$where = [
    "p.active = 1"
];

$params = [];

if ($search !== "") {

    $where[] = "(
        p.name LIKE :search_name
        OR p.brand LIKE :search_brand
        OR pv.barcode LIKE :search_barcode
        OR pv.sku LIKE :search_sku
    )";

    $searchValue = "%" . $search . "%";

    $params[":search_name"] = $searchValue;
    $params[":search_brand"] = $searchValue;
    $params[":search_barcode"] = $searchValue;
    $params[":search_sku"] = $searchValue;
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

if ($stockFilter === "available") {
    $where[] = "pv.quantity > pv.min_stock";
}

if ($stockFilter === "low") {
    $where[] = "pv.quantity > 0 AND pv.quantity <= pv.min_stock";
}

if ($stockFilter === "out") {
    $where[] = "pv.quantity = 0";
}

$whereSQL = implode(" AND ", $where);

// =====================================
// عدد المنتجات
// =====================================

$countQuery = $pdo->prepare(
    "SELECT COUNT(DISTINCT p.id)

     FROM products p

     LEFT JOIN product_variants pv
        ON pv.product_id = p.id
       AND pv.active = 1

     WHERE $whereSQL"
);

$countQuery->execute($params);

$totalProducts = (int) $countQuery->fetchColumn();

// =====================================
// مجموع الكمية
// =====================================

$quantityQuery = $pdo->prepare(
    "SELECT COALESCE(SUM(pv.quantity), 0)

     FROM products p

     LEFT JOIN product_variants pv
        ON pv.product_id = p.id
       AND pv.active = 1

     WHERE $whereSQL"
);

$quantityQuery->execute($params);

$totalQuantity = (int) $quantityQuery->fetchColumn();

// =====================================
// جلب المنتجات والنسخ
// =====================================

$productsQuery = $pdo->prepare(
    "SELECT
        p.id AS product_id,
        p.name AS product_name,
        p.brand,
        p.description,
        c.name AS category_name,

        pv.id AS variant_id,
        pv.sku,
        pv.barcode,
        pv.color,
        pv.size,
        pv.quantity,
        pv.min_stock,
        pv.sale_price,
        pv.purchase_price

     FROM products p

     LEFT JOIN categories c
        ON c.id = p.category_id

     LEFT JOIN product_variants pv
        ON pv.product_id = p.id
       AND pv.active = 1

     WHERE $whereSQL

     ORDER BY
        p.name ASC,
        pv.id ASC"
);

$productsQuery->execute($params);

$products = $productsQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="<?= escapeProduct($lang) ?>" dir="<?= $direction ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        SmartStock | <?= escapeProduct($tr["title"]) ?>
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

        .products-container {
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

        .page-subtitle {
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
            transition: .2s;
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

        .filter-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
            margin-bottom: 25px;
        }

        .filter-title {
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
            outline: none;
        }

        .filter-field input:focus,
        .filter-field select:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 0 3px rgba(108,99,255,.12);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-button,
        .reset-button {
            display: inline-block;
            border: none;
            border-radius: 9px;
            padding: 11px 17px;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            min-height: 44px;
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

        .products-table-card {
            background: white;
            padding: 20px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
        }

        .products-table-card h2 {
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .products-table {
            width: 100%;
            min-width: 1050px;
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

        .product-category {
            display: inline-block;
            padding: 5px 9px;
            background: #f1f0ff;
            color: #5148d9;
            border-radius: 7px;
            font-size: 12px;
        }

        .quantity-badge {
            display: inline-block;
            min-width: 35px;
            padding: 5px 9px;
            border-radius: 7px;
            background: #e8f7ee;
            color: #198754;
            font-weight: bold;
            text-align: center;
        }

        .quantity-low {
            background: #fff4df;
            color: #b7791f;
        }

        .quantity-zero {
            background: #fff0f0;
            color: #dc3545;
        }

        .price {
            font-weight: bold;
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 45px 15px;
            color: #888;
        }

        .empty-state .empty-icon {
            font-size: 42px;
            margin-bottom: 12px;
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

            .products-container {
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

<div class="products-container">

    <!-- HEADER -->

    <header class="page-header">

        <div>

            <h1>
                📦 <?= escapeProduct($tr["title"]) ?>
            </h1>

            <p class="page-subtitle">
                <?= escapeProduct($tr["subtitle"]) ?>
            </p>

        </div>

        <a href="index.php" class="back-button">
            ← <?= escapeProduct($tr["back"]) ?>
        </a>

    </header>

    <!-- STATISTICS -->

    <div class="summary-grid">

        <div class="summary-card">

            <h3>
                <?= escapeProduct($tr["total_products"]) ?>
            </h3>

            <div class="number">
                <?= $totalProducts ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= escapeProduct($tr["total_quantity"]) ?>
            </h3>

            <div class="number">
                <?= $totalQuantity ?>
            </div>

        </div>

    </div>

    <!-- FILTERS -->

    <div class="filter-card">

        <div class="filter-title">
            🔎 <?= escapeProduct($tr["filter"]) ?>
        </div>

        <form method="GET" class="filter-form">

            <div class="filter-field">

                <label for="search">
                    <?= escapeProduct($tr["search"]) ?>
                </label>

                <input
                    type="text"
                    name="search"
                    id="search"
                    maxlength="150"
                    placeholder="<?= escapeProduct($tr["search_placeholder"]) ?>"
                    value="<?= escapeProduct($search) ?>"
                >

            </div>

            <div class="filter-field">

                <label for="category">
                    <?= escapeProduct($tr["category"]) ?>
                </label>

                <select name="category" id="category">

                    <option value="">
                        <?= escapeProduct($tr["all_categories"]) ?>
                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category["id"] ?>"
                            <?= $categoryFilter === (string) $category["id"] ? "selected" : "" ?>
                        >
                            <?= escapeProduct($category["name"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="brand">
                    <?= escapeProduct($tr["brand"]) ?>
                </label>

                <select name="brand" id="brand">

                    <option value="">
                        <?= escapeProduct($tr["all_brands"]) ?>
                    </option>

                    <?php foreach ($brands as $brand): ?>

                        <option
                            value="<?= escapeProduct($brand) ?>"
                            <?= $brandFilter === $brand ? "selected" : "" ?>
                        >
                            <?= escapeProduct($brand) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="color">
                    <?= escapeProduct($tr["color"]) ?>
                </label>

                <select name="color" id="color">

                    <option value="">
                        <?= escapeProduct($tr["all_colors"]) ?>
                    </option>

                    <?php foreach ($colors as $color): ?>

                        <option
                            value="<?= escapeProduct($color) ?>"
                            <?= $colorFilter === $color ? "selected" : "" ?>
                        >
                            <?= escapeProduct($color) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="size">
                    <?= escapeProduct($tr["size"]) ?>
                </label>

                <select name="size" id="size">

                    <option value="">
                        <?= escapeProduct($tr["all_sizes"]) ?>
                    </option>

                    <?php foreach ($sizes as $size): ?>

                        <option
                            value="<?= escapeProduct($size) ?>"
                            <?= $sizeFilter === $size ? "selected" : "" ?>
                        >
                            <?= escapeProduct($size) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-field">

                <label for="stock">
                    <?= escapeProduct($tr["stock_status"]) ?>
                </label>

                <select name="stock" id="stock">

                    <option value="">
                        <?= escapeProduct($tr["all_stock"]) ?>
                    </option>

                    <option
                        value="available"
                        <?= $stockFilter === "available" ? "selected" : "" ?>
                    >
                        <?= escapeProduct($tr["available"]) ?>
                    </option>

                    <option
                        value="low"
                        <?= $stockFilter === "low" ? "selected" : "" ?>
                    >
                        <?= escapeProduct($tr["low_stock"]) ?>
                    </option>

                    <option
                        value="out"
                        <?= $stockFilter === "out" ? "selected" : "" ?>
                    >
                        <?= escapeProduct($tr["out_of_stock"]) ?>
                    </option>

                </select>

            </div>

            <div class="filter-actions">

                <button type="submit" class="filter-button">
                    🔎 <?= escapeProduct($tr["filter"]) ?>
                </button>

                <a href="products.php" class="reset-button">
                    <?= escapeProduct($tr["reset"]) ?>
                </a>

            </div>

        </form>

    </div>

    <!-- PRODUCTS TABLE -->

    <div class="products-table-card">

        <h2>
            <?= escapeProduct($tr["products"]) ?>
            (<?= $totalProducts ?>)
        </h2>

        <?php if (empty($products)): ?>

            <div class="empty-state">

                <div class="empty-icon">
                    📦
                </div>

                <p>
                    <?= escapeProduct($tr["no_products"]) ?>
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="products-table">

                    <thead>

                        <tr>

                            <th><?= escapeProduct($tr["product"]) ?></th>
                            <th><?= escapeProduct($tr["category"]) ?></th>
                            <th><?= escapeProduct($tr["brand"]) ?></th>
                            <th><?= escapeProduct($tr["barcode"]) ?></th>
                            <th><?= escapeProduct($tr["sku"]) ?></th>
                            <th><?= escapeProduct($tr["color"]) ?></th>
                            <th><?= escapeProduct($tr["size"]) ?></th>
                            <th><?= escapeProduct($tr["quantity"]) ?></th>
                            <th><?= escapeProduct($tr["sale_price"]) ?></th>
                            <th><?= escapeProduct($tr["purchase_price"]) ?></th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <?php

                            $hasVariant = $product["variant_id"] !== null;

                            $quantity = $hasVariant
                                ? (int) $product["quantity"]
                                : 0;

                            $minStock = $hasVariant
                                ? (int) $product["min_stock"]
                                : 0;

                            $quantityClass = "";

                            if ($hasVariant) {

                                if ($quantity === 0) {
                                    $quantityClass = "quantity-zero";
                                } elseif ($quantity <= $minStock) {
                                    $quantityClass = "quantity-low";
                                }
                            }

                            ?>

                            <tr>

                                <td>

                                    <div class="product-name">
                                        <?= escapeProduct($product["product_name"]) ?>
                                    </div>

                                </td>

                                <td>

                                    <?php if (!empty($product["category_name"])): ?>

                                        <span class="product-category">
                                            <?= escapeProduct($product["category_name"]) ?>
                                        </span>

                                    <?php else: ?>

                                        <?= escapeProduct($tr["unknown"]) ?>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= escapeProduct($product["brand"] ?: $tr["unknown"]) ?>
                                </td>

                                <td>
                                    <?= escapeProduct($product["barcode"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= escapeProduct($product["sku"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= escapeProduct($product["color"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= escapeProduct($product["size"] ?: "—") ?>
                                </td>

                                <td>

                                    <?php if ($hasVariant): ?>

                                        <span class="quantity-badge <?= $quantityClass ?>">
                                            <?= $quantity ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            <?= escapeProduct($tr["no_variant"]) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="price">

                                    <?php if ($hasVariant && $product["sale_price"] !== null): ?>

                                        <?= number_format(
                                            (float) $product["sale_price"],
                                            2,
                                            ",",
                                            " "
                                        ) ?>

                                        <?= escapeProduct($tr["dh"]) ?>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>

                                <td class="price">

                                    <?php if ($hasVariant && $product["purchase_price"] !== null): ?>

                                        <?= number_format(
                                            (float) $product["purchase_price"],
                                            2,
                                            ",",
                                            " "
                                        ) ?>

                                        <?= escapeProduct($tr["dh"]) ?>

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
