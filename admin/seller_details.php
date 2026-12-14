
<?php

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

// التحقق من المستخدم والشهر
$userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
$selectedMonth = $_GET["month"] ?? date("Y-m");

if (!$userId || $userId <= 0) {
    header("Location: index.php");
    exit;
}

if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date("Y-m");
}

[$year, $month] = array_map("intval", explode("-", $selectedMonth));

if (!checkdate($month, 1, $year)) {
    $selectedMonth = date("Y-m");
    [$year, $month] = array_map("intval", explode("-", $selectedMonth));
}

$monthStart = sprintf("%04d-%02d-01 00:00:00", $year, $month);
$monthEnd = date("Y-m-d H:i:s", strtotime($monthStart . " +1 month"));

// معلومات البائع
$stmt = $pdo->prepare(
    "SELECT id, full_name FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    header("Location: index.php");
    exit;
}

// جميع مبيعات البائع، المكتملة والملغاة
$stmt = $pdo->prepare(
    "SELECT id, total, status, created_at,
            cancelled_at, cancellation_reason
     FROM sales
     WHERE user_id = ?
       AND created_at >= ?
       AND created_at < ?
     ORDER BY created_at DESC"
);

$stmt->execute([$userId, $monthStart, $monthEnd]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب تفاصيل جميع المبيعات باستعلام واحد
$saleDetails = [];

if (!empty($sales)) {

    $saleIds = array_map("intval", array_column($sales, "id"));
    $placeholders = implode(",", array_fill(0, count($saleIds), "?"));

    $stmt = $pdo->prepare(
        "SELECT
            sd.sale_id,
            sd.quantity,
            sd.unit_price,
            sd.unit_cost,
            sd.subtotal,
            p.name AS product_name,
            p.brand,
            pv.sku,
            pv.barcode,
            pv.color,
            pv.size
         FROM sale_details sd
         INNER JOIN product_variants pv ON pv.id = sd.variant_id
         INNER JOIN products p ON p.id = pv.product_id
         WHERE sd.sale_id IN ($placeholders)
         ORDER BY sd.sale_id DESC, sd.id ASC"
    );

    $stmt->execute($saleIds);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $detail) {
        $saleDetails[$detail["sale_id"]][] = $detail;
    }
}

// حساب المجاميع للمبيعات المكتملة فقط
$completedSalesTotal = 0;
$completedProfitTotal = 0;
$completedSalesCount = 0;
$cancelledSalesCount = 0;

foreach ($sales as $sale) {

    if ($sale["status"] === "completed") {

        $completedSalesTotal += (float) $sale["total"];
        $completedSalesCount++;

        foreach ($saleDetails[$sale["id"]] ?? [] as $detail) {

            if ($detail["unit_cost"] !== null) {

                $completedProfitTotal +=
                    ((float) $detail["unit_price"] -
                     (float) $detail["unit_cost"]) *
                    (int) $detail["quantity"];

            }

        }

    } else {

        $cancelledSalesCount++;

    }
}

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= $direction ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        SmartStock |
        <?= $lang === "ar" ? "تفاصيل البائع" : "Détails du vendeur" ?>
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
            max-width: 1100px;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: white;
            border-radius: 13px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .summary-card h3 {
            color: #777;
            font-size: 14px;
        }

        .summary-card .number {
            font-size: 23px;
            font-weight: bold;
            color: #6c63ff;
            overflow-wrap: anywhere;
        }

        .summary-card.profit .number {
            color: #198754;
        }

        .summary-card.cancelled .number {
            color: #dc3545;
        }

        .sale-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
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
            font-size: 19px;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .product-table th,
        .product-table td {
            padding: 11px 9px;
            border-bottom: 1px solid #eee;
            text-align: start;
            font-size: 13px;
        }

        .product-table th {
            background: #f8f9fa;
            color: #555;
        }

        .sale-profit {
            margin-top: 15px;
            color: #198754;
            font-weight: bold;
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

        @media(max-width: 650px) {

            .details-container {
                padding: 12px;
                margin: 15px auto;
            }

            .product-table {
                min-width: 650px;
            }

            .table-wrapper {
                overflow-x: auto;
            }

        }

    </style>

</head>

<body>

<div class="details-container">

    <div class="page-header">

        <div>

            <h2>
                <?= $lang === "ar"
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
                <?= htmlspecialchars($selectedMonth) ?>

            </p>

        </div>

        <a
            href="index.php?month=<?= urlencode($selectedMonth) ?>"
            class="back-button"
        >

            <?= $lang === "ar"
                ? "العودة إلى لوحة التحكم"
                : "Retour au tableau de bord"
            ?>

        </a>

    </div>


    <!-- SUMMARY -->

    <div class="summary-grid">

        <div class="summary-card">

            <h3>
                <?= $lang === "ar"
                    ? "مجموع المبيعات المكتملة"
                    : "Total des ventes terminées"
                ?>
            </h3>

            <div class="number">
                <?= number_format($completedSalesTotal, 2, ",", " ") ?> DH
            </div>

        </div>


        <div class="summary-card profit">

            <h3>
                <?= $lang === "ar"
                    ? "مجموع الأرباح"
                    : "Bénéfice total"
                ?>
            </h3>

            <div class="number">
                <?= number_format($completedProfitTotal, 2, ",", " ") ?> DH
            </div>

        </div>


        <div class="summary-card">

            <h3>
                <?= $lang === "ar"
                    ? "عمليات البيع المكتملة"
                    : "Ventes terminées"
                ?>
            </h3>

            <div class="number">
                <?= $completedSalesCount ?>
            </div>

        </div>


        <div class="summary-card cancelled">

            <h3>
                <?= $lang === "ar"
                    ? "المبيعات الملغاة"
                    : "Ventes annulées"
                ?>
            </h3>

            <div class="number">
                <?= $cancelledSalesCount ?>
            </div>

        </div>

    </div>


    <!-- SALES LIST -->

    <h4 class="mb-3">

        <?= $lang === "ar"
            ? "سجل العمليات"
            : "Historique des opérations"
        ?>

    </h4>


    <?php if (empty($sales)): ?>

        <div class="empty-sales">

            <?= $lang === "ar"
                ? "لا توجد مبيعات لهذا البائع خلال هذا الشهر."
                : "Aucune vente pour ce vendeur durant ce mois."
            ?>

        </div>

    <?php else: ?>


        <?php foreach ($sales as $sale): ?>

            <?php

            $isCancelled = $sale["status"] === "cancelled";

            $saleProfit = 0;
            $hasMissingCost = false;

            foreach ($saleDetails[$sale["id"]] ?? [] as $detail) {

                if ($detail["unit_cost"] === null) {

                    $hasMissingCost = true;

                } else {

                    $saleProfit +=
                        ((float) $detail["unit_price"] -
                         (float) $detail["unit_cost"]) *
                        (int) $detail["quantity"];

                }

            }

            ?>

            <div class="sale-card <?= $isCancelled ? "cancelled" : "" ?>">

                <div class="sale-header">

                    <div>

                        <h5 class="mb-1">

                            <?= $lang === "ar"
                                ? "عملية البيع رقم "
                                : "Vente n° "
                            ?>

                            <?= (int) $sale["id"] ?>

                        </h5>

                        <div class="sale-date">

                            <?= date(
                                "d/m/Y H:i",
                                strtotime($sale["created_at"])
                            ) ?>

                        </div>

                    </div>


                    <div>

                        <?php if ($isCancelled): ?>

                            <span class="badge bg-danger">

                                <?= $lang === "ar"
                                    ? "ملغاة"
                                    : "Annulée"
                                ?>

                            </span>

                        <?php else: ?>

                            <span class="badge bg-success">

                                <?= $lang === "ar"
                                    ? "مكتملة"
                                    : "Terminée"
                                ?>

                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <div class="sale-total">

                    <?= $lang === "ar"
                        ? "المجموع: "
                        : "Total : "
                    ?>

                    <?= number_format(
                        (float) $sale["total"],
                        2,
                        ",",
                        " "
                    ) ?>

                    DH

                </div>


                <div class="table-wrapper">

                    <table class="product-table">

                        <thead>

                            <tr>

                                <th>
                                    <?= $lang === "ar" ? "المنتج" : "Produit" ?>
                                </th>

                                <th>
                                    <?= $lang === "ar" ? "الكمية" : "Quantité" ?>
                                </th>

                                <th>
                                    <?= $lang === "ar" ? "ثمن الشراء" : "Prix achat" ?>
                                </th>

                                <th>
                                    <?= $lang === "ar" ? "ثمن البيع" : "Prix vente" ?>
                                </th>

                                <th>
                                    <?= $lang === "ar" ? "المجموع" : "Sous-total" ?>
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($saleDetails[$sale["id"]] ?? [] as $detail): ?>

                                <tr>

                                    <td>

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

                                    </td>


                                    <td>
                                        <?= (int) $detail["quantity"] ?>
                                    </td>


                                    <td>

                                        <?php if ($detail["unit_cost"] !== null): ?>

                                            <?= number_format(
                                                (float) $detail["unit_cost"],
                                                2,
                                                ",",
                                                " "
                                            ) ?> DH

                                        <?php else: ?>

                                            —

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            (float) $detail["unit_price"],
                                            2,
                                            ",",
                                            " "
                                        ) ?>

                                        DH

                                    </td>


                                    <td>

                                        <?= number_format(
                                            (float) $detail["subtotal"],
                                            2,
                                            ",",
                                            " "
                                        ) ?>

                                        DH

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


                <?php if (!$isCancelled): ?>

                    <div class="sale-profit">

                        <?= $lang === "ar"
                            ? "ربح العملية: "
                            : "Bénéfice de la vente : "
                        ?>

                        <?php if ($hasMissingCost): ?>

                            <?= $lang === "ar"
                                ? "غير مكتمل بسبب غياب تكلفة الشراء لبعض المنتجات"
                                : "Incomplet : coût d'achat manquant"
                            ?>

                        <?php else: ?>

                            <?= number_format(
                                $saleProfit,
                                2,
                                ",",
                                " "
                            ) ?>

                            DH

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="cancel-reason">

                        <?= $lang === "ar"
                            ? "هذه العملية ملغاة ولا تدخل في حساب المبيعات أو الأرباح."
                            : "Cette vente est annulée et n'est pas incluse dans les totaux ni les bénéfices."
                        ?>

                        <?php if (!empty($sale["cancellation_reason"])): ?>

                            <br>

                            <?= $lang === "ar" ? "سبب الإلغاء: " : "Motif : " ?>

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
