
<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");

$tr = [
    "fr" => [
        "not_found" => "Produit introuvable.",
        "session_expired" => "Session expirée. Rechargez la page.",
        "name_required" => "Le nom du produit est obligatoire.",
        "invalid_category" => "Catégorie invalide.",
        "category_not_found" => "Catégorie introuvable.",
        "invalid_variants" => "Données des variantes invalides.",
        "invalid_variant" => "Variante invalide.",
        "check_prices" => "Vérifiez les prix et les quantités.",
        "negative_values" => "Les valeurs ne peuvent pas être négatives.",
        "barcode_used" => "Barcode déjà utilisé : ",
        "sku_used" => "Référence SKU déjà utilisée.",
        "variant_not_found" => "Variante introuvable.",
        "check_new_variant" => "Vérifiez les informations de la nouvelle variante.",
        "barcode_exists" => "Ce barcode existe déjà.",
        "sku_exists" => "Cette référence SKU existe déjà.",
        "stock_note" => "Modification manuelle du stock de ",
        "new_variant_note" => "Nouvelle variante ajoutée au produit ",
        "variant_disabled" => "Variante désactivée avec succès.",
        "title" => "Modifier produit",
        "heading" => "Modifier le produit",
        "general" => "Informations générales",
        "name" => "Nom du produit",
        "category" => "Catégorie",
        "no_category" => "Sans catégorie",
        "brand" => "Marque",
        "description" => "Description",
        "variants" => "Variantes existantes",
        "no_variants" => "Aucune variante active.",
        "variant" => "Variante",
        "barcode" => "Barcode",
        "sku" => "SKU",
        "color" => "Couleur",
        "size" => "Taille",
        "purchase_price" => "Prix d'achat",
        "sale_price" => "Prix de vente",
        "quantity" => "Quantité",
        "min_stock" => "Stock minimum",
        "deactivate" => "Désactiver cette variante",
        "confirm_deactivate" => "Voulez-vous vraiment désactiver cette variante ?",
        "add_variant_title" => "Ajouter une nouvelle variante",
        "add_variant" => "Ajouter une variante",
        "initial_quantity" => "Quantité initiale",
        "save" => "Enregistrer les modifications",
        "cancel" => "Annuler",
        "scan" => "Scanner",
        "scanner_title" => "Scanner le code-barres",
        "scanner_hint" => "Placez le code-barres devant la caméra.",
        "close" => "Fermer",
        "camera_error" => "Impossible d'accéder à la caméra. Vérifiez les autorisations."
    ],

    "ar" => [
        "not_found" => "المنتج غير موجود.",
        "session_expired" => "انتهت الجلسة. يرجى إعادة تحميل الصفحة.",
        "name_required" => "اسم المنتج إجباري.",
        "invalid_category" => "الفئة غير صالحة.",
        "category_not_found" => "الفئة غير موجودة.",
        "invalid_variants" => "بيانات المتغيرات غير صالحة.",
        "invalid_variant" => "المتغير غير صالح.",
        "check_prices" => "يرجى التحقق من الأثمنة والكميات.",
        "negative_values" => "لا يمكن أن تكون القيم سالبة.",
        "barcode_used" => "هذا الباركود مستعمل من قبل: ",
        "sku_used" => "مرجع SKU مستعمل من قبل.",
        "variant_not_found" => "المتغير غير موجود.",
        "check_new_variant" => "يرجى التحقق من معلومات المتغير الجديد.",
        "barcode_exists" => "هذا الباركود موجود من قبل.",
        "sku_exists" => "مرجع SKU هذا موجود من قبل.",
        "stock_note" => "تعديل يدوي للمخزون الخاص بـ ",
        "new_variant_note" => "إضافة متغير جديد للمنتج ",
        "variant_disabled" => "تم تعطيل المتغير بنجاح.",
        "title" => "تعديل المنتج",
        "heading" => "تعديل المنتج",
        "general" => "المعلومات العامة",
        "name" => "اسم المنتج",
        "category" => "الفئة",
        "no_category" => "بدون فئة",
        "brand" => "العلامة التجارية",
        "description" => "الوصف",
        "variants" => "المتغيرات الموجودة",
        "no_variants" => "لا توجد متغيرات نشطة.",
        "variant" => "المتغير",
        "barcode" => "الباركود",
        "sku" => "مرجع SKU",
        "color" => "اللون",
        "size" => "المقاس",
        "purchase_price" => "ثمن الشراء",
        "sale_price" => "ثمن البيع",
        "quantity" => "الكمية",
        "min_stock" => "الحد الأدنى للمخزون",
        "deactivate" => "تعطيل هذا المتغير",
        "confirm_deactivate" => "هل أنت متأكد من أنك تريد تعطيل هذا المتغير؟",
        "add_variant_title" => "إضافة متغير جديد",
        "add_variant" => "إضافة متغير",
        "initial_quantity" => "الكمية الأولية",
        "save" => "حفظ التعديلات",
        "cancel" => "إلغاء",
        "scan" => "مسح",
        "scanner_title" => "مسح الباركود",
        "scanner_hint" => "وجّه الباركود أمام الكاميرا.",
        "close" => "إغلاق",
        "camera_error" => "تعذر تشغيل الكاميرا. تحقق من الأذونات."
    ]
];

$t = $tr[$lang] ?? $tr["fr"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit(e($t["not_found"]));
}

$error = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare("
    SELECT * FROM products
    WHERE id = ? AND active = 1
    LIMIT 1
");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    exit(e($t["not_found"]));
}

$categories = $pdo->query("
    SELECT id, name FROM categories ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT * FROM product_variants
    WHERE product_id = ? AND active = 1
    ORDER BY id ASC
");
$stmt->execute([$id]);
$variants = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = $t["session_expired"];

    } else {

        try {
            $pdo->beginTransaction();

            $name = trim($_POST["name"] ?? "");
            $brand = trim($_POST["brand"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $categoryInput = $_POST["category_id"] ?? "";

            $categoryId = $categoryInput === ""
                ? null
                : filter_var($categoryInput, FILTER_VALIDATE_INT);

            if ($name === "") {
                throw new Exception($t["name_required"]);
            }

            if ($categoryInput !== "" && (!$categoryId || $categoryId < 1)) {
                throw new Exception($t["invalid_category"]);
            }

            if ($categoryId !== null) {
                $check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
                $check->execute([$categoryId]);

                if (!$check->fetchColumn()) {
                    throw new Exception($t["category_not_found"]);
                }
            }

            $stmt = $pdo->prepare("
                UPDATE products
                SET category_id = ?,
                    name = ?,
                    brand = ?,
                    description = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");

            $stmt->execute([
                $categoryId,
                $name,
                $brand !== "" ? $brand : null,
                $description !== "" ? $description : null,
                $id
            ]);

            $submittedVariants = $_POST["variants"] ?? [];

            if (!is_array($submittedVariants)) {
                throw new Exception($t["invalid_variants"]);
            }

            $allowedIds = array_map(
                fn($v) => (int)$v["id"],
                $variants
            );

            $userId = $_SESSION["user_id"] ?? null;

            foreach ($submittedVariants as $variantId => $data) {

                if (!is_array($data)) {
                    throw new Exception($t["invalid_variant"]);
                }

                $variantId = (int)$variantId;

                if (!in_array($variantId, $allowedIds, true)) {
                    throw new Exception($t["invalid_variant"]);
                }

                $sku = trim($data["sku"] ?? "");
                $barcode = trim($data["barcode"] ?? "");
                $color = trim($data["color"] ?? "");
                $size = trim($data["size"] ?? "");

                $purchasePrice = $data["purchase_price"] ?? "";
                $salePrice = $data["sale_price"] ?? "";
                $quantity = $data["quantity"] ?? "";
                $minStock = $data["min_stock"] ?? "";

                if (
                    !is_numeric($purchasePrice) ||
                    !is_numeric($salePrice) ||
                    !preg_match('/^\d+$/', (string)$quantity) ||
                    !preg_match('/^\d+$/', (string)$minStock)
                ) {
                    throw new Exception($t["check_prices"]);
                }

                $purchasePrice = (float)$purchasePrice;
                $salePrice = (float)$salePrice;
                $quantity = (int)$quantity;
                $minStock = (int)$minStock;

                if (
                    $purchasePrice < 0 ||
                    $salePrice < 0 ||
                    $quantity < 0 ||
                    $minStock < 0
                ) {
                    throw new Exception($t["negative_values"]);
                }

                if ($barcode !== "") {
                    $check = $pdo->prepare("
                        SELECT id FROM product_variants
                        WHERE barcode = ? AND id != ?
                        LIMIT 1
                    ");
                    $check->execute([$barcode, $variantId]);

                    if ($check->fetchColumn()) {
                        throw new Exception($t["barcode_used"] . $barcode);
                    }
                }

                if ($sku !== "") {
                    $check = $pdo->prepare("
                        SELECT id FROM product_variants
                        WHERE sku = ? AND id != ?
                        LIMIT 1
                    ");
                    $check->execute([$sku, $variantId]);

                    if ($check->fetchColumn()) {
                        throw new Exception($t["sku_used"]);
                    }
                }

                $check = $pdo->prepare("
                    SELECT quantity
                    FROM product_variants
                    WHERE id = ? AND product_id = ?
                    FOR UPDATE
                ");
                $check->execute([$variantId, $id]);

                $oldQuantity = $check->fetchColumn();

                if ($oldQuantity === false) {
                    throw new Exception($t["variant_not_found"]);
                }

                $difference = $quantity - (int)$oldQuantity;

                $stmt = $pdo->prepare("
                    UPDATE product_variants
                    SET sku = ?,
                        barcode = ?,
                        color = ?,
                        size = ?,
                        purchase_price = ?,
                        sale_price = ?,
                        quantity = ?,
                        min_stock = ?,
                        updated_at = NOW()
                    WHERE id = ? AND product_id = ?
                ");

                $stmt->execute([
                    $sku !== "" ? $sku : null,
                    $barcode !== "" ? $barcode : null,
                    $color !== "" ? $color : null,
                    $size !== "" ? $size : null,
                    $purchasePrice,
                    $salePrice,
                    $quantity,
                    $minStock,
                    $variantId,
                    $id
                ]);

                if ($difference !== 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO stock_movements (
                            variant_id, user_id, movement_type,
                            quantity_change, note
                        )
                        VALUES (?, ?, 'adjustment', ?, ?)
                    ");

                    $stmt->execute([
                        $variantId,
                        $userId,
                        $difference,
                        $t["stock_note"] . $name
                    ]);
                }
            }

            if (isset($_POST["add_variant"])) {

                $new = $_POST["new_variant"] ?? [];

                if (!is_array($new)) {
                    throw new Exception($t["check_new_variant"]);
                }

                $sku = trim($new["sku"] ?? "");
                $barcode = trim($new["barcode"] ?? "");
                $color = trim($new["color"] ?? "");
                $size = trim($new["size"] ?? "");

                $purchasePrice = $new["purchase_price"] ?? "";
                $salePrice = $new["sale_price"] ?? "";
                $quantity = $new["quantity"] ?? "";
                $minStock = $new["min_stock"] ?? "";

                if (
                    !is_numeric($purchasePrice) ||
                    !is_numeric($salePrice) ||
                    !preg_match('/^\d+$/', (string)$quantity) ||
                    !preg_match('/^\d+$/', (string)$minStock)
                ) {
                    throw new Exception($t["check_new_variant"]);
                }

                $purchasePrice = (float)$purchasePrice;
                $salePrice = (float)$salePrice;
                $quantity = (int)$quantity;
                $minStock = (int)$minStock;

                if (
                    $purchasePrice < 0 ||
                    $salePrice < 0 ||
                    $quantity < 0 ||
                    $minStock < 0
                ) {
                    throw new Exception($t["negative_values"]);
                }

                if ($barcode !== "") {
                    $check = $pdo->prepare("
                        SELECT id FROM product_variants WHERE barcode = ?
                    ");
                    $check->execute([$barcode]);

                    if ($check->fetchColumn()) {
                        throw new Exception($t["barcode_exists"]);
                    }
                }

                if ($sku !== "") {
                    $check = $pdo->prepare("
                        SELECT id FROM product_variants WHERE sku = ?
                    ");
                    $check->execute([$sku]);

                    if ($check->fetchColumn()) {
                        throw new Exception($t["sku_exists"]);
                    }
                }

                $stmt = $pdo->prepare("
                    INSERT INTO product_variants (
                        product_id, sku, barcode, color, size,
                        purchase_price, sale_price, quantity,
                        min_stock, active
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");

                $stmt->execute([
                    $id,
                    $sku !== "" ? $sku : null,
                    $barcode !== "" ? $barcode : null,
                    $color !== "" ? $color : null,
                    $size !== "" ? $size : null,
                    $purchasePrice,
                    $salePrice,
                    $quantity,
                    $minStock
                ]);

                $newVariantId = (int)$pdo->lastInsertId();

                if ($quantity > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO stock_movements (
                            variant_id, user_id, movement_type,
                            quantity_change, note
                        )
                        VALUES (?, ?, 'purchase', ?, ?)
                    ");

                    $stmt->execute([
                        $newVariantId,
                        $userId,
                        $quantity,
                        $t["new_variant_note"] . $name
                    ]);
                }
            }

            $pdo->commit();

            header("Location: show.php?id=" . $id . "&updated=1");
            exit;

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $exception->getMessage();
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT * FROM product_variants
    WHERE product_id = ? AND active = 1
    ORDER BY id ASC
");
$stmt->execute([$id]);
$variants = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($direction) ?>">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($t["title"]) ?> - SmartStock</title>

<script src="https://unpkg.com/html5-qrcode"></script>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    color: #263238;
    direction: <?= $isArabic ? "rtl" : "ltr" ?>;
    text-align: <?= $isArabic ? "right" : "left" ?>;
}

.container { max-width: 1000px; margin: auto; }

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 20px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 15px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 7px;
}

input, select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
}

input[type="checkbox"] { width: 18px; height: 18px; }

textarea { resize: vertical; min-height: 90px; }

.field { margin-bottom: 15px; }

.variant {
    border: 1px solid #e5e5e5;
    border-radius: 10px;
    padding: 18px;
    margin-bottom: 15px;
}

.variant h3 { margin-top: 0; color: #6c63ff; }

.btn {
    display: inline-block;
    border: 0;
    padding: 12px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
    font-family: inherit;
}

.primary { background: #6c63ff; color: white; }
.secondary { background: #e9eaf5; color: #333; }
.danger { background: #ffe8e8; color: #a00000; }

.error {
    background: #ffe8e8;
    color: #a00000;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.success {
    background: #e5f7ed;
    color: #18834a;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.actions { display: flex; gap: 10px; flex-wrap: wrap; }

.barcode-row {
    display: flex;
    gap: 8px;
    align-items: center;
}

.barcode-row input { flex: 1; min-width: 0; }

.scan-btn {
    flex-shrink: 0;
    background: #eef0ff;
    color: #5148d9;
    border: 1px solid #d8d5ff;
    padding: 10px 13px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 18px;
}

.scan-btn:hover { background: #dedcff; }

.scanner-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0,0,0,.65);
    align-items: center;
    justify-content: center;
    padding: 15px;
}

.scanner-box {
    background: white;
    width: 100%;
    max-width: 500px;
    border-radius: 14px;
    padding: 20px;
}

.scanner-box h2 { margin-top: 0; }

#barcode-reader {
    width: 100%;
    overflow: hidden;
    border-radius: 10px;
}

.scanner-hint {
    color: #666;
    font-size: 14px;
    margin: 12px 0;
}

.scanner-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 12px;
}

@media(max-width: 600px) {
    body { padding: 12px; }
    .card { padding: 15px; }
}
</style>
</head>

<body>

<div class="container">

<h1><?= e($t["heading"]) ?></h1>

<?php if ($error !== ""): ?>
<div class="error"><?= e($error) ?></div>
<?php endif; ?>

<?php if (isset($_GET["variant_disabled"])): ?>
<div class="success"><?= e($t["variant_disabled"]) ?></div>
<?php endif; ?>

<div class="card">

<h2><?= e($t["general"]) ?></h2>

<form method="POST">

<input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
<input type="hidden" name="product_id" value="<?= (int)$id ?>">

<div class="field">
    <label><?= e($t["name"]) ?> *</label>
    <input name="name" required maxlength="150" value="<?= e($product["name"]) ?>">
</div>

<div class="grid">

    <div class="field">
        <label><?= e($t["category"]) ?></label>
        <select name="category_id">
            <option value=""><?= e($t["no_category"]) ?></option>
            <?php foreach ($categories as $category): ?>
            <option
                value="<?= (int)$category["id"] ?>"
                <?= (int)$product["category_id"] === (int)$category["id"] ? "selected" : "" ?>
            >
                <?= e($category["name"]) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label><?= e($t["brand"]) ?></label>
        <input name="brand" value="<?= e($product["brand"]) ?>">
    </div>

</div>

<div class="field">
    <label><?= e($t["description"]) ?></label>
    <textarea name="description"><?= e($product["description"]) ?></textarea>
</div>

</div>

<div class="card">

<h2><?= e($t["variants"]) ?></h2>

<?php if (empty($variants)): ?>
<p><?= e($t["no_variants"]) ?></p>
<?php endif; ?>

<?php foreach ($variants as $variant): ?>

<div class="variant">

<h3><?= e($t["variant"]) ?> #<?= (int)$variant["id"] ?></h3>

<div class="grid">

    <div class="field">
        <label><?= e($t["barcode"]) ?></label>
        <div class="barcode-row">
            <input
                id="barcode-<?= (int)$variant["id"] ?>"
                name="variants[<?= (int)$variant["id"] ?>][barcode]"
                value="<?= e($variant["barcode"]) ?>"
            >
            <button
                type="button"
                class="scan-btn"
                onclick="startBarcodeScanner('barcode-<?= (int)$variant["id"] ?>')"
                title="<?= e($t["scan"]) ?>"
            >📷</button>
        </div>
    </div>

    <div class="field">
        <label><?= e($t["sku"]) ?></label>
        <input name="variants[<?= (int)$variant["id"] ?>][sku]" value="<?= e($variant["sku"]) ?>">
    </div>

    <div class="field">
        <label><?= e($t["color"]) ?></label>
        <input name="variants[<?= (int)$variant["id"] ?>][color]" value="<?= e($variant["color"]) ?>">
    </div>

    <div class="field">
        <label><?= e($t["size"]) ?></label>
        <input name="variants[<?= (int)$variant["id"] ?>][size]" value="<?= e($variant["size"]) ?>">
    </div>

    <div class="field">
        <label><?= e($t["purchase_price"]) ?></label>
        <input type="number" min="0" step="0.01" required name="variants[<?= (int)$variant["id"] ?>][purchase_price]" value="<?= e($variant["purchase_price"]) ?>">
    </div>

    <div class="field">
        <label><?= e($t["sale_price"]) ?></label>
        <input type="number" min="0" step="0.01" required name="variants[<?= (int)$variant["id"] ?>][sale_price]" value="<?= e($variant["sale_price"]) ?>">
    </div>

    <div class="field">
        <label><?= e($t["quantity"]) ?></label>
        <input type="number" min="0" required name="variants[<?= (int)$variant["id"] ?>][quantity]" value="<?= (int)$variant["quantity"] ?>">
    </div>

    <div class="field">
        <label><?= e($t["min_stock"]) ?></label>
        <input type="number" min="0" required name="variants[<?= (int)$variant["id"] ?>][min_stock]" value="<?= (int)$variant["min_stock"] ?>">
    </div>

</div>

<button
    type="submit"
    formaction="deactivate_variant.php"
    formmethod="POST"
    formnovalidate
    name="variant_id"
    value="<?= (int)$variant["id"] ?>"
    onclick="return confirm(<?= e(json_encode($t["confirm_deactivate"], JSON_UNESCAPED_UNICODE)) ?>);"
    class="btn danger"
>
    <?= e($t["deactivate"]) ?>
</button>

</div>

<?php endforeach; ?>

<hr style="margin:25px 0;border:0;border-top:1px solid #eee;">

<h2><?= e($t["add_variant_title"]) ?></h2>

<label style="display:flex;align-items:center;gap:10px;margin-bottom:20px;">
    <input type="checkbox" name="add_variant" value="1" style="width:18px;height:18px;">
    <?= e($t["add_variant"]) ?>
</label>

<div class="grid">

    <div class="field">
        <label><?= e($t["barcode"]) ?></label>
        <div class="barcode-row">
            <input id="barcode-new" name="new_variant[barcode]">
            <button
                type="button"
                class="scan-btn"
                onclick="startBarcodeScanner('barcode-new')"
                title="<?= e($t["scan"]) ?>"
            >📷</button>
        </div>
    </div>

    <div class="field">
        <label><?= e($t["sku"]) ?></label>
        <input name="new_variant[sku]">
    </div>

    <div class="field">
        <label><?= e($t["color"]) ?></label>
        <input name="new_variant[color]">
    </div>

    <div class="field">
        <label><?= e($t["size"]) ?></label>
        <input name="new_variant[size]">
    </div>

    <div class="field">
        <label><?= e($t["purchase_price"]) ?></label>
        <input type="number" min="0" step="0.01" name="new_variant[purchase_price]">
    </div>

    <div class="field">
        <label><?= e($t["sale_price"]) ?></label>
        <input type="number" min="0" step="0.01" name="new_variant[sale_price]">
    </div>

    <div class="field">
        <label><?= e($t["initial_quantity"]) ?></label>
        <input type="number" min="0" name="new_variant[quantity]">
    </div>

    <div class="field">
        <label><?= e($t["min_stock"]) ?></label>
        <input type="number" min="0" name="new_variant[min_stock]">
    </div>

</div>

<div class="actions">

    <button type="submit" class="btn primary">
        <?= e($t["save"]) ?>
    </button>

    <a href="show.php?id=<?= (int)$id ?>" class="btn secondary">
        <?= e($t["cancel"]) ?>
    </a>

</div>

</form>

</div>
</div>

<!-- Scanner modal -->
<div class="scanner-modal" id="scannerModal">
    <div class="scanner-box">
        <h2><?= e($t["scanner_title"]) ?></h2>
        <p class="scanner-hint"><?= e($t["scanner_hint"]) ?></p>

        <div id="barcode-reader"></div>

        <div class="scanner-actions">
            <button type="button" class="btn secondary" onclick="stopBarcodeScanner()">
                <?= e($t["close"]) ?>
            </button>
        </div>
    </div>
</div>

<script>
let html5QrCode = null;
let targetBarcodeInput = null;
let scannerRunning = false;

async function startBarcodeScanner(inputId) {
    const input = document.getElementById(inputId);

    if (!input) return;

    targetBarcodeInput = input;

    document.getElementById("scannerModal").style.display = "flex";

    if (typeof Html5Qrcode === "undefined") {
        alert("<?= e($t["camera_error"]) ?>");
        document.getElementById("scannerModal").style.display = "none";
        return;
    }

    try {
        html5QrCode = new Html5Qrcode("barcode-reader");

        await html5QrCode.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: { width: 280, height: 150 },
                aspectRatio: 1.777
            },
            async (decodedText) => {
                if (!targetBarcodeInput) return;

                targetBarcodeInput.value = decodedText;
                targetBarcodeInput.dispatchEvent(new Event("input", { bubbles: true }));
                targetBarcodeInput.dispatchEvent(new Event("change", { bubbles: true }));

                await stopBarcodeScanner();
            },
            () => {}
        );

        scannerRunning = true;

    } catch (error) {
        console.error(error);
        alert("<?= e($t["camera_error"]) ?>");
        await stopBarcodeScanner();
    }
}

async function stopBarcodeScanner() {
    if (html5QrCode && scannerRunning) {
        try {
            await html5QrCode.stop();
            await html5QrCode.clear();
        } catch (error) {
            console.error(error);
        }
    } else if (html5QrCode) {
        try {
            await html5QrCode.clear();
        } catch (error) {
            console.error(error);
        }
    }

    html5QrCode = null;
    scannerRunning = false;
    targetBarcodeInput = null;

    document.getElementById("scannerModal").style.display = "none";
}

document.getElementById("scannerModal").addEventListener("click", function(event) {
    if (event.target === this) {
        stopBarcodeScanner();
    }
});
</script>

</body>
</html>
