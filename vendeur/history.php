<?php

require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

require_once __DIR__ . "/../includes/languages.php";
require_once __DIR__ . "/../includes/sidebar.php";

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

$moroccoTimezone = new DateTimeZone("Africa/Casablanca");
$utcTimezone = new DateTimeZone("UTC");

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// HELPERS

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function money($value): string
{
    return number_format((float) $value, 2);
}

function localDate($value): string
{
    global $utcTimezone, $moroccoTimezone;

    if (empty($value)) {
        return "-";
    }

    try {
        return (new DateTimeImmutable($value, $utcTimezone))
            ->setTimezone($moroccoTimezone)
            ->format("d/m/Y H:i");
    } catch (Throwable $e) {
        return (string) $value;
    }
}

// DETECT PRODUCT IMAGE COLUMN

$imageColumn = null;

$columnsStmt = $pdo->query("SHOW COLUMNS FROM products");
$productColumns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);

foreach (["image", "image_path", "image_url", "photo", "picture"] as $column) {
    if (in_array($column, $productColumns, true)) {
        $imageColumn = $column;
        break;
    }
}

$imageSelect = $imageColumn
    ? "p.`" . $imageColumn . "` AS product_image"
    : "NULL AS product_image";

// LOAD SALES

$stmt = $pdo->query("
    SELECT
        s.id,
        s.total,
        s.status,
        s.created_at,
        s.cancelled_at,
        s.cancellation_reason,
        u.full_name,

        COALESCE(net.net_amount, 0) AS net_amount,
        COALESCE(net.returned_amount, 0) AS returned_amount

    FROM sales s

    LEFT JOIN users u
        ON u.id = s.user_id

    LEFT JOIN (
        SELECT
            sd.sale_id,

            SUM(sd.subtotal) AS original_amount,

            SUM(
                COALESCE(rd.returned_amount, 0)
            ) AS returned_amount,

            SUM(
                GREATEST(
                    sd.quantity - COALESCE(rd.returned_quantity, 0),
                    0
                ) * sd.unit_price
            ) AS net_amount

        FROM sale_details sd

        LEFT JOIN (
            SELECT
                sale_detail_id,
                SUM(quantity) AS returned_quantity,
                SUM(subtotal) AS returned_amount
            FROM return_details
            GROUP BY sale_detail_id
        ) rd
            ON rd.sale_detail_id = sd.id

        GROUP BY sd.sale_id
    ) net
        ON net.sale_id = s.id

    ORDER BY s.created_at DESC, s.id DESC
");

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// LOAD SALE DETAILS AND RETURNS

$detailsStmt = $pdo->query("
    SELECT
        sd.id AS sale_detail_id,
        sd.sale_id,
        sd.variant_id,

        p.name AS product_name,
        p.brand,
        $imageSelect,

        pv.color,
        pv.size,
        pv.barcode,

        sd.quantity AS sold_quantity,
        sd.unit_price,
        sd.unit_cost,
        sd.subtotal AS original_subtotal,

        COALESCE(rd.returned_quantity, 0) AS returned_quantity,
        COALESCE(rd.returned_amount, 0) AS returned_amount

    FROM sale_details sd

    INNER JOIN product_variants pv
        ON pv.id = sd.variant_id

    INNER JOIN products p
        ON p.id = pv.product_id

    LEFT JOIN (
        SELECT
            sale_detail_id,
            SUM(quantity) AS returned_quantity,
            SUM(subtotal) AS returned_amount
        FROM return_details
        GROUP BY sale_detail_id
    ) rd
        ON rd.sale_detail_id = sd.id

    ORDER BY sd.sale_id DESC, sd.id ASC
");

$allDetails = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

$detailsBySale = [];

foreach ($allDetails as $detail) {
    $detailsBySale[$detail["sale_id"]][] = $detail;
}

// STATISTICS

$totalSales = 0;
$totalAmount = 0;
$cancelledSales = 0;
$fullyReturnedSales = 0;
$totalReturnedAmount = 0;

foreach ($sales as $sale) {

    if ($sale["status"] === "cancelled") {
        $cancelledSales++;
        continue;
    }

    $netAmount = (float) $sale["net_amount"];

    $totalReturnedAmount += (float) $sale["returned_amount"];

    if ($netAmount > 0) {
        $totalSales++;
        $totalAmount += $netAmount;
    } else {
        $fullyReturnedSales++;
    }
}

?>

<!DOCTYPE html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $isArabic ? "سجل المبيعات" : "Historique des ventes" ?>
        - SmartStock
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
        }

        .ss-with-sidebar {
            margin-inline-start: 258px;
            min-height: 100vh;
            padding: 1px 20px 30px;
        }

        .main-container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 15px;
        }

        .page-title {
            color: #343a40;
            font-weight: 700;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
            height: 100%;
        }

        .stat-number {
            color: #6c63ff;
            font-size: 24px;
            font-weight: bold;
        }

        .sale-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .sale-number {
            color: #6c63ff;
            font-weight: bold;
            font-size: 17px;
        }

        .btn-purple {
            background: #6c63ff;
            color: white;
            border: 1px solid #6c63ff;
        }

        .btn-purple:hover {
            background: #574fe0;
            border-color: #574fe0;
            color: white;
        }

        .table th {
            background: #f1f0ff;
            white-space: nowrap;
            font-size: 13px;
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .empty-state {
            background: white;
            padding: 45px 20px;
            text-align: center;
            border-radius: 12px;
        }

        .product-image {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            background: #f8f9fa;
        }

        .amount-positive {
            color: #198754;
            font-weight: bold;
        }

        .amount-negative {
            color: #dc3545;
            font-weight: bold;
        }

        .sale-total {
            color: #6c63ff;
            font-size: 24px;
            font-weight: bold;
        }

        .returned-info {
            background: #fff8e8;
            border-radius: 8px;
            padding: 10px 12px;
            margin-top: 12px;
            font-size: 13px;
        }

        .return-modal-item {
            border: 1px solid #eee;
            border-radius: 9px;
            padding: 12px;
            margin-bottom: 10px;
        }

        .return-quantity {
            max-width: 100px;
        }

        .modal-header {
            background: #f1f0ff;
        }

        @media(max-width: 900px) {
            .ss-with-sidebar {
                margin-inline-start: 0;
                padding: 1px 12px 25px;
            }
        }

        @media(max-width: 576px) {

            .sale-card {
                padding: 14px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-number {
                font-size: 20px;
            }

        }

    </style>

</head>

<body>

<div class="ss-with-sidebar">

<div class="main-container">

    <!-- HEADER -->

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>

            <h2 class="page-title">
                <?= $isArabic ? "سجل المبيعات" : "Historique des ventes" ?>
            </h2>

            <p class="text-muted mb-0">
                <?= $isArabic
                    ? "جميع عمليات البيع والإرجاع والإلغاء."
                    : "Consultez les ventes, les retours et les annulations." ?>
            </p>

        </div>

        <div class="d-flex flex-wrap gap-2">

            <a href="index.php" class="btn btn-purple">
                <?= $isArabic ? "عملية بيع جديدة" : "Nouvelle vente" ?>
            </a>

        </div>

    </div>

    <!-- STATISTICS -->

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted small">
                    <?= $isArabic ? "المبيعات النشطة" : "Ventes actives" ?>
                </div>
                <div class="stat-number"><?= $totalSales ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted small">
                    <?= $isArabic ? "المبيعات الملغاة" : "Ventes annulées" ?>
                </div>
                <div class="stat-number text-danger"><?= $cancelledSales ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted small">
                    <?= $isArabic ? "المبيعات المرتجعة بالكامل" : "Ventes entièrement retournées" ?>
                </div>
                <div class="stat-number text-warning"><?= $fullyReturnedSales ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted small">
                    <?= $isArabic ? "مجموع المبيعات الصافي" : "Total net des ventes" ?>
                </div>
                <div class="stat-number"><?= money($totalAmount) ?> DH</div>
            </div>
        </div>

    </div>

    <!-- RETURNED AMOUNT -->

    <?php if ($totalReturnedAmount > 0): ?>

        <div class="alert alert-warning mb-4">
            <strong>
                <?= $isArabic ? "مجموع المبالغ المسترجعة:" : "Total des remboursements :" ?>
            </strong>
            <?= money($totalReturnedAmount) ?> DH
        </div>

    <?php endif; ?>

    <div id="messageBox"></div>

    <!-- EMPTY STATE -->

    <?php if (empty($sales)): ?>

        <div class="empty-state">

            <h5>
                <?= $isArabic ? "لا توجد مبيعات مسجلة" : "Aucune vente enregistrée" ?>
            </h5>

            <p class="text-muted mb-3">
                <?= $isArabic
                    ? "ستظهر المبيعات هنا بعد تأكيدها."
                    : "Les ventes apparaîtront ici après leur validation." ?>
            </p>

            <a href="index.php" class="btn btn-purple">
                <?= $isArabic ? "إجراء عملية بيع" : "Effectuer une vente" ?>
            </a>

        </div>

    <?php else: ?>

        <!-- SALES LIST -->

        <?php foreach ($sales as $sale): ?>

            <?php

                $isCompleted = $sale["status"] === "completed";

                $saleDetails = $detailsBySale[$sale["id"]] ?? [];

                $netAmount = $isCompleted
                    ? (float) $sale["net_amount"]
                    : 0;

                $returnedAmount = (float) $sale["returned_amount"];

                $isFullyReturned = (
                    $isCompleted &&
                    $netAmount <= 0 &&
                    $returnedAmount > 0
                );

                $hasRemainingItems = false;

                foreach ($saleDetails as $detailCheck) {
                    $remainingCheck = max(
                        0,
                        (int) $detailCheck["sold_quantity"] -
                        (int) $detailCheck["returned_quantity"]
                    );

                    if ($remainingCheck > 0) {
                        $hasRemainingItems = true;
                        break;
                    }
                }

            ?>

            <div class="sale-card">

                <!-- SALE HEADER -->

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

                    <div>

                        <div class="sale-number">
                            <?= $isArabic ? "عملية بيع رقم" : "Vente #" ?>
                            <?= (int) $sale["id"] ?>
                        </div>

                        <div class="text-muted small mt-1">
                            <?= h(localDate($sale["created_at"])) ?>
                        </div>

                        <div class="small mt-2">
                            <?= $isArabic ? "البائع:" : "Vendeur :" ?>
                            <strong>
                                <?= h(
                                    $sale["full_name"] ??
                                    ($isArabic ? "مستخدم غير معروف" : "Utilisateur inconnu")
                                ) ?>
                            </strong>
                        </div>

                        <div class="mt-2">

                            <?php if (!$isCompleted): ?>

                                <span class="badge bg-danger">
                                    <?= $isArabic ? "ملغاة" : "Annulée" ?>
                                </span>

                            <?php elseif ($isFullyReturned): ?>

                                <span class="badge bg-warning text-dark">
                                    <?= $isArabic ? "مرتجعة بالكامل" : "Entièrement retournée" ?>
                                </span>

                            <?php elseif ($returnedAmount > 0): ?>

                                <span class="badge bg-info text-dark">
                                    <?= $isArabic ? "إرجاع جزئي" : "Retour partiel" ?>
                                </span>

                            <?php else: ?>

                                <span class="badge bg-success">
                                    <?= $isArabic ? "مكتملة" : "Terminée" ?>
                                </span>

                            <?php endif; ?>

                        </div>

                        <?php if (!$isCompleted): ?>

                            <div class="small text-muted mt-2">
                                <?= $isArabic ? "تاريخ الإلغاء:" : "Date d'annulation :" ?>
                                <?= h(localDate($sale["cancelled_at"])) ?>
                            </div>

                            <?php if (!empty($sale["cancellation_reason"])): ?>
                                <div class="small text-muted">
                                    <?= $isArabic ? "السبب:" : "Motif :" ?>
                                    <?= h($sale["cancellation_reason"]) ?>
                                </div>
                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                    <!-- AMOUNTS AND ACTIONS -->

                    <div class="text-end">

                        <div class="text-muted small">
                            <?= $isArabic ? "المبلغ الصافي" : "Montant net" ?>
                        </div>

                        <div class="sale-total">
                            <?= money($netAmount) ?> DH
                        </div>

                        <div class="small text-muted">
                            <?= $isArabic ? "المبلغ الأصلي:" : "Montant original :" ?>
                            <?= money($sale["total"]) ?> DH
                        </div>

                        <?php if ($returnedAmount > 0): ?>
                            <div class="small text-danger">
                                <?= $isArabic ? "المبلغ المسترجع:" : "Montant retourné :" ?>
                                -<?= money($returnedAmount) ?> DH
                            </div>
                        <?php endif; ?>

                        <?php if ($isCompleted && $hasRemainingItems): ?>

                            <button
                                type="button"
                                class="btn btn-purple btn-sm mt-2 return-sale-btn"
                                data-sale-id="<?= (int) $sale["id"] ?>"
                            >
                                <?= $isArabic ? "إرجاع منتجات" : "Retourner des produits" ?>
                            </button>

                        <?php endif; ?>

                        <?php if ($isCompleted): ?>

                            <button
                                type="button"
                                class="btn btn-outline-danger btn-sm mt-2 cancel-sale-btn"
                                data-sale-id="<?= (int) $sale["id"] ?>"
                            >
                                <?= $isArabic ? "إلغاء البيع" : "Annuler la vente" ?>
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- SALE DETAILS -->

                <div class="table-responsive">

                    <table class="table table-bordered align-middle mb-0">

                        <thead>
                            <tr>
                                <th><?= $isArabic ? "المنتج" : "Produit" ?></th>
                                <th><?= $isArabic ? "النوع / النسخة" : "Variante" ?></th>
                                <th><?= $isArabic ? "المباع" : "Vendu" ?></th>
                                <th><?= $isArabic ? "المرتجع" : "Retourné" ?></th>
                                <th><?= $isArabic ? "المتبقي" : "Restant" ?></th>
                                <th><?= $isArabic ? "سعر الوحدة" : "Prix unitaire" ?></th>
                                <th><?= $isArabic ? "المبلغ المسترجع" : "Remboursé" ?></th>
                                <th><?= $isArabic ? "المجموع الصافي" : "Total net" ?></th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($saleDetails as $detail): ?>

                            <?php

                                $soldQuantity = (int) $detail["sold_quantity"];
                                $returnedQuantity = (int) $detail["returned_quantity"];

                                $remainingQuantity = max(
                                    0,
                                    $soldQuantity - $returnedQuantity
                                );

                                if (!$isCompleted) {
                                    $remainingQuantity = 0;
                                }

                                $retainedSubtotal = round(
                                    $remainingQuantity * (float) $detail["unit_price"],
                                    2
                                );

                                $image = trim(
                                    (string) ($detail["product_image"] ?? "")
                                );

                                if ($image !== "") {
                                    if (!preg_match('#^(https?://|//|/)#i', $image)) {
                                        $image = "../" . ltrim(
                                            preg_replace('#^\./#', '', $image),
                                            '/'
                                        );
                                    }
                                }

                            ?>

                            <tr>

                                <td>

                                    <div class="d-flex align-items-center gap-2">

                                        <?php if ($image !== ""): ?>
                                            <img
                                                src="<?= h($image) ?>"
                                                class="product-image"
                                                alt="<?= h($detail["product_name"]) ?>"
                                                onerror="this.style.display='none'"
                                            >
                                        <?php endif; ?>

                                        <div>

                                            <strong><?= h($detail["product_name"]) ?></strong>

                                            <?php if (!empty($detail["brand"])): ?>
                                                <div class="small text-muted">
                                                    <?= h($detail["brand"]) ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($detail["barcode"])): ?>
                                                <div class="small text-muted">
                                                    Barcode: <?= h($detail["barcode"]) ?>
                                                </div>
                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </td>

                                <td>
                                    <?= h(
                                        trim(
                                            ($detail["color"] ?? "") .
                                            " " .
                                            ($detail["size"] ?? "")
                                        ) ?: "-"
                                    ) ?>
                                </td>

                                <td><?= $soldQuantity ?></td>

                                <td>
                                    <?php if ($returnedQuantity > 0): ?>
                                        <span class="text-danger fw-bold">
                                            <?= $returnedQuantity ?>
                                        </span>
                                    <?php else: ?>
                                        0
                                    <?php endif; ?>
                                </td>

                                <td><strong><?= $remainingQuantity ?></strong></td>

                                <td><?= money($detail["unit_price"]) ?> DH</td>

                                <td>
                                    <?php if ((float) $detail["returned_amount"] > 0): ?>
                                        <span class="text-danger">
                                            -<?= money($detail["returned_amount"]) ?> DH
                                        </span>
                                    <?php else: ?>
                                        0.00 DH
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong class="amount-positive">
                                        <?= money($retainedSubtotal) ?> DH
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($saleDetails)): ?>

                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    <?= $isArabic
                                        ? "لا توجد تفاصيل متاحة."
                                        : "Aucun détail disponible." ?>
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <?php if ($returnedAmount > 0): ?>

                    <div class="returned-info">

                        <strong>
                            <?= $isArabic
                                ? "معلومات الإرجاع:"
                                : "Informations sur les retours :" ?>
                        </strong>

                        <div class="mt-1">
                            <?= $isArabic
                                ? "المبلغ الذي تم إرجاعه:"
                                : "Montant remboursé :" ?>

                            <span class="text-danger fw-bold">
                                <?= money($returnedAmount) ?> DH
                            </span>
                        </div>

                        <div>
                            <?= $isArabic
                                ? "المبلغ المتبقي من البيع:"
                                : "Montant conservé :" ?>

                            <span class="amount-positive">
                                <?= money($netAmount) ?> DH
                            </span>
                        </div>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
</div>

<!-- RETURN MODAL -->

<div
    class="modal fade"
    id="returnModal"
    tabindex="-1"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title fw-bold">
                    <?= $isArabic ? "إرجاع منتجات" : "Retourner des produits" ?>
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>

            <div class="modal-body">

                <div class="alert alert-info small">
                    <?= $isArabic
                        ? "اختاري الكمية المراد إرجاعها. لا يمكن إرجاع أكثر من الكمية المتبقية."
                        : "Choisissez la quantité à retourner. Elle ne peut pas dépasser la quantité restante." ?>
                </div>

                <div id="returnItemsContainer"></div>

                <div class="mt-3">

                    <label for="returnReason" class="form-label fw-bold">
                        <?= $isArabic ? "سبب الإرجاع (اختياري)" : "Motif du retour (facultatif)" ?>
                    </label>

                    <textarea
                        id="returnReason"
                        class="form-control"
                        rows="2"
                        maxlength="255"
                        placeholder="<?= $isArabic ? "اكتبي سبب الإرجاع..." : "Saisissez le motif du retour..." ?>"
                    ></textarea>

                </div>

                <div class="mt-3 p-3 rounded bg-light">

                    <div class="d-flex justify-content-between align-items-center">

                        <strong>
                            <?= $isArabic ? "مبلغ الإرجاع المتوقع:" : "Remboursement estimé :" ?>
                        </strong>

                        <strong class="text-danger" id="returnTotal">
                            0.00 DH
                        </strong>

                    </div>

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    <?= $isArabic ? "إغلاق" : "Fermer" ?>
                </button>

                <button
                    type="button"
                    class="btn btn-purple"
                    id="confirmReturnBtn"
                >
                    <?= $isArabic ? "تأكيد الإرجاع" : "Confirmer le retour" ?>
                </button>

            </div>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const csrfToken = <?= json_encode($csrfToken) ?>;
const isArabic = <?= $isArabic ? "true" : "false" ?>;

const returnModalElement = document.getElementById("returnModal");
const returnModal = new bootstrap.Modal(returnModalElement);

const returnItemsContainer = document.getElementById("returnItemsContainer");
const returnTotalElement = document.getElementById("returnTotal");
const confirmReturnBtn = document.getElementById("confirmReturnBtn");

let currentReturnSaleId = null;

// SALES DATA FOR RETURN MODAL

const salesDetails = <?= json_encode(
    $detailsBySale,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
) ?>;

// OPEN RETURN MODAL

document.querySelectorAll(".return-sale-btn").forEach(button => {

    button.addEventListener("click", function () {

        const saleId = Number(this.dataset.saleId);

        currentReturnSaleId = saleId;

        const details = salesDetails[saleId] || [];

        returnItemsContainer.innerHTML = "";

        document.getElementById("returnReason").value = "";

        let availableItems = 0;

        details.forEach(detail => {

            const sold = Number(detail.sold_quantity);
            const returned = Number(detail.returned_quantity);
            const remaining = Math.max(0, sold - returned);
            const price = Number(detail.unit_price);

            if (remaining <= 0) {
                return;
            }

            availableItems++;

            const item = document.createElement("div");

            item.className = "return-modal-item";

            const title = document.createElement("div");
            title.className = "fw-bold mb-2";
            title.textContent = detail.product_name;

            const variant = document.createElement("div");
            variant.className = "small text-muted mb-2";

            const variantText = [
                detail.color || "",
                detail.size || ""
            ].filter(Boolean).join(" ");

            variant.textContent = variantText || "-";

            const info = document.createElement("div");
            info.className = "small mb-2";

            info.textContent = isArabic
                ? `المتبقي: ${remaining} | سعر الوحدة: ${price.toFixed(2)} DH`
                : `Restant : ${remaining} | Prix unitaire : ${price.toFixed(2)} DH`;

            const row = document.createElement("div");
            row.className = "d-flex justify-content-between align-items-center gap-2 flex-wrap";

            const label = document.createElement("label");
            label.className = "form-label mb-0";

            label.textContent = isArabic
                ? "الكمية المراد إرجاعها:"
                : "Quantité à retourner :";

            const input = document.createElement("input");

            input.type = "number";
            input.className = "form-control form-control-sm return-quantity";
            input.min = "0";
            input.max = String(remaining);
            input.step = "1";
            input.value = "0";

            input.dataset.detailId = String(detail.sale_detail_id);
            input.dataset.price = String(price);
            input.dataset.remaining = String(remaining);

            input.addEventListener("input", updateReturnTotal);

            row.appendChild(label);
            row.appendChild(input);

            item.appendChild(title);
            item.appendChild(variant);
            item.appendChild(info);
            item.appendChild(row);

            returnItemsContainer.appendChild(item);

        });

        if (availableItems === 0) {

            returnItemsContainer.textContent = isArabic
                ? "لا توجد منتجات متبقية للإرجاع."
                : "Aucun produit restant à retourner.";

        }

        updateReturnTotal();

        returnModal.show();

    });

});

// CALCULATE ESTIMATED REFUND

function updateReturnTotal() {

    let total = 0;

    document.querySelectorAll(".return-quantity").forEach(input => {

        let quantity = parseInt(input.value, 10);

        if (!Number.isFinite(quantity) || quantity < 0) {
            quantity = 0;
        }

        const maximum = Number(input.dataset.remaining);

        if (quantity > maximum) {
            quantity = maximum;
            input.value = String(maximum);
        }

        total += quantity * Number(input.dataset.price);

    });

    returnTotalElement.textContent = total.toFixed(2) + " DH";

}

// SUBMIT RETURN

confirmReturnBtn.addEventListener("click", async function () {

    if (!currentReturnSaleId) {
        return;
    }

    const items = [];

    let invalid = false;

    document.querySelectorAll(".return-quantity").forEach(input => {

        const quantity = parseInt(input.value, 10) || 0;

        const maximum = Number(input.dataset.remaining);

        if (
            quantity < 0 ||
            quantity > maximum ||
            !Number.isInteger(quantity)
        ) {
            invalid = true;
            return;
        }

        if (quantity > 0) {

            items.push({
                sale_detail_id: Number(input.dataset.detailId),
                quantity: quantity
            });

        }

    });

    if (invalid) {

        alert(
            isArabic
                ? "تحققي من الكميات المدخلة."
                : "Vérifiez les quantités saisies."
        );

        return;
    }

    if (items.length === 0) {

        alert(
            isArabic
                ? "اختاري كمية واحدة على الأقل."
                : "Choisissez au moins une quantité à retourner."
        );

        return;
    }

    const reason = document.getElementById("returnReason").value.trim();

    if (reason.length > 255) {

        alert(
            isArabic
                ? "السبب طويل جداً. الحد الأقصى 255 حرفاً."
                : "Le motif est trop long. Maximum 255 caractères."
        );

        return;
    }

    const confirmation = isArabic
        ? "هل تريدين تأكيد إرجاع المنتجات المحددة؟"
        : "Confirmer le retour des produits sélectionnés ?";

    if (!confirm(confirmation)) {
        return;
    }

    this.disabled = true;

    this.textContent = isArabic
        ? "جارٍ التسجيل..."
        : "Enregistrement...";

    try {

        const response = await fetch("../api/return_sale.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                csrf_token: csrfToken,
                sale_id: Number(currentReturnSaleId),
                items: items,
                reason: reason
            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message ||
                (
                    isArabic
                        ? "تعذر تسجيل الإرجاع."
                        : "Impossible d'enregistrer le retour."
                )
            );

        }

        alert(
            isArabic
                ? "تم تسجيل الإرجاع بنجاح. المبلغ المسترجع: " +
                    Number(result.total_refund).toFixed(2) + " DH"
                : "Retour enregistré avec succès. Remboursement : " +
                    Number(result.total_refund).toFixed(2) + " DH"
        );

        window.location.reload();

    } catch (error) {

        alert(
            error.message ||
            (
                isArabic
                    ? "حدث خطأ أثناء تسجيل الإرجاع."
                    : "Une erreur est survenue pendant le retour."
            )
        );

        this.disabled = false;

        this.textContent = isArabic
            ? "تأكيد الإرجاع"
            : "Confirmer le retour";

    }

});

// CANCEL SALE

document.querySelectorAll(".cancel-sale-btn").forEach(button => {

    button.addEventListener("click", async function () {

        const saleId = this.dataset.saleId;

        const confirmation = isArabic
            ? "هل أنت متأكد من إلغاء عملية البيع رقم #" + saleId + "؟ سيتم إرجاع الكمية المتبقية فقط إلى المخزون."
            : "Confirmer l'annulation de la vente #" + saleId + " ? Seule la quantité restante sera remise en stock.";

        if (!confirm(confirmation)) {
            return;
        }

        const reason = prompt(
            isArabic
                ? "سبب الإلغاء (اختياري):"
                : "Motif d'annulation (facultatif) :"
        );

        if (reason === null) {
            return;
        }

        if (reason.length > 255) {

            alert(
                isArabic
                    ? "السبب طويل جداً. الحد الأقصى 255 حرفاً."
                    : "Le motif est trop long. Maximum 255 caractères."
            );

            return;
        }

        this.disabled = true;

        try {

            const response = await fetch("../api/cancel_sale.php", {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({
                    csrf_token: csrfToken,
                    sale_id: Number(saleId),
                    reason: reason.trim()
                })

            });

            const result = await response.json();

            if (!response.ok || !result.success) {

                throw new Error(
                    result.message ||
                    (
                        isArabic
                            ? "تعذر إلغاء البيع."
                            : "Impossible d'annuler la vente."
                    )
                );

            }

            alert(
                isArabic
                    ? "تم إلغاء البيع وإرجاع الكمية المتبقية إلى المخزون بنجاح."
                    : "Vente annulée et quantité restante remise en stock avec succès."
            );

            window.location.reload();

        } catch (error) {

            alert(
                error.message ||
                (
                    isArabic
                        ? "حدث خطأ أثناء الإلغاء."
                        : "Une erreur est survenue."
                )
            );

            this.disabled = false;

        }

    });

});

</script>

</body>
</html>
