<?php

require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

require_once __DIR__ . "/../includes/languages.php";

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$currentUser = getCurrentUser();
$csrfToken = $_SESSION["csrf_token"];

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$translations = [
    "fr" => [
        "title" => "Nouvelle vente",
        "description" => "Rechercher les produits et saisir leur prix de vente réel.",
        "search" => "Rechercher un produit",
        "search_placeholder" => "Nom du produit ou code-barres...",
        "camera" => "Scanner avec la caméra",
        "search_help" => "Écris le nom, utilise un lecteur ou clique sur la caméra.",
        "search_start" => "Recherche un produit pour commencer.",
        "searching" => "Recherche en cours...",
        "no_products" => "Aucun produit trouvé.",
        "search_error" => "Une erreur est survenue pendant la recherche.",
        "cart" => "Panier de vente",
        "empty_cart" => "Le panier est vide.",
        "total" => "Total à payer",
        "confirm_sale" => "Confirmer la vente",
        "clear_cart" => "Vider le panier",
        "scanner_title" => "Scanner un code-barres",
        "scanner_help" => "Place le code entier devant la caméra. Le scanner prend en charge les formats disponibles, notamment Data Matrix si le navigateur et la caméra le permettent.",
        "scanner_prepare" => "Préparation de la caméra...",
        "scanner_ready" => "Caméra activée. Place le code devant la caméra.",
        "scanner_detected" => "Code détecté : ",
        "scanner_error" => "Erreur caméra : ",
        "scanner_missing" => "Impossible de charger le scanner. Vérifie ta connexion Internet.",
        "scanner_no_formats" => "Aucun format de code-barres compatible n'a été trouvé.",
        "scanner_no_camera" => "Aucune caméra détectée.",
        "scanner_close" => "Fermer",
        "brand" => "Marque",
        "color" => "Couleur",
        "size" => "Taille",
        "barcode" => "Code-barres",
        "stock" => "Stock disponible",
        "available" => "Disponible",
        "out_of_stock" => "Rupture de stock",
        "suggested_price" => "Prix de vente suggéré",
        "add_cart" => "Ajouter au panier",
        "unit_price" => "Prix de vente par unité (DH)",
        "price_help" => "Tu peux modifier le prix selon le prix réellement convenu avec le client.",
        "subtotal" => "Sous-total",
        "price_invalid" => "Prix invalide",
        "price_check" => "Vérifier les prix",
        "stock_error" => "Stock insuffisant.",
        "product_invalid" => "Identifiant du produit invalide.",
        "empty_price" => "Vérifie le prix de vente de chaque produit.",
        "cart_confirm" => "Vider le panier ?",
        "sale_confirm" => "Confirmer cette vente ?",
        "saving" => "Enregistrement en cours...",
        "sale_success" => "Vente #",
        "saved_success" => " enregistrée avec succès. Total : ",
        "new_sale" => "Vente enregistrée. Tu peux commencer une nouvelle vente.",
        "sale_error" => "Erreur lors de l'enregistrement de la vente.",
        "product_info_error" => "Vérifie les informations des produits dans le panier.",
        "quantity_error" => "La quantité demandée dépasse le stock disponible.",
        "camera_permission" => "Autorise l'accès à la caméra dans ton navigateur.",
        "quantity" => "Quantité",
        "no_name" => "Produit sans nom",
        "unknown" => "Inconnu",
        "zero_price" => "0.00 DH",
        "sale_message" => "Message"
    ],

    "ar" => [
        "title" => "عملية بيع جديدة",
        "description" => "ابحثي عن المنتجات وأدخلي سعر البيع الفعلي.",
        "search" => "البحث عن منتج",
        "search_placeholder" => "اسم المنتج أو الرمز الشريطي...",
        "camera" => "المسح بالكاميرا",
        "search_help" => "اكتبي اسم المنتج أو استعملي قارئ الباركود أو الكاميرا.",
        "search_start" => "ابحثي عن منتج للبدء.",
        "searching" => "جاري البحث...",
        "no_products" => "لم يتم العثور على منتجات.",
        "search_error" => "حدث خطأ أثناء البحث.",
        "cart" => "سلة المبيعات",
        "empty_cart" => "السلة فارغة.",
        "total" => "المبلغ الإجمالي للأداء",
        "confirm_sale" => "تأكيد البيع",
        "clear_cart" => "إفراغ السلة",
        "scanner_title" => "مسح الرمز الشريطي",
        "scanner_help" => "ضعي الرمز كاملاً أمام الكاميرا. يدعم الماسح الصيغ المتاحة، ومنها Data Matrix إذا كانت الكاميرا والمتصفح يدعمان ذلك.",
        "scanner_prepare" => "جاري تحضير الكاميرا...",
        "scanner_ready" => "الكاميرا جاهزة. ضعي الرمز أمامها.",
        "scanner_detected" => "تم اكتشاف الرمز: ",
        "scanner_error" => "خطأ في الكاميرا: ",
        "scanner_missing" => "تعذر تحميل الماسح. تحققي من اتصال الإنترنت.",
        "scanner_no_formats" => "لم يتم العثور على صيغة متوافقة للرموز الشريطية.",
        "scanner_no_camera" => "لم يتم العثور على كاميرا.",
        "scanner_close" => "إغلاق",
        "brand" => "العلامة التجارية",
        "color" => "اللون",
        "size" => "المقاس",
        "barcode" => "الباركود",
        "stock" => "الكمية المتوفرة",
        "available" => "متوفر",
        "out_of_stock" => "نفد المخزون",
        "suggested_price" => "سعر البيع المقترح",
        "add_cart" => "إضافة إلى السلة",
        "unit_price" => "سعر بيع الوحدة (DH)",
        "price_help" => "يمكنك تعديل السعر حسب السعر المتفق عليه فعلياً مع الزبون.",
        "subtotal" => "المجموع الفرعي",
        "price_invalid" => "السعر غير صالح",
        "price_check" => "تحققي من الأسعار",
        "stock_error" => "الكمية غير متوفرة في المخزون.",
        "product_invalid" => "معرف المنتج غير صالح.",
        "empty_price" => "تحققي من سعر بيع كل منتج.",
        "cart_confirm" => "هل تريدين إفراغ السلة؟",
        "sale_confirm" => "هل تريدين تأكيد عملية البيع؟",
        "saving" => "جاري تسجيل البيع...",
        "sale_success" => "عملية البيع رقم ",
        "saved_success" => " تم تسجيلها بنجاح. المجموع: ",
        "new_sale" => "تم تسجيل البيع. يمكنك البدء بعملية بيع جديدة.",
        "sale_error" => "حدث خطأ أثناء تسجيل البيع.",
        "product_info_error" => "تحققي من معلومات المنتجات الموجودة في السلة.",
        "quantity_error" => "الكمية المطلوبة أكبر من المخزون المتوفر.",
        "camera_permission" => "اسمحي للمتصفح بالوصول إلى الكاميرا.",
        "quantity" => "الكمية",
        "no_name" => "منتج بدون اسم",
        "unknown" => "غير معروف",
        "zero_price" => "0.00 DH",
        "sale_message" => "رسالة"
    ]
];

$t = $translations[$isArabic ? "ar" : "fr"];

?>

<!DOCTYPE html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= h($t["title"]) ?> | SmartStock</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

:root {
    --primary: #6c63ff;
    --background: #f8f9fa;
}

body {
    background: var(--background);
    font-family: Arial, sans-serif;
    margin: 0;
    direction: <?= $dir ?>;
    text-align: <?= $isArabic ? "right" : "left" ?>;
}

.ss-with-sidebar {
    margin-inline-start: 258px;
    min-height: 100vh;
    padding: 1px 20px 30px;
}

.navbar {
    background: white;
    border-bottom: 1px solid #eee;
}

.brand {
    color: var(--primary);
    font-weight: bold;
    font-size: 22px;
}

.main-card {
    background: white;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.btn-primary {
    background: var(--primary);
    border-color: var(--primary);
}

.btn-primary:hover {
    background: #574ee8;
    border-color: #574ee8;
}

.product-result,
.cart-item {
    border: 1px solid #eee;
    border-radius: 10px;
    padding: 13px;
    margin-bottom: 12px;
    background: white;
}

.product-result:hover {
    border-color: var(--primary);
}

/* PRODUCT IMAGES */

.product-image-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
    min-width: 0;
}

.product-image-row > div {
    min-width: 0;
    overflow-wrap: anywhere;
}

.sale-product-image {
    width: 65px;
    height: 65px;
    object-fit: cover;
    border-radius: 9px;
    border: 1px solid #eee;
    flex-shrink: 0;
}

.total-box {
    background: #f1f0ff;
    border-radius: 12px;
    padding: 18px;
}

.total-price {
    color: var(--primary);
    font-size: 28px;
    font-weight: bold;
}

.empty-message {
    color: #888;
    text-align: center;
    padding: 25px 5px;
}

.stock-label {
    font-size: 12px;
    color: #666;
}

.price-details {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 10px;
    font-size: 13px;
}

.sale-price-input {
    max-width: 160px;
}

#reader {
    width: 100%;
    overflow: hidden;
    border-radius: 12px;
    min-height: 240px;
}

#reader video {
    width: 100% !important;
    max-height: 65vh;
    object-fit: contain;
    border-radius: 12px;
}

#reader__scan_region {
    min-height: 220px;
}

.scanner-help {
    background: #f1f0ff;
    border-radius: 10px;
    padding: 12px;
    font-size: 13px;
}

@media(max-width: 900px) {
    .ss-with-sidebar {
        margin-inline-start: 0;
        padding: 1px 12px 25px;
    }
}

@media(max-width:768px) {
    .main-card {
        padding: 15px;
    }

    .sale-product-image {
        width: 58px;
        height: 58px;
    }
}

</style>

</head>

<body>

<nav class="navbar px-3 py-3">

    <div class="container-fluid">

        <span class="brand">SmartStock</span>

        <span class="text-muted">
            <?= h($currentUser["full_name"] ?? "") ?>
        </span>

    </div>

</nav>

<?php require_once __DIR__ . "/../includes/sidebar.php"; ?>

<div class="ss-with-sidebar">

<div class="container py-4">

    <div class="mb-4">

        <h3 class="fw-bold mb-1">
            <?= h($t["title"]) ?>
        </h3>

        <p class="text-muted mb-0">
            <?= h($t["description"]) ?>
        </p>

    </div>

    <div class="row g-4">

        <!-- SEARCH -->

        <div class="col-lg-7">

            <div class="main-card">

                <h5 class="fw-bold mb-3">
                    <i class="fa-solid fa-magnifying-glass me-2"></i>
                    <?= h($t["search"]) ?>
                </h5>

                <div class="input-group">

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control form-control-lg"
                        placeholder="<?= h($t["search_placeholder"]) ?>"
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        id="cameraButton"
                        class="btn btn-outline-primary"
                        title="<?= h($t["camera"]) ?>"
                        aria-label="<?= h($t["camera"]) ?>"
                    >
                        <i class="fa-solid fa-camera"></i>
                    </button>

                </div>

                <small class="text-muted d-block mt-2">
                    <?= h($t["search_help"]) ?>
                </small>

                <div id="searchResults" class="mt-4">

                    <div class="empty-message">
                        <?= h($t["search_start"]) ?>
                    </div>

                </div>

            </div>

        </div>

        <!-- CART -->

        <div class="col-lg-5">

            <div class="main-card">

                <h5 class="fw-bold mb-3">
                    <i class="fa-solid fa-cart-shopping me-2"></i>
                    <?= h($t["cart"]) ?>
                </h5>

                <div id="cartContainer">

                    <div class="empty-message">
                        <?= h($t["empty_cart"]) ?>
                    </div>

                </div>

                <hr>

                <div class="total-box mb-3">

                    <div class="d-flex justify-content-between align-items-center">

                        <span class="fw-semibold">
                            <?= h($t["total"]) ?>
                        </span>

                        <strong id="totalPrice" class="total-price">
                            0.00 DH
                        </strong>

                    </div>

                </div>

                <button
                    type="button"
                    id="confirmSale"
                    class="btn btn-primary btn-lg w-100"
                    disabled
                >
                    <i class="fa-solid fa-check me-2"></i>
                    <?= h($t["confirm_sale"]) ?>
                </button>

                <button
                    type="button"
                    id="clearCart"
                    class="btn btn-outline-danger w-100 mt-2"
                    disabled
                >
                    <i class="fa-solid fa-trash me-2"></i>
                    <?= h($t["clear_cart"]) ?>
                </button>

                <div id="saleMessage" class="mt-3"></div>

            </div>

        </div>

    </div>

</div>

</div>

<!-- SCANNER MODAL -->

<div class="modal fade" id="scannerModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    <i class="fa-solid fa-barcode me-2"></i>
                    <?= h($t["scanner_title"]) ?>
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= h($t["scanner_close"]) ?>"
                ></button>

            </div>

            <div class="modal-body">

                <div class="scanner-help mb-3">
                    <?= h($t["scanner_help"]) ?>
                </div>

                <div id="reader"></div>

                <div
                    id="scannerMessage"
                    class="text-center text-muted small mt-3"
                >
                    <?= h($t["scanner_prepare"]) ?>
                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    <?= h($t["scanner_close"]) ?>
                </button>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>

"use strict";

const csrfToken = <?= json_encode($csrfToken) ?>;
const isArabic = <?= $isArabic ? "true" : "false" ?>;
const T = <?= json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

const searchInput = document.getElementById("searchInput");
const searchResults = document.getElementById("searchResults");
const cartContainer = document.getElementById("cartContainer");
const totalPrice = document.getElementById("totalPrice");

const confirmSaleButton = document.getElementById("confirmSale");
const clearCartButton = document.getElementById("clearCart");

const saleMessage = document.getElementById("saleMessage");
const cameraButton = document.getElementById("cameraButton");

const scannerModalElement = document.getElementById("scannerModal");
const scannerMessage = document.getElementById("scannerMessage");

const scannerModal = new bootstrap.Modal(scannerModalElement);

let cart = [];
let searchTimeout = null;
let searchRequestNumber = 0;

let html5QrCode = null;
let scannerRunning = false;
let scannerStarting = false;
let barcodeDetected = false;
let saleInProgress = false;


/*
|--------------------------------------------------------------------------
| SUPPORTED BARCODE FORMATS
|--------------------------------------------------------------------------
*/

function getSupportedBarcodeFormats() {

    if (typeof Html5QrcodeSupportedFormats === "undefined") {
        return [];
    }

    const formatNames = [
        "EAN_13",
        "EAN_8",
        "UPC_A",
        "UPC_E",
        "CODE_128",
        "CODE_39",
        "CODE_93",
        "ITF",
        "CODABAR",
        "QR_CODE",
        "DATA_MATRIX",
        "AZTEC",
        "PDF_417"
    ];

    return formatNames
        .filter(name =>
            Object.prototype.hasOwnProperty.call(
                Html5QrcodeSupportedFormats,
                name
            )
        )
        .map(name => Html5QrcodeSupportedFormats[name]);
}

const barcodeFormats = getSupportedBarcodeFormats();


/*
|--------------------------------------------------------------------------
| UTILITIES
|--------------------------------------------------------------------------
*/

function roundMoney(value) {

    return Math.round(
        (Number(value) + Number.EPSILON) * 100
    ) / 100;

}

function formatPrice(price) {

    const value = Number(price);

    if (!Number.isFinite(value)) {
        return T.zero_price;
    }

    return roundMoney(value).toFixed(2) + " DH";

}

function showMessage(message, type = "danger") {

    saleMessage.innerHTML = "";

    const alertBox = document.createElement("div");

    alertBox.className = "alert alert-" + type;
    alertBox.textContent = message;

    saleMessage.appendChild(alertBox);

}


/*
|--------------------------------------------------------------------------
| CREATE PRODUCT IMAGE
|--------------------------------------------------------------------------
*/

function createProductImage(imageUrl, productName) {

    const url = String(imageUrl || "").trim();

    if (!url) {
        return null;
    }

    const image = document.createElement("img");

    image.src = url;
    image.alt = productName || T.no_name;
    image.className = "sale-product-image";
    image.loading = "lazy";

    image.addEventListener("error", () => {
        image.remove();
    });

    return image;

}


/*
|--------------------------------------------------------------------------
| SEARCH PRODUCTS
|--------------------------------------------------------------------------
*/

async function searchProducts(query) {

    query = String(query || "").trim();

    const currentRequest = ++searchRequestNumber;

    if (!query) {

        searchResults.innerHTML = "";

        const empty = document.createElement("div");
        empty.className = "empty-message";
        empty.textContent = T.search_start;

        searchResults.appendChild(empty);

        return;
    }

    searchResults.innerHTML = "";

    const loading = document.createElement("div");
    loading.className = "text-muted text-center p-3";
    loading.textContent = T.searching;

    searchResults.appendChild(loading);

    try {

        const response = await fetch(
            "../api/products.php?q=" + encodeURIComponent(query),
            {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                },
                cache: "no-store"
            }
        );

        const data = await response.json();

        if (currentRequest !== searchRequestNumber) {
            return;
        }

        if (!response.ok || !data.success) {
            throw new Error(data.message || T.search_error);
        }

        displayProducts(data.products || []);

    } catch (error) {

        if (currentRequest !== searchRequestNumber) {
            return;
        }

        searchResults.textContent =
            error.message || T.search_error;

    }

}


/*
|--------------------------------------------------------------------------
| DISPLAY PRODUCTS
|--------------------------------------------------------------------------
*/

function displayProducts(products) {

    searchResults.innerHTML = "";

    if (!products.length) {

        const empty = document.createElement("div");
        empty.className = "empty-message";
        empty.textContent = T.no_products;

        searchResults.appendChild(empty);

        return;
    }

    products.forEach(product => {

        const card = document.createElement("div");
        card.className = "product-result";

        const productHeader = document.createElement("div");
        productHeader.className = "product-image-row";

        const image = createProductImage(
            product.image_url,
            product.product_name
        );

        if (image) {
            productHeader.appendChild(image);
        }

        const title = document.createElement("div");
        title.className = "fw-bold";
        title.textContent = product.product_name || T.no_name;

        productHeader.appendChild(title);

        const details = document.createElement("div");
        details.className = "text-muted small mt-1";

        details.textContent =
            (product.brand || "") +
            " | " + T.color + ": " + (product.color || "-") +
            " | " + T.size + ": " + (product.size || "-");

        const barcode = document.createElement("div");
        barcode.className = "stock-label mt-1";

        barcode.textContent =
            T.barcode + ": " + (product.barcode || "-") +
            " | " + T.stock + ": " + (product.quantity ?? 0);

        const suggestedPrice = document.createElement("div");
        suggestedPrice.className = "price-details mt-2";

        suggestedPrice.textContent =
            T.suggested_price + " : " + formatPrice(product.sale_price);

        const bottom = document.createElement("div");
        bottom.className =
            "d-flex justify-content-between align-items-center mt-3";

        const stockStatus = document.createElement("small");

        const available = Number(product.quantity);

        stockStatus.className =
            available > 0 ? "text-success" : "text-danger";

        stockStatus.textContent =
            available > 0 ? T.available : T.out_of_stock;

        const button = document.createElement("button");
        button.type = "button";
        button.className = "btn btn-primary btn-sm";
        button.textContent = T.add_cart;
        button.disabled = !Number.isFinite(available) || available < 1;

        button.addEventListener("click", () => addToCart(product));

        bottom.append(stockStatus, button);

        card.append(
            productHeader,
            details,
            barcode,
            suggestedPrice,
            bottom
        );

        searchResults.appendChild(card);

    });

}


/*
|--------------------------------------------------------------------------
| ADD TO CART
|--------------------------------------------------------------------------
*/

function addToCart(product) {

    const id = Number(product.variant_id);
    const available = Number(product.quantity);

    if (!Number.isInteger(id) || id <= 0) {
        alert(T.product_invalid);
        return;
    }

    if (!Number.isInteger(available) || available < 1) {
        alert(T.stock_error);
        return;
    }

    const existing = cart.find(
        item => item.variant_id === id
    );

    if (existing) {

        if (existing.quantity >= existing.available) {
            alert(T.stock_error);
            return;
        }

        existing.quantity++;

    } else {

        const suggestedPrice = Number(product.sale_price);

        cart.push({

            variant_id: id,

            product_name: product.product_name || "",

            image_url: product.image_url || "",

            brand: product.brand || "",

            color: product.color || "",

            size: product.size || "",

            barcode: product.barcode || "",

            unit_price: Number.isFinite(suggestedPrice)
                ? roundMoney(suggestedPrice)
                : null,

            available: available,

            quantity: 1

        });

    }

    renderCart();

}


/*
|--------------------------------------------------------------------------
| UPDATE ITEM PRICE
|--------------------------------------------------------------------------
*/

function updateItemPrice(index, value) {

    if (!cart[index]) {
        return;
    }

    if (String(value).trim() === "") {

        cart[index].unit_price = null;

        updateCartTotal();
        updateSubtotal(index);

        return;
    }

    const price = Number(value);

    if (!Number.isFinite(price) || price < 0) {
        cart[index].unit_price = null;
    } else {
        cart[index].unit_price = roundMoney(price);
    }

    updateCartTotal();
    updateSubtotal(index);

}

function updateSubtotal(index) {

    const subtotalElement = document.getElementById(
        "cartSubtotal-" + index
    );

    if (!subtotalElement || !cart[index]) {
        return;
    }

    const price = Number(cart[index].unit_price);

    if (!Number.isFinite(price)) {
        subtotalElement.textContent = T.price_invalid;
        return;
    }

    subtotalElement.textContent = formatPrice(
        price * cart[index].quantity
    );

}


/*
|--------------------------------------------------------------------------
| CART TOTAL
|--------------------------------------------------------------------------
*/

function calculateCartTotal() {

    let totalInCents = 0;

    for (const item of cart) {

        const price = Number(item.unit_price);

        if (!Number.isFinite(price) || price < 0) {
            return null;
        }

        const quantity = Number(item.quantity);

        if (!Number.isInteger(quantity) || quantity < 1) {
            return null;
        }

        totalInCents += Math.round(price * 100) * quantity;

    }

    return totalInCents / 100;

}

function updateCartTotal() {

    const total = calculateCartTotal();

    if (total === null) {
        totalPrice.textContent = T.price_check;
    } else {
        totalPrice.textContent = formatPrice(total);
    }

    confirmSaleButton.disabled =
        cart.length === 0 ||
        saleInProgress ||
        total === null;

    clearCartButton.disabled =
        cart.length === 0 ||
        saleInProgress;

}


/*
|--------------------------------------------------------------------------
| RENDER CART
|--------------------------------------------------------------------------
*/

function renderCart() {

    cartContainer.innerHTML = "";

    if (!cart.length) {

        const empty = document.createElement("div");
        empty.className = "empty-message";
        empty.textContent = T.empty_cart;

        cartContainer.appendChild(empty);

        totalPrice.textContent = "0.00 DH";

        confirmSaleButton.disabled = true;
        clearCartButton.disabled = true;

        return;
    }

    cart.forEach((item, index) => {

        const card = document.createElement("div");
        card.className = "cart-item";

        const productHeader = document.createElement("div");
        productHeader.className = "product-image-row";

        const image = createProductImage(
            item.image_url,
            item.product_name
        );

        if (image) {
            productHeader.appendChild(image);
        }

        const title = document.createElement("div");
        title.className = "fw-bold";
        title.textContent = item.product_name || T.no_name;

        productHeader.appendChild(title);

        const details = document.createElement("div");
        details.className = "small text-muted";

        details.textContent =
            T.color + ": " + (item.color || "-") +
            " | " + T.size + ": " + (item.size || "-");

        const barcode = document.createElement("div");
        barcode.className = "small text-muted";
        barcode.textContent = T.barcode + ": " + (item.barcode || "-");

        const priceLabel = document.createElement("label");
        priceLabel.className = "form-label fw-semibold mt-3";
        priceLabel.textContent = T.unit_price;

        const priceInput = document.createElement("input");

        priceInput.type = "number";
        priceInput.className = "form-control sale-price-input";
        priceInput.min = "0";
        priceInput.step = "0.01";
        priceInput.placeholder = T.unit_price;
        priceInput.required = true;

        priceInput.value =
            item.unit_price === null
                ? ""
                : Number(item.unit_price).toFixed(2);

        priceInput.addEventListener("input", () => {
            updateItemPrice(index, priceInput.value);
        });

        const priceHelp = document.createElement("small");
        priceHelp.className = "text-muted d-block mt-1";
        priceHelp.textContent = T.price_help;

        const controls = document.createElement("div");
        controls.className =
            "d-flex justify-content-between align-items-center mt-3";

        const quantityBox = document.createElement("div");
        quantityBox.className = "d-flex align-items-center gap-2";

        const minus = document.createElement("button");
        minus.type = "button";
        minus.className = "btn btn-outline-secondary btn-sm";
        minus.textContent = "-";

        minus.addEventListener("click", () => {

            if (item.quantity > 1) {
                item.quantity--;
            } else {
                cart.splice(index, 1);
            }

            renderCart();

        });

        const quantity = document.createElement("strong");
        quantity.textContent = item.quantity;

        const plus = document.createElement("button");
        plus.type = "button";
        plus.className = "btn btn-outline-secondary btn-sm";
        plus.textContent = "+";

        plus.addEventListener("click", () => {

            if (item.quantity < item.available) {
                item.quantity++;
                renderCart();
            } else {
                alert(T.stock_error);
            }

        });

        quantityBox.append(minus, quantity, plus);

        const subtotalBox = document.createElement("div");
        subtotalBox.className = "text-end";

        const subtotalLabel = document.createElement("small");
        subtotalLabel.className = "text-muted d-block";
        subtotalLabel.textContent = T.subtotal;

        const subtotalText = document.createElement("strong");
        subtotalText.id = "cartSubtotal-" + index;

        subtotalBox.append(subtotalLabel, subtotalText);

        controls.append(quantityBox, subtotalBox);

        card.append(
            productHeader,
            details,
            barcode,
            priceLabel,
            priceInput,
            priceHelp,
            controls
        );

        cartContainer.appendChild(card);

        updateSubtotal(index);

    });

    updateCartTotal();

}


/*
|--------------------------------------------------------------------------
| OPEN SCANNER
|--------------------------------------------------------------------------
*/

cameraButton.addEventListener("click", async () => {

    if (scannerRunning || scannerStarting) {
        return;
    }

    if (typeof Html5Qrcode === "undefined") {
        alert(T.scanner_missing);
        return;
    }

    if (!barcodeFormats.length) {
        alert(T.scanner_no_formats);
        return;
    }

    scannerModal.show();

    scannerMessage.textContent = T.scanner_prepare;

    barcodeDetected = false;
    scannerStarting = true;

    try {

        html5QrCode = new Html5Qrcode("reader", {
            formatsToSupport: barcodeFormats,
            verbose: false
        });

        const cameras = await Html5Qrcode.getCameras();

        if (!cameras || cameras.length === 0) {
            throw new Error(T.scanner_no_camera);
        }

        const selectedCamera =
            cameras.find(camera =>
                /back|rear|environment|arrière|dos/i.test(camera.label)
            ) || cameras[cameras.length - 1];

        scannerMessage.textContent = T.scanner_ready;

        await html5QrCode.start(

            selectedCamera.id,

            {
                fps: 10,

                qrbox: function(viewfinderWidth, viewfinderHeight) {

                    const width = Math.min(
                        viewfinderWidth * 0.85,
                        450
                    );

                    const height = Math.min(
                        viewfinderHeight * 0.65,
                        250
                    );

                    return {
                        width: Math.floor(width),
                        height: Math.floor(height)
                    };

                },

                disableFlip: false
            },

            async decodedText => {

                if (barcodeDetected) {
                    return;
                }

                barcodeDetected = true;

                scannerMessage.textContent =
                    T.scanner_detected + decodedText;

                searchInput.value = decodedText;

                await stopScanner();

                scannerModal.hide();

                await searchProducts(decodedText);

            },

            () => {
                // Erreurs normales pendant la lecture.
            }

        );

        scannerRunning = true;

    } catch (error) {

        console.error(error);

        scannerMessage.textContent =
            T.scanner_error + (error.message || error);

        await stopScanner();

    } finally {

        scannerStarting = false;

    }

});


/*
|--------------------------------------------------------------------------
| STOP SCANNER
|--------------------------------------------------------------------------
*/

async function stopScanner() {

    if (!html5QrCode) {

        scannerRunning = false;
        scannerStarting = false;

        return;

    }

    try {

        if (scannerRunning) {
            await html5QrCode.stop();
        }

    } catch (error) {

        console.warn("Scanner stop:", error);

    }

    try {

        await html5QrCode.clear();

    } catch (error) {

        console.warn("Scanner clear:", error);

    }

    html5QrCode = null;
    scannerRunning = false;
    scannerStarting = false;

}

scannerModalElement.addEventListener("hidden.bs.modal", async () => {
    await stopScanner();
});


/*
|--------------------------------------------------------------------------
| AUTOMATIC SEARCH
|--------------------------------------------------------------------------
*/

searchInput.addEventListener("input", () => {

    clearTimeout(searchTimeout);

    const query = searchInput.value.trim();

    searchTimeout = setTimeout(() => {
        searchProducts(query);
    }, 300);

});


/*
|--------------------------------------------------------------------------
| SEARCH WITH ENTER
|--------------------------------------------------------------------------
*/

searchInput.addEventListener("keydown", event => {

    if (event.key === "Enter") {

        event.preventDefault();

        clearTimeout(searchTimeout);

        searchProducts(searchInput.value.trim());

    }

});


/*
|--------------------------------------------------------------------------
| CLEAR CART
|--------------------------------------------------------------------------
*/

clearCartButton.addEventListener("click", () => {

    if (!cart.length || saleInProgress) {
        return;
    }

    if (!confirm(T.cart_confirm)) {
        return;
    }

    cart = [];

    renderCart();

    saleMessage.innerHTML = "";

});


/*
|--------------------------------------------------------------------------
| CONFIRM SALE
|--------------------------------------------------------------------------
*/

confirmSaleButton.addEventListener("click", async () => {

    if (!cart.length || saleInProgress) {
        return;
    }

    const total = calculateCartTotal();

    if (total === null) {

        alert(T.empty_price);
        return;

    }

    for (const item of cart) {

        if (
            !Number.isInteger(Number(item.variant_id)) ||
            Number(item.variant_id) <= 0 ||
            !Number.isInteger(Number(item.quantity)) ||
            Number(item.quantity) < 1 ||
            !Number.isFinite(Number(item.unit_price)) ||
            Number(item.unit_price) < 0
        ) {

            alert(T.product_info_error);
            return;

        }

        if (item.quantity > item.available) {

            alert(T.quantity_error);
            return;

        }

    }

    if (!confirm(T.sale_confirm)) {
        return;
    }

    saleInProgress = true;

    confirmSaleButton.disabled = true;
    clearCartButton.disabled = true;

    showMessage(T.saving, "info");

    try {

        const response = await fetch("../api/sales.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },

            body: JSON.stringify({

                csrf_token: csrfToken,

                items: cart.map(item => ({

                    variant_id: item.variant_id,

                    quantity: item.quantity,

                    unit_price: roundMoney(item.unit_price)

                }))

            })

        });

        const data = await response.json();

        if (!response.ok || !data.success) {

            throw new Error(
                data.message || T.sale_error
            );

        }

        const saleId = data.sale_id ?? "-";
        const serverTotal = Number(data.total);

        cart = [];

        renderCart();

        showMessage(
            T.sale_success + saleId +
            T.saved_success +
            formatPrice(serverTotal),
            "success"
        );

        searchResults.innerHTML = "";

        const successMessage = document.createElement("div");
        successMessage.className = "alert alert-success";
        successMessage.textContent = T.new_sale;

        searchResults.appendChild(successMessage);

        searchInput.value = "";
        searchInput.focus();

    } catch (error) {

        showMessage(
            error.message || T.sale_error,
            "danger"
        );

    } finally {

        saleInProgress = false;

        updateCartTotal();

    }

});


/*
|--------------------------------------------------------------------------
| BARCODE FROM DASHBOARD
|--------------------------------------------------------------------------
*/

window.addEventListener("DOMContentLoaded", () => {

    const params = new URLSearchParams(window.location.search);

    const barcode = params.get("barcode");

    if (barcode) {

        searchInput.value = barcode;

        searchProducts(barcode);

        window.history.replaceState(
            {},
            document.title,
            window.location.pathname
        );

    }

});

</script>

</body>
</html>
