<?php
require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$currentUser = getCurrentUser();
$csrfToken = $_SESSION["csrf_token"];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nouvelle vente | SmartStock</title>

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

@media(max-width:768px) {
    .main-card {
        padding: 15px;
    }
}
</style>
</head>

<body>

<nav class="navbar px-3 py-3">
    <div class="container-fluid">
        <span class="brand">SmartStock</span>

        <div>
            <span class="text-muted me-2">
                <?= htmlspecialchars($currentUser["full_name"] ?? "", ENT_QUOTES, "UTF-8") ?>
            </span>
        </div>
    </div>
</nav>

<?php
// Sidebar principal du projet
require_once __DIR__ . "/../includes/sidebar.php";
?>

<div class="container py-4">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Nouvelle vente</h3>
        <p class="text-muted mb-0">
            Rechercher les produits et saisir leur prix de vente réel.
        </p>
    </div>

    <div class="row g-4">

        <!-- RECHERCHE PRODUITS -->
        <div class="col-lg-7">
            <div class="main-card">

                <h5 class="fw-bold mb-3">
                    <i class="fa-solid fa-magnifying-glass me-2"></i>
                    Rechercher un produit
                </h5>

                <div class="input-group">

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control form-control-lg"
                        placeholder="Nom du produit ou code-barres..."
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        id="cameraButton"
                        class="btn btn-outline-primary"
                        title="Scanner avec la caméra"
                        aria-label="Scanner avec la caméra"
                    >
                        <i class="fa-solid fa-camera"></i>
                    </button>

                </div>

                <small class="text-muted d-block mt-2">
                    Écris le nom, utilise un lecteur ou clique sur la caméra.
                </small>

                <div id="searchResults" class="mt-4">
                    <div class="empty-message">
                        Recherche un produit pour commencer.
                    </div>
                </div>

            </div>
        </div>

        <!-- PANIER -->
        <div class="col-lg-5">
            <div class="main-card">

                <h5 class="fw-bold mb-3">
                    <i class="fa-solid fa-cart-shopping me-2"></i>
                    Panier de vente
                </h5>

                <div id="cartContainer">
                    <div class="empty-message">
                        Le panier est vide.
                    </div>
                </div>

                <hr>

                <div class="total-box mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Total à payer</span>
                        <strong id="totalPrice" class="total-price">0.00 DH</strong>
                    </div>
                </div>

                <button
                    type="button"
                    id="confirmSale"
                    class="btn btn-primary btn-lg w-100"
                    disabled
                >
                    <i class="fa-solid fa-check me-2"></i>
                    Confirmer la vente
                </button>

                <button
                    type="button"
                    id="clearCart"
                    class="btn btn-outline-danger w-100 mt-2"
                    disabled
                >
                    <i class="fa-solid fa-trash me-2"></i>
                    Vider le panier
                </button>

                <div id="saleMessage" class="mt-3"></div>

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
                    Scanner un code-barres
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Fermer"
                ></button>
            </div>

            <div class="modal-body">

                <div class="scanner-help mb-3">
                    Place le code entier devant la caméra. Le scanner prend en charge
                    les formats disponibles dans la bibliothèque, notamment Data Matrix
                    si cette version du lecteur le supporte.
                </div>

                <div id="reader"></div>

                <div
                    id="scannerMessage"
                    class="text-center text-muted small mt-3"
                >
                    Préparation de la caméra...
                </div>

            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Fermer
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
| FORMATS DE CODES-BARRES
|--------------------------------------------------------------------------
| On ajoute uniquement les formats réellement disponibles dans la
| version de html5-qrcode chargée.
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
| UTILITAIRES
|--------------------------------------------------------------------------
*/

function roundMoney(value) {
    return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
}

function formatPrice(price) {

    const value = Number(price);

    if (!Number.isFinite(value)) {
        return "0.00 DH";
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
| RECHERCHER LES PRODUITS
|--------------------------------------------------------------------------
*/

async function searchProducts(query) {

    query = String(query || "").trim();

    const currentRequest = ++searchRequestNumber;

    if (!query) {

        searchResults.innerHTML =
            '<div class="empty-message">Recherche un produit pour commencer.</div>';

        return;
    }

    searchResults.innerHTML =
        '<div class="text-muted text-center p-3">Recherche en cours...</div>';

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
            throw new Error(data.message || "Erreur de recherche.");
        }

        displayProducts(data.products || []);

    } catch (error) {

        if (currentRequest !== searchRequestNumber) {
            return;
        }

        searchResults.textContent =
            error.message || "Une erreur est survenue.";

    }
}


/*
|--------------------------------------------------------------------------
| AFFICHER LES PRODUITS
|--------------------------------------------------------------------------
*/

function displayProducts(products) {

    searchResults.innerHTML = "";

    if (!products.length) {

        searchResults.innerHTML =
            '<div class="empty-message">Aucun produit trouvé.</div>';

        return;
    }

    products.forEach(product => {

        const card = document.createElement("div");
        card.className = "product-result";

        const title = document.createElement("div");
        title.className = "fw-bold";
        title.textContent = product.product_name || "Produit sans nom";

        const details = document.createElement("div");
        details.className = "text-muted small mt-1";

        details.textContent =
            (product.brand || "") +
            " | Couleur: " + (product.color || "-") +
            " | Taille: " + (product.size || "-");

        const barcode = document.createElement("div");
        barcode.className = "stock-label mt-1";

        barcode.textContent =
            "Barcode: " + (product.barcode || "-") +
            " | Stock disponible: " + (product.quantity ?? 0);

        const suggestedPrice = document.createElement("div");
        suggestedPrice.className = "price-details mt-2";

        suggestedPrice.textContent =
            "Prix de vente suggéré : " +
            formatPrice(product.sale_price);

        const bottom = document.createElement("div");
        bottom.className =
            "d-flex justify-content-between align-items-center mt-3";

        const stockStatus = document.createElement("small");

        const available = Number(product.quantity);

        stockStatus.className =
            available > 0 ? "text-success" : "text-danger";

        stockStatus.textContent =
            available > 0 ? "Disponible" : "Rupture de stock";

        const button = document.createElement("button");
        button.type = "button";
        button.className = "btn btn-primary btn-sm";
        button.textContent = "Ajouter au panier";
        button.disabled = !Number.isFinite(available) || available < 1;

        button.addEventListener("click", () => addToCart(product));

        bottom.append(stockStatus, button);

        card.append(
            title,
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
| AJOUTER AU PANIER
|--------------------------------------------------------------------------
*/

function addToCart(product) {

    const id = Number(product.variant_id);
    const available = Number(product.quantity);

    if (!Number.isInteger(id) || id <= 0) {
        alert("Identifiant du produit invalide.");
        return;
    }

    if (!Number.isInteger(available) || available < 1) {
        alert("Ce produit est en rupture de stock.");
        return;
    }

    const existing = cart.find(
        item => item.variant_id === id
    );

    if (existing) {

        if (existing.quantity >= existing.available) {
            alert("Stock insuffisant.");
            return;
        }

        existing.quantity++;

    } else {

        const suggestedPrice = Number(product.sale_price);

        cart.push({

            variant_id: id,

            product_name: product.product_name || "",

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
| CHANGER LE PRIX DE VENTE
|--------------------------------------------------------------------------
*/

function updateItemPrice(index, value) {

    if (!cart[index]) {
        return;
    }

    // Un champ vide ne doit pas être automatiquement considéré comme 0.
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
        subtotalElement.textContent = "Prix invalide";
        return;
    }

    subtotalElement.textContent = formatPrice(
        price * cart[index].quantity
    );
}


/*
|--------------------------------------------------------------------------
| TOTAL DU PANIER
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
        totalPrice.textContent = "Vérifier les prix";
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
| AFFICHER LE PANIER
|--------------------------------------------------------------------------
*/

function renderCart() {

    cartContainer.innerHTML = "";

    if (!cart.length) {

        cartContainer.innerHTML =
            '<div class="empty-message">Le panier est vide.</div>';

        totalPrice.textContent = "0.00 DH";

        confirmSaleButton.disabled = true;
        clearCartButton.disabled = true;

        return;
    }

    cart.forEach((item, index) => {

        const card = document.createElement("div");
        card.className = "cart-item";

        const title = document.createElement("div");
        title.className = "fw-bold";
        title.textContent = item.product_name;

        const details = document.createElement("div");
        details.className = "small text-muted";

        details.textContent =
            "Couleur: " + (item.color || "-") +
            " | Taille: " + (item.size || "-");

        const barcode = document.createElement("div");
        barcode.className = "small text-muted";
        barcode.textContent = "Barcode: " + (item.barcode || "-");

        const priceLabel = document.createElement("label");
        priceLabel.className = "form-label fw-semibold mt-3";
        priceLabel.textContent = "Prix de vente par unité (DH)";

        const priceInput = document.createElement("input");

        priceInput.type = "number";
        priceInput.className = "form-control sale-price-input";
        priceInput.min = "0";
        priceInput.step = "0.01";
        priceInput.placeholder = "Prix";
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
        priceHelp.textContent =
            "Tu peux modifier le prix selon le prix réellement convenu avec le client.";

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
                alert("Stock insuffisant.");
            }

        });

        quantityBox.append(minus, quantity, plus);

        const subtotalBox = document.createElement("div");
        subtotalBox.className = "text-end";

        const subtotalLabel = document.createElement("small");
        subtotalLabel.className = "text-muted d-block";
        subtotalLabel.textContent = "Sous-total";

        const subtotalText = document.createElement("strong");
        subtotalText.id = "cartSubtotal-" + index;

        subtotalBox.append(subtotalLabel, subtotalText);

        controls.append(quantityBox, subtotalBox);

        card.append(
            title,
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
| OUVRIR LE SCANNER
|--------------------------------------------------------------------------
*/

cameraButton.addEventListener("click", async () => {

    if (scannerRunning || scannerStarting) {
        return;
    }

    if (typeof Html5Qrcode === "undefined") {

        alert("Impossible de charger le scanner. Vérifie ta connexion Internet.");
        return;
    }

    if (!barcodeFormats.length) {

        alert("Aucun format de code-barres compatible n'a été trouvé.");
        return;
    }

    scannerModal.show();

    scannerMessage.textContent = "Préparation de la caméra...";

    barcodeDetected = false;
    scannerStarting = true;

    try {

        html5QrCode = new Html5Qrcode("reader", {
            formatsToSupport: barcodeFormats,
            verbose: false
        });

        const cameras = await Html5Qrcode.getCameras();

        if (!cameras || cameras.length === 0) {
            throw new Error("Aucune caméra détectée.");
        }

        const selectedCamera =
            cameras.find(camera =>
                /back|rear|environment|arrière|dos/i.test(camera.label)
            ) || cameras[cameras.length - 1];

        scannerMessage.textContent =
            "Caméra activée. Place le code devant la caméra.";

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
                    "Code détecté : " + decodedText;

                searchInput.value = decodedText;

                await stopScanner();

                scannerModal.hide();

                await searchProducts(decodedText);

            },

            () => {
                // Les erreurs de lecture pendant le scan sont normales.
            }

        );

        scannerRunning = true;

    } catch (error) {

        console.error(error);

        scannerMessage.textContent =
            "Erreur caméra : " + (error.message || error);

        await stopScanner();

    } finally {

        scannerStarting = false;
    }

});


/*
|--------------------------------------------------------------------------
| ARRÊTER LA CAMÉRA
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

        console.warn("Erreur arrêt caméra :", error);

    }

    try {

        await html5QrCode.clear();

    } catch (error) {

        console.warn("Erreur nettoyage scanner :", error);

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
| RECHERCHE AUTOMATIQUE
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
| RECHERCHE AVEC ENTER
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
| VIDER LE PANIER
|--------------------------------------------------------------------------
*/

clearCartButton.addEventListener("click", () => {

    if (!cart.length || saleInProgress) {
        return;
    }

    if (!confirm("Vider le panier ?")) {
        return;
    }

    cart = [];

    renderCart();

    saleMessage.innerHTML = "";
});


/*
|--------------------------------------------------------------------------
| CONFIRMER LA VENTE
|--------------------------------------------------------------------------
*/

confirmSaleButton.addEventListener("click", async () => {

    if (!cart.length || saleInProgress) {
        return;
    }

    const total = calculateCartTotal();

    if (total === null) {

        alert("Vérifie le prix de vente de chaque produit.");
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

            alert("Vérifie les informations des produits dans le panier.");
            return;
        }

        if (item.quantity > item.available) {

            alert("La quantité demandée dépasse le stock disponible.");
            return;
        }
    }

    if (!confirm("Confirmer cette vente ?")) {
        return;
    }

    saleInProgress = true;

    confirmSaleButton.disabled = true;
    clearCartButton.disabled = true;

    saleMessage.innerHTML =
        '<div class="alert alert-info">Enregistrement en cours...</div>';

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
                data.message || "Erreur lors de l'enregistrement de la vente."
            );
        }

        const saleId = data.sale_id ?? "-";

        // Le total affiché après validation vient du serveur.
        const serverTotal = Number(data.total);

        cart = [];

        renderCart();

        showMessage(
            "Vente #" + saleId +
            " enregistrée avec succès. Total : " +
            formatPrice(serverTotal),
            "success"
        );

        searchResults.innerHTML =
            '<div class="alert alert-success">' +
            'Vente enregistrée. Tu peux commencer une nouvelle vente.' +
            '</div>';

        searchInput.value = "";
        searchInput.focus();

    } catch (error) {

        showMessage(
            error.message || "Une erreur est survenue.",
            "danger"
        );

    } finally {

        saleInProgress = false;

        updateCartTotal();
    }

});


/*
|--------------------------------------------------------------------------
| BARCODE ARRIVANT DEPUIS LE DASHBOARD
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
