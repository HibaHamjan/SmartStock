<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

date_default_timezone_set("UTC");

$userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
$selectedMonth = $_GET["month"] ?? date("Y-m");

if (!$userId || $userId <= 0) {
    header("Location: index.php");
    exit;
}

if (!is_string($selectedMonth) || !preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date("Y-m");
}

[$year, $month] = array_map("intval", explode("-", $selectedMonth));

if (!checkdate($month, 1, $year)) {
    $selectedMonth = date("Y-m");
    [$year, $month] = array_map("intval", explode("-", $selectedMonth));
}

$monthStart = sprintf("%04d-%02d-01 00:00:00", $year, $month);

$monthEnd = date(
    "Y-m-d H:i:s",
    strtotime($monthStart . " +1 month")
);

/*
|--------------------------------------------------------------------------
| SELLER
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT id, full_name
     FROM users
     WHERE id = ?"
);

$stmt->execute([$userId]);

$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    header("Location: index.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| SALES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT
        id,
        total,
        status,
        created_at,
        cancelled_at,
        cancellation_reason
     FROM sales
     WHERE user_id = ?
       AND created_at >= ?
       AND created_at < ?
     ORDER BY created_at DESC, id DESC"
);

$stmt->execute([
    $userId,
    $monthStart,
    $monthEnd
]);

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| SALE DETAILS + RETURNS
|--------------------------------------------------------------------------
*/

$saleDetails = [];

if (!empty($sales)) {

    $saleIds = array_map(
        "intval",
        array_column($sales, "id")
    );

    $placeholders = implode(
        ",",
        array_fill(0, count($saleIds), "?")
    );

    $sql = "
        SELECT
            sd.id AS sale_detail_id,
            sd.sale_id,
            sd.quantity AS sold_quantity,
            sd.unit_price,
            sd.unit_cost,
            sd.subtotal,

            p.name AS product_name,
            p.brand,
            p.image_url,

            pv.sku,
            pv.barcode,
            pv.color,
            pv.size,

            COALESCE(rd.returned_quantity, 0) AS returned_quantity,
            COALESCE(rd.refunded_amount, 0) AS refunded_amount,
            COALESCE(rd.sayyar_reversed, 0) AS sayyar_reversed,

            (
                sd.quantity - COALESCE(rd.returned_quantity, 0)
            ) AS remaining_quantity

        FROM sale_details sd

        INNER JOIN product_variants pv
            ON pv.id = sd.variant_id

        INNER JOIN products p
            ON p.id = pv.product_id

        LEFT JOIN (
            SELECT
                sale_detail_id,
                SUM(quantity) AS returned_quantity,
                SUM(subtotal) AS refunded_amount,
                SUM(sayyar_reversed) AS sayyar_reversed
            FROM return_details
            GROUP BY sale_detail_id
        ) rd
            ON rd.sale_detail_id = sd.id

        WHERE sd.sale_id IN ($placeholders)

        ORDER BY sd.sale_id DESC, sd.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($saleIds);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $detail) {
        $saleDetails[$detail["sale_id"]][] = $detail;
    }
}

/*
|--------------------------------------------------------------------------
| SAYYAR
|--------------------------------------------------------------------------
*/

function sellerSayyar(float $unitPrice, float $unitCost): float
{
    $grossProfit = $unitPrice - $unitCost;

    if ($grossProfit < 0) {
        return 0;
    }

    if ($grossProfit < 100) {
        return 10;
    }

    return 20;
}

/*
|--------------------------------------------------------------------------
| SUMMARY
|--------------------------------------------------------------------------
*/

$completedSalesTotal = 0;
$completedRefundsTotal = 0;

$grossProfitTotal = 0;
$sayyarTotal = 0;
$netProfitTotal = 0;

$completedSalesCount = 0;
$cancelledSalesCount = 0;

$totalSoldQuantity = 0;
$totalReturnedQuantity = 0;
$totalRemainingQuantity = 0;

$missingCostCount = 0;

foreach ($sales as $sale) {

    if ($sale["status"] !== "completed") {
        $cancelledSalesCount++;
        continue;
    }

    $completedSalesCount++;

    $completedSalesTotal += (float)$sale["total"];

    foreach ($saleDetails[$sale["id"]] ?? [] as $detail) {

        $sold = (int)$detail["sold_quantity"];
        $returned = (int)$detail["returned_quantity"];
        $remaining = (int)$detail["remaining_quantity"];

        $totalSoldQuantity += $sold;
        $totalReturnedQuantity += $returned;
        $totalRemainingQuantity += $remaining;

        $completedRefundsTotal += (float)$detail["refunded_amount"];

        if ($detail["unit_cost"] === null) {
            if ($remaining > 0) {
                $missingCostCount++;
            }
            continue;
        }

        $unitPrice = (float)$detail["unit_price"];
        $unitCost = (float)$detail["unit_cost"];

        $unitGrossProfit = $unitPrice - $unitCost;

        $grossProfit = $unitGrossProfit * $remaining;

        $sayyarPerUnit = sellerSayyar($unitPrice, $unitCost);

        $sayyar = $sayyarPerUnit * $remaining;

        $netProfit = $grossProfit - $sayyar;

        $grossProfitTotal += $grossProfit;
        $sayyarTotal += $sayyar;
        $netProfitTotal += $netProfit;
    }
}

/*
|--------------------------------------------------------------------------
| FORMATTERS
|--------------------------------------------------------------------------
*/

function sellerMoney($value): string
{
    return number_format(
        (float)$value,
        2,
        ",",
        " "
    ) . " DH";
}

function sellerDate($value): string
{
    if (empty($value)) {
        return "-";
    }

    try {
        return (new DateTimeImmutable(
            $value,
            new DateTimeZone("UTC")
        ))->format("d/m/Y H:i");
    } catch (Exception $e) {
        return "-";
    }
}

?>

<!DOCTYPE html>
<html lang="<?= $isArabic ? "ar" : "fr" ?>"
      dir="<?= $dir ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        SmartStock |
        <?= $isArabic ? "تفاصيل البائع" : "Détails du vendeur" ?>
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

        .details-container {
            max-width: 1450px;
            margin: 35px auto;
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

        .back-button {
            display: inline-block;
            background: #6c63ff;
            color: white;
            padding: 10px 16px;
            border-radius: 9px;
            text-decoration: none;
        }

        .back-button:hover {
            background: #574ee8;
            color: white;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 15px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: white;
            border-radius: 13px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
        }

        .summary-card h3 {
            color: #777;
            font-size: 14px;
        }

        .summary-card .number {
            font-size: 22px;
            font-weight: bold;
            color: #6c63ff;
            overflow-wrap: anywhere;
        }

        .summary-card.profit .number {
            color: #198754;
        }

        .summary-card.sayyar .number {
            color: #dc3545;
        }

        .summary-card.cancelled .number {
            color: #dc3545;
        }

        .sale-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
            border-inline-start: 5px solid #198754;
        }

        .sale-card.cancelled {
            border-inline-start-color: #dc3545;
            background: #fffafa;
        }

        .sale-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 15px;
        }

        .sale-date {
            color: #777;
            font-size: 13px;
        }

        .sale-total {
            font-weight: bold;
            font-size: 18px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .product-table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .product-table th,
        .product-table td {
            padding: 11px 9px;
            border-bottom: 1px solid #eee;
            text-align: start;
            font-size: 13px;
            white-space: nowrap;
            vertical-align: middle;
        }

        .product-table th {
            background: #f8f9fa;
            color: #555;
        }

        /* PRODUCT IMAGE */

        .seller-product-info {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 190px;
        }

        .seller-product-image {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            flex-shrink: 0;
        }

        .sale-profit {
            margin-top: 15px;
            padding: 12px;
            background: #f0fff5;
            border-radius: 8px;
        }

        .cancel-reason {
            margin-top: 12px;
            padding: 10px;
            background: #fff0f0;
            color: #b02a37;
            border-radius: 8px;
            font-size: 13px;
        }

        .empty-sales {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
            color: #777;
        }

        .filter-box {
            background: white;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 25px;
        }

        .note {
            background: #f5f4ff;
            padding: 13px 16px;
            border-radius: 9px;
            color: #555;
            margin-bottom: 20px;
        }

        @media(max-width: 650px) {

            .details-container {
                padding: 12px;
                margin: 15px auto;
            }

            .summary-card {
                padding: 16px;
            }

        }

    </style>

</head>

<body>

<div class="details-container">

    <div class="page-header">

        <div>

            <h2>
                <?= $isArabic
                    ? "تفاصيل مبيعات البائع"
                    : "Détails des ventes du vendeur"
                ?>
            </h2>

            <p class="text-muted mb-0">

                <?= htmlspecialchars(
                    $seller["full_name"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

                —
                <?= htmlspecialchars($selectedMonth, ENT_QUOTES, "UTF-8") ?>

            </p>

        </div>

        <a
            href="index.php?month=<?= urlencode($selectedMonth) ?>"
            class="back-button"
        >
            <?= $isArabic
                ? "العودة إلى لوحة التحكم"
                : "Retour au tableau de bord"
            ?>
        </a>

    </div>

    <!-- MONTH FILTER -->

    <div class="filter-box">

        <form method="GET" class="row g-3 align-items-end">

            <input
                type="hidden"
                name="user_id"
                value="<?= (int)$userId ?>"
            >

            <div class="col-md-4">

                <label class="form-label">
                    <?= $isArabic ? "اختيار الشهر" : "Choisir le mois" ?>
                </label>

                <input
                    type="month"
                    name="month"
                    class="form-control"
                    value="<?= htmlspecialchars($selectedMonth, ENT_QUOTES, "UTF-8") ?>"
                >

            </div>

            <div class="col-md-3">

                <button class="btn btn-primary w-100" type="submit">
                    <?= $isArabic ? "عرض" : "Afficher" ?>
                </button>

            </div>

        </form>

    </div>

    <!-- SUMMARY -->

    <div class="summary-grid">

        <div class="summary-card">

            <h3>
                <?= $isArabic ? "إجمالي المبيعات" : "Total des ventes" ?>
            </h3>

            <div class="number">
                <?= sellerMoney($completedSalesTotal) ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= $isArabic ? "المبالغ المسترجعة" : "Montant remboursé" ?>
            </h3>

            <div class="number">
                <?= sellerMoney($completedRefundsTotal) ?>
            </div>

        </div>

        <div class="summary-card profit">

            <h3>
                <?= $isArabic ? "الربح الخام بعد المرتجعات" : "Bénéfice brut net des retours" ?>
            </h3>

            <div class="number">
                <?= sellerMoney($grossProfitTotal) ?>
            </div>

        </div>

        <div class="summary-card sayyar">

            <h3>
                Sayyar
            </h3>

            <div class="number">
                <?= sellerMoney($sayyarTotal) ?>
            </div>

        </div>

        <div class="summary-card profit">

            <h3>
                <?= $isArabic ? "الربح الصافي بعد Sayyar" : "Bénéfice net après Sayyar" ?>
            </h3>

            <div class="number">
                <?= sellerMoney($netProfitTotal) ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= $isArabic ? "عمليات البيع المكتملة" : "Ventes terminées" ?>
            </h3>

            <div class="number">
                <?= $completedSalesCount ?>
            </div>

        </div>

        <div class="summary-card cancelled">

            <h3>
                <?= $isArabic ? "المبيعات الملغاة" : "Ventes annulées" ?>
            </h3>

            <div class="number">
                <?= $cancelledSalesCount ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= $isArabic ? "الكمية المباعة" : "Quantité vendue" ?>
            </h3>

            <div class="number">
                <?= $totalSoldQuantity ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= $isArabic ? "الكمية المرتجعة" : "Quantité retournée" ?>
            </h3>

            <div class="number">
                <?= $totalReturnedQuantity ?>
            </div>

        </div>

        <div class="summary-card">

            <h3>
                <?= $isArabic ? "الكمية المتبقية" : "Quantité restante" ?>
            </h3>

            <div class="number">
                <?= $totalRemainingQuantity ?>
            </div>

        </div>

    </div>

    <div class="note">

        <?= $isArabic
            ? "الربح الصافي = الربح الخام على الكمية المتبقية - Sayyar. المرتجعات لا تدخل في الربح، والمبيعات الملغاة مستبعدة."
            : "Le bénéfice net = bénéfice brut sur la quantité restante - Sayyar. Les retours et les ventes annulées sont exclus du calcul."
        ?>

        <?php if ($missingCostCount > 0): ?>

            <br>

            <strong class="text-danger">
                <?= $isArabic
                    ? "تنبيه: توجد "
                    : "Attention : "
                ?>

                <?= $missingCostCount ?>

                <?= $isArabic
                    ? " تفاصيل بيع بتكلفة شراء غير مسجلة."
                    : " lignes de vente avec un coût d'achat manquant."
                ?>
            </strong>

        <?php endif; ?>

    </div>

    <!-- SALES LIST -->

    <h4 class="mb-3">

        <?= $isArabic
            ? "سجل العمليات"
            : "Historique des opérations"
        ?>

    </h4>

    <?php if (empty($sales)): ?>

        <div class="empty-sales">

            <?= $isArabic
                ? "لا توجد مبيعات لهذا البائع خلال هذا الشهر."
                : "Aucune vente pour ce vendeur durant ce mois."
            ?>

        </div>

    <?php else: ?>

        <?php foreach ($sales as $sale): ?>

            <?php

            $isCancelled = $sale["status"] === "cancelled";

            $saleGrossProfit = 0;
            $saleSayyar = 0;
            $saleNetProfit = 0;

            $saleRefund = 0;

            $saleMissingCost = false;

            foreach ($saleDetails[$sale["id"]] ?? [] as $detail) {

                $saleRefund += (float)$detail["refunded_amount"];

                if ($detail["unit_cost"] === null) {

                    if ((int)$detail["remaining_quantity"] > 0) {
                        $saleMissingCost = true;
                    }

                    continue;
                }

                $remaining = (int)$detail["remaining_quantity"];

                $unitPrice = (float)$detail["unit_price"];
                $unitCost = (float)$detail["unit_cost"];

                $gross = ($unitPrice - $unitCost) * $remaining;

                $sayyar = sellerSayyar(
                    $unitPrice,
                    $unitCost
                ) * $remaining;

                $saleGrossProfit += $gross;
                $saleSayyar += $sayyar;
                $saleNetProfit += ($gross - $sayyar);
            }

            ?>

            <div class="sale-card <?= $isCancelled ? "cancelled" : "" ?>">

                <div class="sale-header">

                    <div>

                        <h5 class="mb-1">

                            <?= $isArabic
                                ? "عملية البيع رقم "
                                : "Vente n° "
                            ?>

                            <?= (int)$sale["id"] ?>

                        </h5>

                        <div class="sale-date">
                            <?= htmlspecialchars(
                                sellerDate($sale["created_at"]),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </div>

                    </div>

                    <div>

                        <?php if ($isCancelled): ?>

                            <span class="badge bg-danger">
                                <?= $isArabic ? "ملغاة" : "Annulée" ?>
                            </span>

                        <?php else: ?>

                            <span class="badge bg-success">
                                <?= $isArabic ? "مكتملة" : "Terminée" ?>
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

                <div class="sale-total">

                    <?= $isArabic ? "المجموع الأصلي: " : "Total initial : " ?>

                    <?= sellerMoney($sale["total"]) ?>

                </div>

                <?php if (!$isCancelled && $saleRefund > 0): ?>

                    <div class="text-danger mt-2">

                        <?= $isArabic ? "المبلغ المسترجع: " : "Montant remboursé : " ?>

                        <?= sellerMoney($saleRefund) ?>

                    </div>

                <?php endif; ?>

                <div class="table-wrapper">

                    <table class="product-table">

                        <thead>

                            <tr>

                                <th><?= $isArabic ? "المنتج" : "Produit" ?></th>
                                <th><?= $isArabic ? "المباعة" : "Vendue" ?></th>
                                <th><?= $isArabic ? "المرتجعة" : "Retournée" ?></th>
                                <th><?= $isArabic ? "المتبقية" : "Restante" ?></th>
                                <th><?= $isArabic ? "ثمن الشراء" : "Prix achat" ?></th>
                                <th><?= $isArabic ? "ثمن البيع" : "Prix vente" ?></th>
                                <th><?= $isArabic ? "المجموع الأصلي" : "Sous-total initial" ?></th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($saleDetails[$sale["id"]] ?? [] as $detail): ?>

                                <?php
                                    $imageUrl = trim(
                                        (string) ($detail["image_url"] ?? "")
                                    );
                                ?>

                                <tr>

                                    <td>

                                        <div class="seller-product-info">

                                            <?php if ($imageUrl !== ""): ?>

                                                <img
                                                    src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, "UTF-8") ?>"
                                                    alt="<?= htmlspecialchars($detail["product_name"], ENT_QUOTES, "UTF-8") ?>"
                                                    class="seller-product-image"
                                                    loading="lazy"
                                                    onerror="this.remove();"
                                                >

                                            <?php endif; ?>

                                            <div>

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $detail["product_name"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>
                                                </strong>

                                                <?php if (!empty($detail["brand"])): ?>

                                                    <br>

                                                    <small class="text-muted">
                                                        <?= htmlspecialchars(
                                                            $detail["brand"],
                                                            ENT_QUOTES,
                                                            "UTF-8"
                                                        ) ?>
                                                    </small>

                                                <?php endif; ?>

                                                <?php if (!empty($detail["barcode"])): ?>

                                                    <br>

                                                    <small class="text-muted">
                                                        <?= htmlspecialchars(
                                                            $detail["barcode"],
                                                            ENT_QUOTES,
                                                            "UTF-8"
                                                        ) ?>
                                                    </small>

                                                <?php endif; ?>

                                                <?php if (!empty($detail["color"]) || !empty($detail["size"])): ?>

                                                    <br>

                                                    <small class="text-muted">
                                                        <?= htmlspecialchars(
                                                            trim(
                                                                ($detail["color"] ?? "") .
                                                                " " .
                                                                ($detail["size"] ?? "")
                                                            ),
                                                            ENT_QUOTES,
                                                            "UTF-8"
                                                        ) ?>
                                                    </small>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    </td>

                                    <td>
                                        <?= (int)$detail["sold_quantity"] ?>
                                    </td>

                                    <td class="text-danger">
                                        <?= (int)$detail["returned_quantity"] ?>
                                    </td>

                                    <td>
                                        <?= (int)$detail["remaining_quantity"] ?>
                                    </td>

                                    <td>

                                        <?php if ($detail["unit_cost"] !== null): ?>

                                            <?= sellerMoney($detail["unit_cost"]) ?>

                                        <?php else: ?>

                                            —

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= sellerMoney($detail["unit_price"]) ?>
                                    </td>

                                    <td>
                                        <?= sellerMoney($detail["subtotal"]) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <?php if (!$isCancelled): ?>

                    <div class="sale-profit">

                        <?php if ($saleMissingCost): ?>

                            <strong class="text-danger">

                                <?= $isArabic
                                    ? "الربح غير مكتمل: تكلفة شراء بعض المنتجات غير مسجلة."
                                    : "Bénéfice incomplet : coût d'achat manquant pour certains produits."
                                ?>

                            </strong>

                        <?php else: ?>

                            <div>
                                <?= $isArabic ? "الربح الخام: " : "Bénéfice brut : " ?>
                                <strong><?= sellerMoney($saleGrossProfit) ?></strong>
                            </div>

                            <div>
                                Sayyar:
                                <strong class="text-danger"><?= sellerMoney($saleSayyar) ?></strong>
                            </div>

                            <div>
                                <?= $isArabic ? "الربح الصافي: " : "Bénéfice net : " ?>
                                <strong class="text-success"><?= sellerMoney($saleNetProfit) ?></strong>
                            </div>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="cancel-reason">

                        <?= $isArabic
                            ? "هذه العملية ملغاة ولا تدخل في حساب المبيعات أو الأرباح."
                            : "Cette vente est annulée et n'est pas incluse dans les totaux ni les bénéfices."
                        ?>

                        <?php if (!empty($sale["cancellation_reason"])): ?>

                            <br>

                            <?= $isArabic ? "سبب الإلغاء: " : "Motif : " ?>

                            <?= htmlspecialchars(
                                $sale["cancellation_reason"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
