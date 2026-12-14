
<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");

$tr = [
    "fr" => [
        "not_found" => "Produit introuvable.",
        "title" => "Détails produit",
        "subtitle" => "Détails et variantes du produit",
        "edit" => "Modifier le produit",
        "back" => "Retour aux produits",
        "general" => "Informations générales",
        "name" => "Nom du produit",
        "category" => "Catégorie",
        "no_category" => "Sans catégorie",
        "brand" => "Marque",
        "date" => "Date de création",
        "description" => "Description",
        "variants_count" => "Nombre de variantes",
        "total_quantity" => "Quantité totale",
        "low_variants" => "Variantes en stock faible",
        "stock_value" => "Valeur d'achat du stock",
        "variants_title" => "Variantes et codes-barres",
        "no_variants" => "Aucune variante disponible pour ce produit.",
        "barcode" => "Barcode",
        "reference" => "Référence",
        "color" => "Couleur",
        "size" => "Taille",
        "purchase_price" => "Prix d'achat",
        "sale_price" => "Prix de vente",
        "quantity" => "Quantité",
        "min_stock" => "Stock minimum",
        "status" => "État",
        "low" => "Stock faible",
        "normal" => "Normal",
        "dash" => "-"
    ],

    "ar" => [
        "not_found" => "المنتج غير موجود.",
        "title" => "تفاصيل المنتج",
        "subtitle" => "تفاصيل ومتغيرات المنتج",
        "edit" => "تعديل المنتج",
        "back" => "العودة إلى المنتجات",
        "general" => "المعلومات العامة",
        "name" => "اسم المنتج",
        "category" => "الفئة",
        "no_category" => "بدون فئة",
        "brand" => "العلامة التجارية",
        "date" => "تاريخ الإنشاء",
        "description" => "الوصف",
        "variants_count" => "عدد المتغيرات",
        "total_quantity" => "الكمية الإجمالية",
        "low_variants" => "المتغيرات ذات المخزون المنخفض",
        "stock_value" => "قيمة شراء المخزون",
        "variants_title" => "المتغيرات والباركود",
        "no_variants" => "لا توجد متغيرات متاحة لهذا المنتج.",
        "barcode" => "الباركود",
        "reference" => "المرجع",
        "color" => "اللون",
        "size" => "المقاس",
        "purchase_price" => "ثمن الشراء",
        "sale_price" => "ثمن البيع",
        "quantity" => "الكمية",
        "min_stock" => "الحد الأدنى للمخزون",
        "status" => "الحالة",
        "low" => "مخزون منخفض",
        "normal" => "عادي",
        "dash" => "-"
    ]
];

$t = $tr[$lang] ?? $tr["fr"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(404);
    exit(e($t["not_found"]));
}

// Informations du produit
$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.brand,
        p.description,
        p.created_at,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.id = ? AND p.active = 1
    LIMIT 1
");

$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    http_response_code(404);
    exit(e($t["not_found"]));
}

// Variantes du produit
$stmt = $pdo->prepare("
    SELECT
        id,
        sku,
        barcode,
        color,
        size,
        purchase_price,
        sale_price,
        quantity,
        min_stock
    FROM product_variants
    WHERE product_id = ? AND active = 1
    ORDER BY id DESC
");

$stmt->execute([$id]);
$variants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcul des totaux
$totalQuantity = 0;
$totalVariants = count($variants);
$lowStock = 0;
$totalValue = 0;

foreach ($variants as $variant) {

    $totalQuantity += (int)$variant["quantity"];

    $totalValue +=
        (float)$variant["purchase_price"] *
        (int)$variant["quantity"];

    if ((int)$variant["quantity"] <= (int)$variant["min_stock"]) {
        $lowStock++;
    }
}

?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($direction) ?>">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= e($t["title"]) ?> - SmartStock</title>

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

.container {
    max-width: 1100px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

h1 {
    margin: 0 0 8px;
}

.muted {
    color: #777;
}

.btn {
    display: inline-block;
    padding: 11px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
}

.btn-primary {
    background: #6c63ff;
    color: white;
}

.btn-secondary {
    background: #e9eaf5;
    color: #333;
}

.card {
    background: white;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
}

.info-item small {
    display: block;
    color: #777;
    margin-bottom: 7px;
}

.info-item strong {
    font-size: 16px;
    overflow-wrap: anywhere;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.stat {
    background: white;
    border-radius: 12px;
    padding: 20px;
}

.stat small {
    color: #777;
}

.stat h2 {
    margin: 10px 0 0;
    color: #6c63ff;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #eee;
    text-align: inherit;
}

th {
    color: #666;
    background: #fafafa;
    font-size: 13px;
}

.badge {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    display: inline-block;
}

.normal {
    color: #18834a;
    background: #e5f7ed;
}

.low {
    color: #a56500;
    background: #fff0d8;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}

@media(max-width: 600px) {
    body {
        padding: 12px;
    }

    .card {
        padding: 15px;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="header">

        <div>
            <h1><?= e($product["name"]) ?></h1>
            <p class="muted"><?= e($t["subtitle"]) ?></p>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;">

            <a
                href="edit.php?id=<?= (int)$product['id'] ?>"
                class="btn btn-primary"
            >
                ✏️ <?= e($t["edit"]) ?>
            </a>

            <a href="index.php" class="btn btn-secondary">
                <?= e($t["back"]) ?>
            </a>

        </div>

    </div>

    <div class="card">

        <h3><?= e($t["general"]) ?></h3>

        <div class="info-grid">

            <div class="info-item">
                <small><?= e($t["name"]) ?></small>
                <strong><?= e($product["name"]) ?></strong>
            </div>

            <div class="info-item">
                <small><?= e($t["category"]) ?></small>
                <strong>
                    <?= e($product["category_name"] ?? $t["no_category"]) ?>
                </strong>
            </div>

            <div class="info-item">
                <small><?= e($t["brand"]) ?></small>
                <strong><?= e($product["brand"] ?: $t["dash"]) ?></strong>
            </div>

            <div class="info-item">
                <small><?= e($t["date"]) ?></small>
                <strong><?= e($product["created_at"]) ?></strong>
            </div>

            <div class="info-item">
                <small><?= e($t["description"]) ?></small>
                <strong>
                    <?= nl2br(e($product["description"] ?: $t["dash"])) ?>
                </strong>
            </div>

        </div>

    </div>

    <div class="stats">

        <div class="stat">
            <small><?= e($t["variants_count"]) ?></small>
            <h2><?= $totalVariants ?></h2>
        </div>

        <div class="stat">
            <small><?= e($t["total_quantity"]) ?></small>
            <h2><?= $totalQuantity ?></h2>
        </div>

        <div class="stat">
            <small><?= e($t["low_variants"]) ?></small>
            <h2><?= $lowStock ?></h2>
        </div>

        <div class="stat">
            <small><?= e($t["stock_value"]) ?></small>
            <h2><?= number_format($totalValue, 2, ",", " ") ?> DH</h2>
        </div>

    </div>

    <div class="card">

        <h3><?= e($t["variants_title"]) ?></h3>

        <?php if (empty($variants)): ?>

            <div class="empty">
                <?= e($t["no_variants"]) ?>
            </div>

        <?php else: ?>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th><?= e($t["barcode"]) ?></th>
                            <th><?= e($t["reference"]) ?></th>
                            <th><?= e($t["color"]) ?></th>
                            <th><?= e($t["size"]) ?></th>
                            <th><?= e($t["purchase_price"]) ?></th>
                            <th><?= e($t["sale_price"]) ?></th>
                            <th><?= e($t["quantity"]) ?></th>
                            <th><?= e($t["min_stock"]) ?></th>
                            <th><?= e($t["status"]) ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($variants as $variant): ?>

                            <tr>

                                <td>
                                    <?= e($variant["barcode"] ?: $t["dash"]) ?>
                                </td>

                                <td>
                                    <?= e($variant["sku"] ?: $t["dash"]) ?>
                                </td>

                                <td>
                                    <?= e($variant["color"] ?: $t["dash"]) ?>
                                </td>

                                <td>
                                    <?= e($variant["size"] ?: $t["dash"]) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$variant["purchase_price"], 2, ",", " ") ?> DH
                                </td>

                                <td>
                                    <?= number_format((float)$variant["sale_price"], 2, ",", " ") ?> DH
                                </td>

                                <td>
                                    <strong><?= (int)$variant["quantity"] ?></strong>
                                </td>

                                <td>
                                    <?= (int)$variant["min_stock"] ?>
                                </td>

                                <td>

                                    <?php if ((int)$variant["quantity"] <= (int)$variant["min_stock"]): ?>

                                        <span class="badge low">
                                            <?= e($t["low"]) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="badge normal">
                                            <?= e($t["normal"]) ?>
                                        </span>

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
