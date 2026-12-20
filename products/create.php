<?php
require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");
require_once __DIR__ . "/../includes/languages.php";

$isArabic = $lang === "ar";

$translations = [
    "fr" => [
        "title" => "Ajouter un produit",
        "subtitle" => "Ajoutez les informations du produit et ses variantes.",
        "product_info" => "Informations du produit",
        "product_name" => "Nom du produit",
        "category" => "Catégorie",
        "choose_category" => "Choisir une catégorie",
        "brand" => "Marque",
        "description" => "Description",
        "product_image" => "Image du produit",
        "take_photo" => "Prendre une photo",
        "image_help" => "Image facultative. JPG, PNG ou WebP (5 Mo maximum).",
        "image_error" => "Image invalide. Choisissez JPG, PNG ou WebP de 5 Mo maximum.",
        "image_upload_error" => "Impossible d'envoyer l'image. Vérifiez la configuration Cloudinary.",
        "variants" => "Variantes du produit",
        "variants_help" => "Chaque variante peut avoir sa propre couleur, taille, prix, quantité et code-barres.",
        "variant" => "Variante",
        "color" => "Couleur",
        "size" => "Taille",
        "barcode" => "Code-barres",
        "barcode_placeholder" => "Scanner ou saisir le code",
        "scan_camera" => "Scanner avec caméra",
        "scan_image" => "Choisir une image",
        "purchase_price" => "Prix d'achat (DH)",
        "sale_price" => "Prix de vente (DH)",
        "sale_price_optional" => "Facultatif",
        "quantity" => "Quantité initiale",
        "min_stock" => "Seuil d'alerte",
        "add_variant" => "+ Ajouter une variante",
        "save" => "Enregistrer le produit",
        "cancel" => "Annuler",
        "scanner_title" => "Scanner le code-barres",
        "scanner_help" => "Placez le code entier devant la caméra, bien éclairé et net.",
        "camera_preparing" => "Préparation de la caméra...",
        "camera_opening" => "Ouverture de la caméra...",
        "camera_active" => "Caméra activée. Approchez le code et gardez-le net.",
        "camera_error" => "Impossible de lire ou démarrer la caméra : ",
        "close" => "Fermer",
        "remove" => "Supprimer",
        "white" => "Blanc",
        "sizes_example" => "M, L, XL",
        "invalid_request" => "Requête invalide. Actualisez la page.",
        "name_required" => "Le nom du produit est obligatoire.",
        "invalid_variants" => "Les données des variantes sont invalides.",
        "barcode_required" => "Le code-barres est obligatoire.",
        "check_values" => "Vérifiez les prix, les quantités et le code-barres.",
        "invalid_category" => "Catégorie invalide.",
        "duplicate_barcode" => "Ce code-barres existe déjà.",
        "general_error" => "Une erreur est survenue. Vérifiez les informations.",
        "library_error" => "La bibliothèque de lecture n'est pas chargée.",
        "library_missing" => "La bibliothèque Scanner n'est pas chargée. Vérifiez Internet.",
        "reading" => "Lecture en cours...",
        "detected" => "Code détecté : ",
        "not_detected" => "Code non détecté. Essayez une image nette, bien éclairée et cadrée.",
        "camera_detected" => "Code détecté : "
    ],

    "ar" => [
        "title" => "إضافة منتج",
        "subtitle" => "أدخل معلومات المنتج والأنواع الخاصة به.",
        "product_info" => "معلومات المنتج",
        "product_name" => "اسم المنتج",
        "category" => "الفئة",
        "choose_category" => "اختر فئة",
        "brand" => "الماركة",
        "description" => "الوصف",
        "product_image" => "صورة المنتج",
        "take_photo" => "التقاط صورة بالكاميرا",
        "image_help" => "الصورة اختيارية. JPG أو PNG أو WebP (5 ميغابايت كحد أقصى).",
        "image_error" => "الصورة غير صالحة. اختر JPG أو PNG أو WebP بحجم لا يتجاوز 5 ميغابايت.",
        "image_upload_error" => "تعذر رفع الصورة. تحقق من إعدادات Cloudinary.",
        "variants" => "أنواع المنتج",
        "variants_help" => "يمكن أن يكون لكل نوع لون ومقاس وسعر وكمية ورمز شريطي خاص به.",
        "variant" => "النوع",
        "color" => "اللون",
        "size" => "المقاس",
        "barcode" => "الباركود",
        "barcode_placeholder" => "امسح الباركود أو أدخل الرمز",
        "scan_camera" => "المسح بالكاميرا",
        "scan_image" => "اختيار صورة",
        "purchase_price" => "ثمن الشراء (درهم)",
        "sale_price" => "ثمن البيع (درهم)",
        "sale_price_optional" => "اختياري",
        "quantity" => "الكمية الأولية",
        "min_stock" => "حد التنبيه",
        "add_variant" => "+ إضافة نوع آخر",
        "save" => "حفظ المنتج",
        "cancel" => "إلغاء",
        "scanner_title" => "مسح الباركود",
        "scanner_help" => "ضع الرمز كاملاً أمام الكاميرا مع توفير إضاءة جيدة ووضوح الصورة.",
        "camera_preparing" => "جاري تحضير الكاميرا...",
        "camera_opening" => "جاري فتح الكاميرا...",
        "camera_active" => "الكاميرا تعمل. قرّب الرمز وحافظ على وضوحه.",
        "camera_error" => "تعذر تشغيل الكاميرا أو قراءة الرمز: ",
        "close" => "إغلاق",
        "remove" => "حذف",
        "white" => "أبيض",
        "sizes_example" => "M, L, XL",
        "invalid_request" => "طلب غير صالح. يرجى تحديث الصفحة.",
        "name_required" => "اسم المنتج مطلوب.",
        "invalid_variants" => "بيانات أنواع المنتج غير صالحة.",
        "barcode_required" => "الباركود مطلوب.",
        "check_values" => "يرجى التحقق من الأسعار والكميات والباركود.",
        "invalid_category" => "الفئة غير صالحة.",
        "duplicate_barcode" => "هذا الباركود موجود بالفعل.",
        "general_error" => "حدث خطأ. يرجى التحقق من المعلومات.",
        "library_error" => "مكتبة قراءة الباركود غير محملة.",
        "library_missing" => "مكتبة الماسح غير محملة. تحقق من اتصال الإنترنت.",
        "reading" => "جاري قراءة الباركود...",
        "detected" => "تم التعرف على الرمز: ",
        "not_detected" => "لم يتم التعرف على الرمز. جرب صورة واضحة ومضاءة جيداً.",
        "camera_detected" => "تم التعرف على الرمز: "
    ]
];

$tr = $translations[$lang];

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

$categories = $pdo->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {

        $error = $tr["invalid_request"];

    } else {

        $name = trim($_POST["name"] ?? "");
        $brand = trim($_POST["brand"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $categoryId = $_POST["category_id"] ?? "";

        $colors = $_POST["color"] ?? [];
        $sizes = $_POST["size"] ?? [];
        $barcodes = $_POST["barcode"] ?? [];
        $purchasePrices = $_POST["purchase_price"] ?? [];
        $salePrices = $_POST["sale_price"] ?? [];
        $quantities = $_POST["quantity"] ?? [];
        $minStocks = $_POST["min_stock"] ?? [];

        if ($name === "") {

            $error = $tr["name_required"];

        } elseif (
            !is_array($barcodes) || count($barcodes) === 0 ||
            !is_array($colors) || !is_array($sizes) ||
            !is_array($purchasePrices) || !is_array($salePrices) ||
            !is_array($quantities) || !is_array($minStocks)
        ) {

            $error = $tr["invalid_variants"];

        } else {

            $variants = [];
            $valid = true;

            foreach ($barcodes as $i => $barcodeValue) {

                $barcode = trim((string)$barcodeValue);
                $color = trim((string)($colors[$i] ?? ""));
                $size = trim((string)($sizes[$i] ?? ""));
                $purchase = $purchasePrices[$i] ?? "";
                $sale = trim((string)($salePrices[$i] ?? ""));
                $quantity = $quantities[$i] ?? "";
                $minStock = $minStocks[$i] ?? "2";

                if ($barcode === "") {
                    $error = $tr["barcode_required"];
                    $valid = false;
                    break;
                }

                $saleIsValid = (
                    $sale === "" ||
                    (is_numeric($sale) && (float)$sale >= 0 && (float)$sale <= 99999999.99)
                );

                if (
                    !is_numeric($purchase) ||
                    !$saleIsValid ||
                    !is_numeric($quantity) || !ctype_digit((string)$quantity) ||
                    !is_numeric($minStock) || !ctype_digit((string)$minStock) ||
                    (float)$purchase < 0 ||
                    (float)$purchase > 99999999.99 ||
                    strlen($barcode) > 100
                ) {

                    $error = $tr["check_values"];
                    $valid = false;
                    break;
                }

                $variants[] = [
                    "barcode" => $barcode,
                    "color" => $color,
                    "size" => $size,
                    "purchase_price" => (float)$purchase,
                    "sale_price" => $sale === "" ? null : (float)$sale,
                    "quantity" => (int)$quantity,
                    "min_stock" => (int)$minStock
                ];
            }

            if ($valid) {

                $cloudinary = null;
                $uploadedPublicId = null;
                $imageWasUploaded = false;

                try {

                    $categoryId = $categoryId === ""
                        ? null
                        : filter_var($categoryId, FILTER_VALIDATE_INT);

                    if ($categoryId === false) {
                        throw new RuntimeException($tr["invalid_category"]);
                    }

                    if ($categoryId !== null) {

                        $checkCategory = $pdo->prepare(
                            "SELECT id FROM categories WHERE id = ?"
                        );

                        $checkCategory->execute([$categoryId]);

                        if (!$checkCategory->fetchColumn()) {
                            throw new RuntimeException($tr["invalid_category"]);
                        }
                    }

                    $imageUrl = null;

                    if (isset($_FILES["product_image"])) {

                        $image = $_FILES["product_image"];

                        if ($image["error"] !== UPLOAD_ERR_NO_FILE) {

                            if ($image["error"] !== UPLOAD_ERR_OK) {
                                throw new RuntimeException($tr["image_error"]);
                            }

                            if (
                                !is_uploaded_file($image["tmp_name"]) ||
                                $image["size"] > 5 * 1024 * 1024
                            ) {
                                throw new RuntimeException($tr["image_error"]);
                            }

                            $finfo = new finfo(FILEINFO_MIME_TYPE);
                            $mimeType = $finfo->file($image["tmp_name"]);

                            $allowedTypes = [
                                "image/jpeg",
                                "image/png",
                                "image/webp"
                            ];

                            if (!in_array($mimeType, $allowedTypes, true)) {
                                throw new RuntimeException($tr["image_error"]);
                            }

                            $cloudinary = require __DIR__ . "/../config/cloudinary.php";

                            $uploadResult = $cloudinary->uploadApi()->upload(
                                $image["tmp_name"],
                                [
                                    "folder" => "smartstock/products",
                                    "resource_type" => "image"
                                ]
                            );

                            $imageUrl = $uploadResult["secure_url"] ?? null;
                            $uploadedPublicId = $uploadResult["public_id"] ?? null;

                            if (!$imageUrl || !$uploadedPublicId) {
                                throw new RuntimeException($tr["image_upload_error"]);
                            }

                            $imageWasUploaded = true;
                        }
                    }

                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("
                        INSERT INTO products
                        (category_id, name, brand, description, image_url)
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $categoryId,
                        $name,
                        $brand !== "" ? $brand : null,
                        $description !== "" ? $description : null,
                        $imageUrl
                    ]);

                    $productId = (int)$pdo->lastInsertId();

                    $variantStmt = $pdo->prepare("
                        INSERT INTO product_variants
                        (product_id, barcode, color, size, purchase_price, sale_price, quantity, min_stock)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $movementStmt = $pdo->prepare("
                        INSERT INTO stock_movements
                        (variant_id, user_id, movement_type, quantity_change, note)
                        VALUES (?, ?, 'purchase', ?, ?)
                    ");

                    $currentUserId = isset($_SESSION["user_id"])
                        ? (int)$_SESSION["user_id"]
                        : null;

                    foreach ($variants as $variant) {

                        $variantStmt->execute([
                            $productId,
                            $variant["barcode"],
                            $variant["color"] !== "" ? $variant["color"] : null,
                            $variant["size"] !== "" ? $variant["size"] : null,
                            $variant["purchase_price"],
                            $variant["sale_price"],
                            $variant["quantity"],
                            $variant["min_stock"]
                        ]);

                        $variantId = (int)$pdo->lastInsertId();

                        if ($variant["quantity"] > 0) {

                            $movementStmt->execute([
                                $variantId,
                                $currentUserId,
                                $variant["quantity"],
                                "Stock initial : " . $name
                            ]);
                        }
                    }

                    $pdo->commit();

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    header("Location: index.php?added=1");
                    exit;

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if ($cloudinary && $uploadedPublicId && $imageWasUploaded) {
                        try {
                            $cloudinary->uploadApi()->destroy(
                                $uploadedPublicId,
                                ["resource_type" => "image"]
                            );
                        } catch (Throwable $deleteError) {
                            error_log($deleteError->getMessage());
                        }
                    }

                    if ($e instanceof PDOException && $e->getCode() === "23000") {

                        $error = $tr["duplicate_barcode"];

                    } else {

                        error_log($e->getMessage());

                        if ($e instanceof RuntimeException) {
                            $error = $e->getMessage();
                        } else {
                            $error = $tr["general_error"];
                        }
                    }
                }
            }
        }
    }
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$jsTranslations = json_encode(
    $tr,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($direction) ?>">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= e($tr["title"]) ?> | SmartStock</title>

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
.form-container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 20px;
}

.form-card {
    background: #fff;
    padding: 25px;
    border-radius: 14px;
    margin-bottom: 22px;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(220px,1fr));
    gap: 16px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.field input,
.field select,
.field textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-sizing: border-box;
    text-align: inherit;
}

.field input[type="file"] {
    background: #fafafa;
}

.help-text {
    color: #777;
    font-size: 13px;
}

/* تصميم خانة صورة المنتج */
.product-image-box {
    margin-top: 8px;
    padding: 24px;
    border: 2px dashed #c9c5ff;
    border-radius: 16px;
    background: linear-gradient(145deg, #faf9ff, #f4f2ff);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 13px;
    transition: .2s ease;
}

.product-image-box:hover {
    border-color: #6c63ff;
    background: #f5f3ff;
}

.product-image-icon {
    width: 65px;
    height: 65px;
    border-radius: 50%;
    background: #eceaff;
    color: #6c63ff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 27px;
}

.product-image-box strong {
    color: #333;
    font-size: 16px;
}

.product-image-box input[type="file"] {
    width: 100%;
    max-width: 360px;
    padding: 10px;
    background: white;
    border: 1px solid #e3e0ff;
    border-radius: 9px;
    font-size: 13px;
}

.image-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    width: 100%;
}

.image-actions button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 43px;
}

.image-preview {
    display: none;
    width: 200px;
    height: 170px;
    max-width: 100%;
    margin-top: 8px;
    object-fit: contain;
    background: white;
    border: 2px solid #e7e4ff;
    border-radius: 12px;
    padding: 6px;
}

.variant {
    border: 1px solid #e5e5e5;
    padding: 18px;
    border-radius: 10px;
    margin-top: 15px;
}

.variant-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.primary-button,
.secondary-button,
.remove-button {
    border: 0;
    padding: 11px 16px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.primary-button {
    background: #6c63ff;
    color: white;
}

.secondary-button {
    background: #eeeaff;
    color: #5148d8;
}

.remove-button {
    background: #ffe8e8;
    color: #c62828;
}

.error-message {
    background: #ffe8e8;
    color: #a51d1d;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
}

.actions,
.barcode-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.actions {
    margin-top: 20px;
}

.barcode-buttons {
    margin-top: 5px;
}

#scanner-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.85);
    z-index: 9999;
    padding: 20px;
    align-items: center;
    justify-content: center;
}

.scanner-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    width: 100%;
    max-width: 560px;
    max-height: 95vh;
    overflow: auto;
    text-align: <?= $isArabic ? "right" : "left" ?>;
}

#barcode-reader {
    width: 100%;
    margin-top: 15px;
    min-height: 240px;
}

#barcode-reader video {
    width: 100% !important;
    max-height: 65vh;
    object-fit: contain;
}

.scanner-message {
    color: #555;
    font-size: 14px;
}

@media(max-width:600px) {
    .form-container {
        padding: 12px;
        margin: 15px auto;
    }

    .form-card {
        padding: 16px;
    }

    .product-image-box {
        padding: 16px;
    }

    .image-actions {
        flex-direction: column;
    }

    .image-actions button {
        width: 100%;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . "/../includes/sidebar.php"; ?>

<main class="ss-with-sidebar">

<div class="form-container">

    <h1><?= e($tr["title"]) ?></h1>

    <p><?= e($tr["subtitle"]) ?></p>

    <?php if ($error !== ""): ?>
        <div class="error-message"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="product-form" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION["csrf_token"]) ?>"
        >

        <div class="form-card">

            <h2><?= e($tr["product_info"]) ?></h2>

            <div class="form-grid">

                <div class="field">
                    <label><?= e($tr["product_name"]) ?> *</label>
                    <input
                        type="text"
                        name="name"
                        required
                        maxlength="150"
                        value="<?= e($_POST["name"] ?? "") ?>"
                    >
                </div>

                <div class="field">
                    <label><?= e($tr["category"]) ?></label>
                    <select name="category_id">
                        <option value="">
                            <?= e($tr["choose_category"]) ?>
                        </option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category["id"] ?>"
                                <?= (string)($_POST["category_id"] ?? "") === (string)$category["id"] ? "selected" : "" ?>
                            >
                                <?= e($category["name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label><?= e($tr["brand"]) ?></label>
                    <input
                        type="text"
                        name="brand"
                        maxlength="100"
                        value="<?= e($_POST["brand"] ?? "") ?>"
                    >
                </div>

            </div>

            <div class="field" style="margin-top:16px">
                <label><?= e($tr["description"]) ?></label>
                <textarea name="description" rows="3"><?= e($_POST["description"] ?? "") ?></textarea>
            </div>

            <!-- صورة المنتج -->
            <div class="field" style="margin-top:16px">

                <label for="product-image">
                    <?= e($tr["product_image"]) ?>
                </label>

                <div class="product-image-box">

                    <div class="product-image-icon">
                        <i class="fa-solid fa-image"></i>
                    </div>

                    <strong>
                        <?= $isArabic ? "أضف صورة المنتج" : "Ajouter une image du produit" ?>
                    </strong>

                    <span class="help-text">
                        <?= e($tr["image_help"]) ?>
                    </span>

                    <div class="image-actions">

                        <button
                            type="button"
                            class="secondary-button"
                            id="take-product-photo"
                        >
                            <i class="fa-solid fa-camera"></i>
                            <?= e($tr["take_photo"]) ?>
                        </button>

                    </div>

                    <input
                        type="file"
                        name="product_image"
                        id="product-image"
                        accept="image/jpeg,image/png,image/webp"
                    >

                    <img
                        id="image-preview"
                        class="image-preview"
                        alt="Product preview"
                    >

                </div>

            </div>

        </div>

        <div class="form-card">

            <h2><?= e($tr["variants"]) ?></h2>
            <p><?= e($tr["variants_help"]) ?></p>

            <div id="variants-container">

                <div class="variant">

                    <div class="variant-title">
                        <h3><?= e($tr["variant"]) ?> 1</h3>
                    </div>

                    <div class="form-grid">

                        <div class="field">
                            <label><?= e($tr["color"]) ?></label>
                            <input type="text" name="color[]" placeholder="<?= e($tr["white"]) ?>">
                        </div>

                        <div class="field">
                            <label><?= e($tr["size"]) ?></label>
                            <input type="text" name="size[]" placeholder="<?= e($tr["sizes_example"]) ?>">
                        </div>

                        <div class="field">
                            <label><?= e($tr["barcode"]) ?> *</label>

                            <input
                                type="text"
                                name="barcode[]"
                                required
                                placeholder="<?= e($tr["barcode_placeholder"]) ?>"
                            >

                            <div class="barcode-buttons">
                                <button type="button" class="secondary-button scan-camera">
                                    <?= e($tr["scan_camera"]) ?>
                                </button>

                                <button type="button" class="secondary-button scan-image">
                                    <?= e($tr["scan_image"]) ?>
                                </button>

                                <input type="file" class="barcode-image" accept="image/*" hidden>
                            </div>
                        </div>

                        <div class="field">
                            <label><?= e($tr["purchase_price"]) ?> *</label>
                            <input type="number" name="purchase_price[]" min="0" step="0.01" required>
                        </div>

                        <div class="field">
                            <label>
                                <?= e($tr["sale_price"]) ?>
                                <span class="help-text">(<?= e($tr["sale_price_optional"]) ?>)</span>
                            </label>
                            <input type="number" name="sale_price[]" min="0" step="0.01">
                        </div>

                        <div class="field">
                            <label><?= e($tr["quantity"]) ?> *</label>
                            <input type="number" name="quantity[]" min="0" step="1" value="0" required>
                        </div>

                        <div class="field">
                            <label><?= e($tr["min_stock"]) ?></label>
                            <input type="number" name="min_stock[]" min="0" step="1" value="2" required>
                        </div>

                    </div>
                </div>

            </div>

            <button
                type="button"
                class="secondary-button"
                id="add-variant"
                style="margin-top:18px"
            >
                <?= e($tr["add_variant"]) ?>
            </button>

        </div>

        <div class="actions">

            <button type="submit" class="primary-button">
                <?= e($tr["save"]) ?>
            </button>

            <a href="index.php" class="secondary-button">
                <?= e($tr["cancel"]) ?>
            </a>

        </div>

    </form>

</div>
</main>

<div id="scanner-modal">
    <div class="scanner-box">

        <h3><?= e($tr["scanner_title"]) ?></h3>

        <p class="scanner-message">
            <?= e($tr["scanner_help"]) ?>
        </p>

        <div id="barcode-reader"></div>

        <p id="scanner-message" class="scanner-message">
            <?= e($tr["camera_preparing"]) ?>
        </p>

        <button type="button" id="close-scanner" class="secondary-button">
            <?= e($tr["close"]) ?>
        </button>

    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
const T = <?= $jsTranslations ?>;

const container = document.getElementById("variants-container");
const addButton = document.getElementById("add-variant");
const scannerModal = document.getElementById("scanner-modal");
const scannerMessage = document.getElementById("scanner-message");
const closeScannerButton = document.getElementById("close-scanner");

const productImageInput = document.getElementById("product-image");
const imagePreview = document.getElementById("image-preview");
const takePhotoButton = document.getElementById("take-product-photo");

let previewUrl = null;

// تصوير صورة المنتج مباشرة بالكاميرا
takePhotoButton.addEventListener("click", () => {
    productImageInput.setAttribute("capture", "environment");
    productImageInput.click();
});

// اختيار صورة من الجهاز أو المعرض
productImageInput.addEventListener("click", () => {
    // لا نغيّر capture هنا حتى يبقى اختيار المعرض متاحاً
});

// معاينة صورة المنتج
productImageInput.addEventListener("change", () => {

    const file = productImageInput.files[0];

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    if (!file) {
        imagePreview.style.display = "none";
        imagePreview.removeAttribute("src");
        return;
    }

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
        alert(T.image_error);
        productImageInput.value = "";
        imagePreview.style.display = "none";
        imagePreview.removeAttribute("src");
        return;
    }

    previewUrl = URL.createObjectURL(file);
    imagePreview.src = previewUrl;
    imagePreview.style.display = "block";
});

// أنواع الأكواد المدعومة في html5-qrcode 2.3.8
const supportedFormats = Html5QrcodeSupportedFormats;

const formatNames = [
    "EAN_13",
    "EAN_8",
    "UPC_A",
    "UPC_E",
    "UPC_EAN_EXTENSION",
    "CODE_128",
    "CODE_39",
    "CODE_93",
    "CODABAR",
    "ITF",
    "DATA_MATRIX",
    "QR_CODE",
    "AZTEC",
    "PDF_417",
    "MAXICODE",
    "RSS_14",
    "RSS_EXPANDED"
];

const barcodeFormats = formatNames
    .filter(name => supportedFormats[name] !== undefined)
    .map(name => supportedFormats[name]);

let html5Scanner = null;
let activeBarcodeInput = null;
let scannerRunning = false;
let scannerStarting = false;

function createScanner() {
    return new Html5Qrcode("barcode-reader", {
        formatsToSupport: barcodeFormats,
        verbose: false
    });
}

function fillBarcode(input, value) {

    if (!input) return;

    input.value = value;

    input.dispatchEvent(new Event("input", {
        bubbles: true
    }));

    input.dispatchEvent(new Event("change", {
        bubbles: true
    }));
}

function updateVariantTitles() {

    container.querySelectorAll(".variant").forEach((variant, index) => {

        const title = variant.querySelector("h3");

        if (title) {
            title.textContent = T.variant + " " + (index + 1);
        }
    });
}

function createVariantHtml() {

    return `
    <div class="variant-title">
        <h3></h3>
        <button type="button" class="remove-button">${T.remove}</button>
    </div>

    <div class="form-grid">

        <div class="field">
            <label>${T.color}</label>
            <input type="text" name="color[]" placeholder="${T.white}">
        </div>

        <div class="field">
            <label>${T.size}</label>
            <input type="text" name="size[]" placeholder="${T.sizes_example}">
        </div>

        <div class="field">
            <label>${T.barcode} *</label>

            <input
                type="text"
                name="barcode[]"
                required
                placeholder="${T.barcode_placeholder}"
            >

            <div class="barcode-buttons">
                <button type="button" class="secondary-button scan-camera">
                    ${T.scan_camera}
                </button>

                <button type="button" class="secondary-button scan-image">
                    ${T.scan_image}
                </button>

                <input type="file" class="barcode-image" accept="image/*" hidden>
            </div>
        </div>

        <div class="field">
            <label>${T.purchase_price} *</label>
            <input type="number" name="purchase_price[]" min="0" step="0.01" required>
        </div>

        <div class="field">
            <label>${T.sale_price} <span class="help-text">(${T.sale_price_optional})</span></label>
            <input type="number" name="sale_price[]" min="0" step="0.01">
        </div>

        <div class="field">
            <label>${T.quantity} *</label>
            <input type="number" name="quantity[]" min="0" step="1" value="0" required>
        </div>

        <div class="field">
            <label>${T.min_stock}</label>
            <input type="number" name="min_stock[]" min="0" step="1" value="2" required>
        </div>

    </div>`;
}

// إضافة نوع جديد
addButton.addEventListener("click", () => {

    const variant = document.createElement("div");

    variant.className = "variant";
    variant.innerHTML = createVariantHtml();

    container.appendChild(variant);

    updateVariantTitles();
});

// أزرار المتغيرات
container.addEventListener("click", async (event) => {

    const variant = event.target.closest(".variant");

    if (!variant) return;

    if (event.target.classList.contains("remove-button")) {

        variant.remove();
        updateVariantTitles();

        return;
    }

    if (event.target.classList.contains("scan-image")) {

        variant.querySelector(".barcode-image").click();

        return;
    }

    if (event.target.classList.contains("scan-camera")) {

        const input = variant.querySelector('input[name="barcode[]"]');

        await startScanner(input);
    }
});

// قراءة الباركود من صورة
container.addEventListener("change", async (event) => {

    if (!event.target.classList.contains("barcode-image")) return;

    const file = event.target.files[0];

    if (!file) return;

    const variant = event.target.closest(".variant");
    const input = variant.querySelector('input[name="barcode[]"]');

    let imageScanner = null;

    try {

        if (typeof Html5Qrcode === "undefined") {
            throw new Error(T.library_error);
        }

        input.placeholder = T.reading;

        imageScanner = createScanner();

        const result = await imageScanner.scanFile(file, true);

        fillBarcode(input, result);

        alert(T.detected + result);

    } catch (error) {

        console.error(error);

        alert(T.not_detected);

    } finally {

        if (imageScanner) {
            try {
                await imageScanner.clear();
            } catch (error) {
                console.warn(error);
            }
        }

        input.placeholder = T.barcode_placeholder;
        event.target.value = "";
    }
});

// تشغيل الكاميرا
async function startScanner(input) {

    if (typeof Html5Qrcode === "undefined") {
        alert(T.library_missing);
        return;
    }

    if (scannerRunning || scannerStarting) return;

    scannerStarting = true;
    activeBarcodeInput = input;

    scannerModal.style.display = "flex";
    scannerMessage.textContent = T.camera_opening;

    try {

        html5Scanner = createScanner();

        await html5Scanner.start(

            { facingMode: "environment" },

            {
                fps: 15,
                disableFlip: false
            },

            async (decodedText) => {

                if (!activeBarcodeInput) return;

                const targetInput = activeBarcodeInput;

                fillBarcode(targetInput, decodedText);

                scannerMessage.textContent = T.camera_detected + decodedText;

                await stopScanner();

                alert(T.detected + decodedText);
            },

            () => {}
        );

        scannerRunning = true;

        scannerMessage.textContent = T.camera_active;

    } catch (error) {

        console.error(error);

        scannerMessage.textContent =
            T.camera_error + (error.message || error);

        await stopScanner();

    } finally {

        scannerStarting = false;
    }
}

// إيقاف الكاميرا
async function stopScanner() {

    if (html5Scanner) {

        try {
            if (scannerRunning) {
                await html5Scanner.stop();
            }
        } catch (error) {
            console.warn(error);
        }

        try {
            await html5Scanner.clear();
        } catch (error) {
            console.warn(error);
        }
    }

    html5Scanner = null;
    scannerRunning = false;
    scannerStarting = false;
    activeBarcodeInput = null;

    scannerModal.style.display = "none";
}

closeScannerButton.addEventListener("click", stopScanner);

scannerModal.addEventListener("click", (event) => {

    if (event.target === scannerModal) {
        stopScanner();
    }
});

updateVariantTitles();
</script>

</body>
</html>
