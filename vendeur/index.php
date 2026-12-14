
<?php

require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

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

<style>
:root {
    --primary: #6c63ff;
    --background: #f8f9fa;
}

body {
    background: var(--background);
    font-family: Arial, sans-serif;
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

.product-result {
    border: 1px solid #eee;
    border-radius: 10px;
    padding: 13px;
    margin-bottom: 10px;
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
    padding: 9px;
    font-size: 13px;
    line-height: 1.8;
}

.profit-text {
    color: #198754;
    font-weight: bold;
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
            <span class="text-muted me-3">
                <?= htmlspecialchars($currentUser["full_name"], ENT_QUOTES, "UTF-8") ?>
            </span>

            <a href="../admin/index.php" class="btn btn-outline-secondary btn-sm">
                Dashboard
            </a>
        </div>

    </div>
</nav>


<div class="container py-4">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Nouvelle vente</h3>
        <p class="text-muted mb-0">
            Enregistrer une vente et mettre à jour le stock.
        </p>
    </div>


    <div class="row g-4">

        <!-- RECHERCHE PRODUITS -->
        <div class="col-lg-7">

            <div class="main-card">

                <h5 class="fw-bold mb-3">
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
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="23"
                            height="23"
                            fill="currentColor"
                            viewBox="0 0 16 16"
                        >
                            <path d="M10.5 2a1 1 0 0 1 .8.4l.7.9H14a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1h2l.7-.9a1 1 0 0 1 .8-.4zM8 4a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7m0 1.2a2.3 2.3 0 1 1 0 4.6 2.3 2.3 0 0 1 0-4.6"/>
                        </svg>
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
                    Panier de vente
                </h5>

                <div id="cartContainer">
                    <div class="empty-message">
                        Le panier est vide.
                    </div>
                </div>

                <hr>

                <div class="total-box mb-3">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Total achat</span>
                        <strong id="purchaseTotal">0.00 DH</strong>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Total vente</span>
                        <strong id="totalPrice" class="total-price">0.00 DH</strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Bénéfice estimé</span>
                        <strong id="profitTotal" class="text-success">0.00 DH</strong>
                    </div>

                </div>

                <button
                    type="button"
                    id="confirmSale"
                    class="btn btn-primary btn-lg w-100"
                    disabled
                >
                    Confirmer la vente
                </button>

                <button
                    type="button"
                    id="clearCart"
                    class="btn btn-outline-danger w-100 mt-2"
                    disabled
                >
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

                <p class="text-muted small">
                    Place le code-barres entier devant la caméra,
                    bien éclairé et net.
                </p>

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

const csrfToken = <?= json_encode($csrfToken) ?>;

const searchInput = document.getElementById("searchInput");
const searchResults = document.getElementById("searchResults");

const cartContainer = document.getElementById("cartContainer");

const totalPrice = document.getElementById("totalPrice");
const purchaseTotal = document.getElementById("purchaseTotal");
const profitTotal = document.getElementById("profitTotal");

const confirmSaleButton = document.getElementById("confirmSale");
const clearCartButton = document.getElementById("clearCart");

const saleMessage = document.getElementById("saleMessage");

const cameraButton = document.getElementById("cameraButton");

const scannerModalElement = document.getElementById("scannerModal");
const scannerMessage = document.getElementById("scannerMessage");

const scannerModal = new bootstrap.Modal(scannerModalElement);


const barcodeFormats = [
    Html5QrcodeSupportedFormats.EAN_13,
    Html5QrcodeSupportedFormats.EAN_8,
    Html5QrcodeSupportedFormats.UPC_A,
    Html5QrcodeSupportedFormats.UPC_E,
    Html5QrcodeSupportedFormats.CODE_128,
    Html5QrcodeSupportedFormats.CODE_39,
    Html5QrcodeSupportedFormats.ITF
];


let cart = [];

let searchTimeout = null;

let html5QrCode = null;

let scannerRunning = false;

let scannerStarting = false;

let barcodeDetected = false;


function formatPrice(price) {

    return Number(price).toFixed(2) + " DH";

}


/* RECHERCHER LES PRODUITS */

async function searchProducts(query) {

    query = String(query || "").trim();

    if (!query) {

        searchResults.innerHTML =
            '<div class="empty-message">Recherche un produit pour commencer.</div>';

        return;
    }

    searchResults.innerHTML =
        '<div class="text-muted text-center p-3">Recherche en cours...</div>';

    try {

        const response = await fetch(
            "../api/products.php?q=" + encodeURIComponent(query)
        );

        const data = await response.json();

        if (!response.ok || !data.success) {

            throw new Error(data.message || "Erreur de recherche.");

        }

        displayProducts(data.products || []);


        /* AJOUT AUTOMATIQUE SI LE CODE BARRES EST IDENTIQUE */

        const exactMatch = (data.products || []).find(

            product =>
                String(product.barcode || "").trim() === query

        );


        if (exactMatch) {

            addToCart(exactMatch);

            searchInput.value = "";

            searchResults.innerHTML =
                '<div class="alert alert-success">Produit ajouté au panier.</div>';

            searchInput.focus();

        }

    } catch (error) {

        searchResults.textContent = error.message;

    }

}


/* AFFICHER LES PRODUITS */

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

        title.textContent = product.product_name;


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
            " | Stock: " + product.quantity;


        const priceDetails = document.createElement("div");

        priceDetails.className = "price-details mt-2";

        const buyingPrice = Number(product.purchase_price);

        const sellingPrice = Number(product.sale_price);

        const profit = sellingPrice - buyingPrice;

        priceDetails.innerHTML =
            "Prix d'achat : <strong>" + formatPrice(buyingPrice) + "</strong><br>" +
            "Prix de vente : <strong>" + formatPrice(sellingPrice) + "</strong><br>" +
            "Bénéfice par unité : <strong class='profit-text'>" +
            formatPrice(profit) + "</strong>";


        const bottom = document.createElement("div");

        bottom.className =
            "d-flex justify-content-between align-items-center mt-3";


        const button = document.createElement("button");

        button.className = "btn btn-primary btn-sm";

        button.textContent = "Ajouter";

        button.disabled = Number(product.quantity) < 1;

        button.addEventListener("click", () => addToCart(product));


        bottom.appendChild(button);

        card.append(
            title,
            details,
            barcode,
            priceDetails,
            bottom
        );

        searchResults.appendChild(card);

    });

}


/* AJOUTER AU PANIER */

function addToCart(product) {

    const id = Number(product.variant_id);

    const existing = cart.find(
        item => item.variant_id === id
    );


    if (existing) {

        if (existing.quantity >= Number(product.quantity)) {

            alert("Stock insuffisant.");

            return;
        }

        existing.quantity++;

    } else {

        if (Number(product.quantity) < 1) {

            alert("Ce produit est en rupture de stock.");

            return;
        }

        cart.push({

            variant_id: id,

            product_name: product.product_name,

            brand: product.brand,

            color: product.color,

            size: product.size,

            barcode: product.barcode,

            purchase_price: Number(product.purchase_price),

            sale_price: Number(product.sale_price),

            available: Number(product.quantity),

            quantity: 1

        });

    }

    renderCart();

}


/* AFFICHER LE PANIER */

function renderCart() {

    cartContainer.innerHTML = "";


    if (!cart.length) {

        cartContainer.innerHTML =
            '<div class="empty-message">Le panier est vide.</div>';

        totalPrice.textContent = "0.00 DH";

        purchaseTotal.textContent = "0.00 DH";

        profitTotal.textContent = "0.00 DH";

        confirmSaleButton.disabled = true;

        clearCartButton.disabled = true;

        return;
    }


    let totalSelling = 0;

    let totalBuying = 0;

    let totalProfit = 0;


    cart.forEach((item, index) => {

        const subtotal =
            item.sale_price * item.quantity;

        const buyingSubtotal =
            item.purchase_price * item.quantity;

        const itemProfit =
            subtotal - buyingSubtotal;


        totalSelling += subtotal;

        totalBuying += buyingSubtotal;

        totalProfit += itemProfit;


        const card = document.createElement("div");

        card.className = "border rounded-3 p-3 mb-2";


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

        barcode.textContent =
            "Barcode: " + (item.barcode || "-");


        const price = document.createElement("div");

        price.className = "price-details mt-2";

        price.innerHTML =
            "Achat/unité : <strong>" +
            formatPrice(item.purchase_price) +
            "</strong><br>" +

            "Vente/unité : <strong>" +
            formatPrice(item.sale_price) +
            "</strong><br>" +

            "Profit/unité : <strong class='profit-text'>" +
            formatPrice(item.sale_price - item.purchase_price) +
            "</strong>";


        const controls = document.createElement("div");

        controls.className =
            "d-flex justify-content-between align-items-center mt-3";


        const quantityBox = document.createElement("div");

        quantityBox.className =
            "d-flex align-items-center gap-2";


        const minus = document.createElement("button");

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


        const subtotalText = document.createElement("div");

        subtotalText.className = "text-end";

        subtotalText.innerHTML =
            "<strong>" + formatPrice(subtotal) + "</strong><br>" +
            "<small class='text-muted'>Achat total : " +
            formatPrice(buyingSubtotal) + "</small><br>" +
            "<small class='text-success'>Profit : " +
            formatPrice(itemProfit) + "</small>";


        controls.append(quantityBox, subtotalText);

        card.append(
            title,
            details,
            barcode,
            price,
            controls
        );

        cartContainer.appendChild(card);

    });


    totalPrice.textContent = formatPrice(totalSelling);

    purchaseTotal.textContent = formatPrice(totalBuying);

    profitTotal.textContent = formatPrice(totalProfit);


    confirmSaleButton.disabled = false;

    clearCartButton.disabled = false;

}


/* OUVRIR LE SCANNER */

cameraButton.addEventListener("click", async () => {

    if (scannerRunning || scannerStarting) return;

    scannerModal.show();

    scannerMessage.textContent =
        "Préparation de la caméra...";


    if (typeof Html5Qrcode === "undefined") {

        scannerMessage.textContent =
            "Impossible de charger le scanner. Vérifie ta connexion Internet.";

        return;
    }


    scannerStarting = true;

    barcodeDetected = false;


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
            "Caméra activée. Place le code-barres entier dans l'image.";


        await html5QrCode.start(

            selectedCamera.id,

            {
                fps: 15,
                disableFlip: false
            },

            async (decodedText) => {

                if (barcodeDetected) return;

                barcodeDetected = true;

                scannerMessage.textContent =
                    "Code détecté : " + decodedText;


                await stopScanner();

                scannerModal.hide();


                searchInput.value = decodedText;

                await searchProducts(decodedText);

            },

            () => {}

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


/* ARRÊTER LA CAMÉRA */

async function stopScanner() {

    if (html5QrCode) {

        try {

            if (scannerRunning) {

                await html5QrCode.stop();

            }

        } catch (error) {

            console.warn(error);

        }


        try {

            await html5QrCode.clear();

        } catch (error) {

            console.warn(error);

        }

    }


    html5QrCode = null;

    scannerRunning = false;

    scannerStarting = false;

}


scannerModalElement.addEventListener("hidden.bs.modal", () => {

    stopScanner();

});


/* RECHERCHE AUTOMATIQUE */

searchInput.addEventListener("input", () => {

    clearTimeout(searchTimeout);

    const query = searchInput.value.trim();

    searchTimeout = setTimeout(
        () => searchProducts(query),
        300
    );

});


/* RECHERCHE AVEC ENTER */

searchInput.addEventListener("keydown", event => {

    if (event.key === "Enter") {

        event.preventDefault();

        clearTimeout(searchTimeout);

        searchProducts(searchInput.value.trim());

    }

});


/* VIDER LE PANIER */

clearCartButton.addEventListener("click", () => {

    if (!confirm("Vider le panier ?")) return;

    cart = [];

    renderCart();

    saleMessage.innerHTML = "";

});


/* CONFIRMER LA VENTE */

confirmSaleButton.addEventListener("click", async () => {

    if (!cart.length) return;

    if (!confirm("Confirmer cette vente ?")) return;


    confirmSaleButton.disabled = true;

    saleMessage.textContent =
        "Enregistrement en cours...";


    try {

        const response = await fetch("../api/sales.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({

                csrf_token: csrfToken,

                items: cart.map(item => ({

                    variant_id: item.variant_id,

                    quantity: item.quantity

                }))

            })

        });


        const data = await response.json();


        if (!response.ok || !data.success) {

            throw new Error(
                data.message || "Erreur lors de la vente."
            );

        }


        cart = [];

        renderCart();


        saleMessage.innerHTML =
            '<div class="alert alert-success">' +
            'Vente #' + data.sale_id +
            ' enregistrée avec succès. Total: ' +
            formatPrice(data.total) +
            '</div>';


        searchResults.innerHTML =
            '<div class="alert alert-success">' +
            'Vente enregistrée. Tu peux commencer une nouvelle vente.' +
            '</div>';


        searchInput.value = "";

        searchInput.focus();


    } catch (error) {

        saleMessage.innerHTML = "";

        const alertBox = document.createElement("div");

        alertBox.className = "alert alert-danger";

        alertBox.textContent = error.message;

        saleMessage.appendChild(alertBox);


    } finally {

        confirmSaleButton.disabled = cart.length === 0;

    }

});


/* BARCODE ARRIVANT DEPUIS LE DASHBOARD */

window.addEventListener("DOMContentLoaded", () => {

    const params = new URLSearchParams(window.location.search);

    const barcode = params.get("barcode");


    if (barcode) {

        searchInput.value = barcode;

        searchProducts(barcode);


        // Nettoyer l'URL après récupération du code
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
