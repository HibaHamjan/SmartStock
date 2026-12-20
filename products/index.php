<?php
require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

require_once __DIR__ . "/../includes/languages.php";
require_once __DIR__ . "/../includes/sidebar.php";

$isArabic = ($lang === "ar");

$tr = [
    "fr" => [
        "title" => "Mes produits",
        "subtitle" => "Gestion et suivi de votre stock",
        "dashboard" => "← Retour au tableau de bord",
        "add_product" => "+ Ajouter un produit",
        "search_placeholder" => "Nom, marque, code-barres, couleur...",
        "all_categories" => "Toutes les catégories",
        "search" => "Rechercher",
        "reset" => "Réinitialiser",
        "found" => "produit(s) trouvé(s)",
        "empty_title" => "Aucun produit trouvé",
        "empty_text" => "Essayez une autre recherche ou ajoutez un produit.",
        "product" => "Produit",
        "category" => "Catégorie",
        "brand" => "Marque",
        "variants" => "Variantes",
        "quantity" => "Quantité totale",
        "stock_status" => "État du stock",
        "no_category" => "Sans catégorie",
        "low_stock" => "Stock faible",
        "normal" => "Normal"
    ],
    "ar" => [
        "title" => "منتجاتي",
        "subtitle" => "إدارة ومتابعة المخزون",
        "dashboard" => "العودة إلى لوحة التحكم ←",
        "add_product" => "+ إضافة منتج",
        "search_placeholder" => "الاسم، الماركة، الباركود، اللون...",
        "all_categories" => "جميع الفئات",
        "search" => "بحث",
        "reset" => "إعادة ضبط",
        "found" => "منتج تم العثور عليه",
        "empty_title" => "لم يتم العثور على أي منتج",
        "empty_text" => "جرب بحثاً آخر أو أضف منتجاً جديداً.",
        "product" => "المنتج",
        "category" => "الفئة",
        "brand" => "الماركة",
        "variants" => "الأنواع",
        "quantity" => "الكمية الإجمالية",
        "stock_status" => "حالة المخزون",
        "no_category" => "بدون فئة",
        "low_stock" => "مخزون منخفض",
        "normal" => "عادي"
    ]
][$lang];

$q = trim($_GET["q"] ?? "");
$categoryId = (int)($_GET["category"] ?? 0);

// Récupérer les catégories
$categories = $pdo->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Conditions de recherche
$where = ["p.active = 1"];
$params = [];

if ($q !== "") {
    $where[] = "(
        p.name LIKE ?
        OR p.brand LIKE ?
        OR EXISTS (
            SELECT 1
            FROM product_variants vx
            WHERE vx.product_id = p.id
            AND (
                vx.barcode LIKE ?
                OR vx.sku LIKE ?
                OR vx.color LIKE ?
                OR vx.size LIKE ?
            )
        )
    )";

    $search = "%$q%";

    $params = array_merge($params, [
        $search,
        $search,
        $search,
        $search,
        $search,
        $search
    ]);
}

if ($categoryId > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryId;
}

// Récupérer les produits avec leurs images
$sql = "
    SELECT
        p.id,
        p.name,
        p.brand,
        p.description,
        p.image_url,
        c.name AS category_name,
        COUNT(v.id) AS variants_count,
        COALESCE(SUM(v.quantity), 0) AS total_quantity,
        COALESCE(
            SUM(
                CASE
                    WHEN v.quantity <= v.min_stock THEN 1
                    ELSE 0
                END
            ), 0
        ) AS low_stock_count
    FROM products p
    LEFT JOIN categories c
        ON c.id = p.category_id
    LEFT JOIN product_variants v
        ON v.product_id = p.id
        AND v.active = 1
    WHERE " . implode(" AND ", $where) . "
    GROUP BY
        p.id,
        p.name,
        p.brand,
        p.description,
        p.image_url,
        c.name
    ORDER BY p.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($direction) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($tr["title"]) ?> - SmartStock</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f4f6f9;
            font-family: Arial, sans-serif;
            color: #263238;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
        }

        .ss-with-sidebar {
            margin-inline-start: 258px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
        }

        .subtitle {
            color: #777;
            margin: 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 14px;
            white-space: nowrap;
        }

        .btn-primary {
            background: #6c63ff;
            color: white;
        }

        .btn-primary:hover {
            background: #574fe0;
            color: white;
        }

        .btn-secondary {
            background: #e9eaf5;
            color: #333;
        }

        .btn-secondary:hover {
            background: #dcddec;
            color: #222;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        input, select {
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            flex: 1;
            min-width: 180px;
            text-align: inherit;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #6c63ff;
            box-shadow: 0 0 0 3px rgba(108, 99, 255, .12);
        }

        .table-container {
            background: white;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 15px;
            text-align: inherit;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #fafafa;
            color: #666;
            font-size: 13px;
        }

        tr:hover td {
            background: #fcfcff;
        }

        /* Image et nom du produit */
        .product-cell {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 180px;
        }

        .product-thumbnail {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            flex-shrink: 0;
        }

        .product-name {
            color: #6c63ff;
            text-decoration: none;
            font-weight: bold;
        }

        .product-name:hover {
            text-decoration: underline;
        }

        .badge {
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .badge-normal {
            background: #e5f7ed;
            color: #18834a;
        }

        .badge-low {
            background: #fff0d8;
            color: #a56500;
        }

        .empty {
            text-align: center;
            padding: 45px 15px;
            color: #777;
        }

        .count {
            margin-bottom: 15px;
            color: #777;
            font-size: 14px;
        }

        @media(max-width: 900px) {
            .ss-with-sidebar {
                margin-inline-start: 0;
            }
        }

        @media(max-width: 600px) {
            body {
                padding: 12px;
            }

            .header {
                align-items: flex-start;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions .btn {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="ss-with-sidebar">

    <div class="container">

        <div class="header">

            <div>
                <h1><?= e($tr["title"]) ?></h1>

                <p class="subtitle">
                    <?= e($tr["subtitle"]) ?>
                </p>
            </div>

            <div class="header-actions">

                <a href="../admin/index.php" class="btn btn-secondary">
                    <?= e($tr["dashboard"]) ?>
                </a>

                <a href="create.php" class="btn btn-primary">
                    <?= e($tr["add_product"]) ?>
                </a>

            </div>

        </div>

        <form method="GET" class="filters">

            <input
                type="search"
                name="q"
                placeholder="<?= e($tr["search_placeholder"]) ?>"
                value="<?= e($q) ?>"
            >

            <select name="category">

                <option value="0">
                    <?= e($tr["all_categories"]) ?>
                </option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category["id"] ?>"
                        <?= $categoryId === (int)$category["id"] ? "selected" : "" ?>
                    >
                        <?= e($category["name"]) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                <?= e($tr["search"]) ?>
            </button>

            <a href="index.php" class="btn btn-secondary">
                <?= e($tr["reset"]) ?>
            </a>

        </form>

        <div class="count">
            <?= count($products) ?>
            <?= e($tr["found"]) ?>
        </div>

        <div class="table-container">

            <?php if (empty($products)): ?>

                <div class="empty">
                    <h3><?= e($tr["empty_title"]) ?></h3>
                    <p><?= e($tr["empty_text"]) ?></p>
                </div>

            <?php else: ?>

                <table>

                    <thead>
                        <tr>
                            <th><?= e($tr["product"]) ?></th>
                            <th><?= e($tr["category"]) ?></th>
                            <th><?= e($tr["brand"]) ?></th>
                            <th><?= e($tr["variants"]) ?></th>
                            <th><?= e($tr["quantity"]) ?></th>
                            <th><?= e($tr["stock_status"]) ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <tr>

                                <td>
                                    <div class="product-cell">

                                        <?php
                                        $imageUrl = trim((string)($product["image_url"] ?? ""));
                                        ?>

                                        <?php if ($imageUrl !== ""): ?>
                                            <img
                                                src="<?= e($imageUrl) ?>"
                                                alt="<?= e($product["name"]) ?>"
                                                class="product-thumbnail"
                                                loading="lazy"
                                                onerror="this.remove();"
                                            >
                                        <?php endif; ?>

                                        <a
                                            href="show.php?id=<?= (int)$product["id"] ?>"
                                            class="product-name"
                                        >
                                            <?= e($product["name"]) ?>
                                        </a>

                                    </div>
                                </td>

                                <td>
                                    <?= e($product["category_name"] ?? $tr["no_category"]) ?>
                                </td>

                                <td>
                                    <?= e($product["brand"] ?: "-") ?>
                                </td>

                                <td>
                                    <?= (int)$product["variants_count"] ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= (int)$product["total_quantity"] ?>
                                    </strong>
                                </td>

                                <td>

                                    <?php if ((int)$product["low_stock_count"] > 0): ?>

                                        <span class="badge badge-low">
                                            <?= e($tr["low_stock"]) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="badge badge-normal">
                                            <?= e($tr["normal"]) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>
