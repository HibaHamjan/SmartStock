
<?php

require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");
require_once __DIR__ . "/../includes/languages.php";

$isArabic = $lang === "ar";

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

$stmt = $pdo->query("
    SELECT
        s.id,
        s.total,
        s.status,
        s.created_at,
        s.cancelled_at,
        s.cancellation_reason,
        u.full_name
    FROM sales s
    LEFT JOIN users u ON u.id = s.user_id
    ORDER BY s.created_at DESC, s.id DESC
");

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

$detailsStmt = $pdo->query("
    SELECT
        sd.sale_id,
        p.name AS product_name,
        p.brand,
        pv.color,
        pv.size,
        pv.barcode,
        sd.quantity,
        sd.unit_price,
        sd.subtotal
    FROM sale_details sd
    INNER JOIN product_variants pv ON pv.id = sd.variant_id
    INNER JOIN products p ON p.id = pv.product_id
    ORDER BY sd.sale_id DESC, sd.id ASC
");

$allDetails = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

$detailsBySale = [];

foreach ($allDetails as $detail) {
    $detailsBySale[$detail["sale_id"]][] = $detail;
}

$totalSales = 0;
$totalAmount = 0;
$cancelledSales = 0;

foreach ($sales as $sale) {
    if ($sale["status"] === "completed") {
        $totalSales++;
        $totalAmount += (float) $sale["total"];
    } else {
        $cancelledSales++;
    }
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="<?= h($lang) ?>" dir="<?= h($direction) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= $isArabic ? "سجل المبيعات" : "Historique des ventes" ?> - SmartStock</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
        }

        .main-container {
            max-width: 1100px;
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
            font-size: 25px;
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
        }

        .btn-purple {
            background: #6c63ff;
            color: white;
        }

        .btn-purple:hover {
            background: #574fe0;
            color: white;
        }

        .table th {
            background: #f1f0ff;
            white-space: nowrap;
        }

        .empty-state {
            background: white;
            padding: 45px 20px;
            text-align: center;
            border-radius: 12px;
        }

        @media(max-width: 576px) {
            .sale-card {
                padding: 14px;
            }
        }
    </style>
</head>

<body>

<div class="main-container">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h2 class="page-title">
                <?= $isArabic ? "سجل المبيعات" : "Historique des ventes" ?>
            </h2>

            <p class="text-muted mb-0">
                <?= $isArabic
                    ? "اطلع على جميع عمليات البيع المسجلة."
                    : "Consultez toutes les opérations de vente." ?>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">

            <a href="index.php" class="btn btn-purple">
                <?= $isArabic ? "عملية بيع جديدة" : "Nouvelle vente" ?>
            </a>

            <a href="../admin/index.php" class="btn btn-outline-secondary">
                Dashboard
            </a>

        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <div class="text-muted">
                    <?= $isArabic ? "المبيعات المكتملة" : "Ventes terminées" ?>
                </div>
                <div class="stat-number"><?= $totalSales ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="text-muted">
                    <?= $isArabic ? "المبيعات الملغاة" : "Ventes annulées" ?>
                </div>
                <div class="stat-number text-danger"><?= $cancelledSales ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="text-muted">
                    <?= $isArabic ? "مجموع المبيعات المكتملة" : "Total des ventes terminées" ?>
                </div>
                <div class="stat-number">
                    <?= number_format($totalAmount, 2) ?> DH
                </div>
            </div>
        </div>

    </div>

    <div id="messageBox"></div>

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

        <?php foreach ($sales as $sale): ?>

            <?php
                $isCompleted = $sale["status"] === "completed";
                $saleDetails = $detailsBySale[$sale["id"]] ?? [];
            ?>

            <div class="sale-card">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

                    <div>
                        <div class="sale-number">
                            <?= $isArabic ? "عملية بيع رقم" : "Vente #" ?>
                            <?= (int) $sale["id"] ?>
                        </div>

                        <div class="text-muted small">
                            <?= h($sale["created_at"]) ?>
                        </div>

                        <div class="small mt-1">
                            <?= $isArabic ? "البائع:" : "Vendeur :" ?>

                            <strong>
                                <?= h($sale["full_name"] ?? ($isArabic ? "مستخدم غير معروف" : "Utilisateur inconnu")) ?>
                            </strong>
                        </div>

                        <div class="mt-2">
                            <?php if ($isCompleted): ?>
                                <span class="badge bg-success">
                                    <?= $isArabic ? "مكتملة" : "Terminée" ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger">
                                    <?= $isArabic ? "ملغاة" : "Annulée" ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!$isCompleted): ?>
                            <div class="small text-muted mt-2">
                                <?= $isArabic ? "تاريخ الإلغاء:" : "Date d'annulation :" ?>
                                <?= h($sale["cancelled_at"] ?? "") ?>
                            </div>

                            <?php if (!empty($sale["cancellation_reason"])): ?>
                                <div class="small text-muted">
                                    <?= $isArabic ? "السبب:" : "Motif :" ?>
                                    <?= h($sale["cancellation_reason"]) ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                    </div>

                    <div class="text-end">
                        <div class="text-muted small">
                            <?= $isArabic ? "الإجمالي" : "Total" ?>
                        </div>

                        <div class="stat-number">
                            <?= number_format((float) $sale["total"], 2) ?> DH
                        </div>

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

                <div class="table-responsive">

                    <table class="table table-bordered align-middle mb-0">

                        <thead>
                            <tr>
                                <th><?= $isArabic ? "المنتج" : "Produit" ?></th>
                                <th><?= $isArabic ? "النوع / النسخة" : "Variante" ?></th>
                                <th><?= $isArabic ? "الكمية" : "Quantité" ?></th>
                                <th><?= $isArabic ? "سعر الوحدة" : "Prix unitaire" ?></th>
                                <th><?= $isArabic ? "المجموع الفرعي" : "Sous-total" ?></th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($saleDetails as $detail): ?>

                            <tr>
                                <td>
                                    <strong><?= h($detail["product_name"]) ?></strong>

                                    <?php if (!empty($detail["brand"])): ?>
                                        <div class="small text-muted"><?= h($detail["brand"]) ?></div>
                                    <?php endif; ?>

                                    <?php if (!empty($detail["barcode"])): ?>
                                        <div class="small text-muted">
                                            Barcode: <?= h($detail["barcode"]) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= h(trim(($detail["color"] ?? "") . " " . ($detail["size"] ?? "")) ?: "-") ?>
                                </td>

                                <td><?= (int) $detail["quantity"] ?></td>

                                <td>
                                    <?= number_format((float) $detail["unit_price"], 2) ?> DH
                                </td>

                                <td>
                                    <strong>
                                        <?= number_format((float) $detail["subtotal"], 2) ?> DH
                                    </strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($saleDetails)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    <?= $isArabic ? "لا توجد تفاصيل متاحة." : "Aucun détail disponible." ?>
                                </td>
                            </tr>
                        <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
const csrfToken = <?= json_encode($csrfToken) ?>;
const isArabic = <?= $isArabic ? "true" : "false" ?>;

document.querySelectorAll(".cancel-sale-btn").forEach(button => {

    button.addEventListener("click", async function () {

        const saleId = this.dataset.saleId;

        const confirmation = isArabic
            ? "هل أنت متأكد من إلغاء عملية البيع رقم #" + saleId + "؟ سيتم إرجاع الكمية إلى المخزون."
            : "Confirmer l'annulation de la vente #" + saleId + " ? La quantité sera remise en stock.";

        if (!confirm(confirmation)) {
            return;
        }

        const reason = prompt(
            isArabic ? "سبب الإلغاء (اختياري):" : "Motif d'annulation (facultatif) :"
        );

        if (reason === null) {
            return;
        }

        if (reason.length > 255) {
            alert(isArabic
                ? "السبب طويل جداً. الحد الأقصى 255 حرفاً."
                : "Le motif est trop long. Maximum 255 caractères.");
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
                throw new Error(result.message || (
                    isArabic ? "تعذر إلغاء البيع." : "Impossible d'annuler la vente."
                ));
            }

            alert(isArabic
                ? "تم إلغاء البيع وإرجاع الكمية إلى المخزون بنجاح."
                : "Vente annulée et quantité remise en stock avec succès.");

            window.location.reload();

        } catch (error) {

            alert(error.message || (
                isArabic ? "حدث خطأ أثناء الإلغاء." : "Une erreur est survenue."
            ));

            this.disabled = false;
        }

    });

});
</script>

</body>
</html>
