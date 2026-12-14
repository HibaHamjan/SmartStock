
<?php

require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

require_once __DIR__ . "/../includes/languages.php";

$type = trim($_GET["type"] ?? "");
$q = trim($_GET["q"] ?? "");

$allowedTypes = ["purchase", "sale", "adjustment"];

$sql = "
    SELECT
        sm.id,
        sm.movement_type,
        sm.quantity_change,
        sm.note,
        sm.created_at,
        p.name AS product_name,
        p.brand,
        pv.color,
        pv.size,
        pv.barcode,
        pv.sku,
        u.full_name
    FROM stock_movements sm
    INNER JOIN product_variants pv ON pv.id = sm.variant_id
    INNER JOIN products p ON p.id = pv.product_id
    LEFT JOIN users u ON u.id = sm.user_id
    WHERE 1=1
";

$params = [];

if (in_array($type, $allowedTypes, true)) {
    $sql .= " AND sm.movement_type = :type";
    $params[":type"] = $type;
}

if ($q !== "") {
    $sql .= "
        AND (
            p.name LIKE :name
            OR p.brand LIKE :brand
            OR pv.barcode LIKE :barcode
            OR pv.sku LIKE :sku
        )
    ";

    $like = "%" . $q . "%";

    $params[":name"] = $like;
    $params[":brand"] = $like;
    $params[":barcode"] = $like;
    $params[":sku"] = $like;
}

$sql .= " ORDER BY sm.created_at DESC, sm.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalMovements = count($movements);

$isArabic = $lang === "ar";

$movementLabels = [
    "purchase" => $isArabic ? "شراء / إدخال" : "Achat / Entrée",
    "sale" => $isArabic ? "بيع / إخراج" : "Vente / Sortie",
    "adjustment" => $isArabic ? "تعديل" : "Ajustement"
];

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($direction) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $isArabic ? "سجل المخزون" : "Historique du stock" ?> - SmartStock
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
        }

        .container-main {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 15px;
        }

        .main-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .purple {
            color: #6c63ff;
        }

        .btn-purple {
            background: #6c63ff;
            color: white;
        }

        .btn-purple:hover {
            background: #574fe0;
            color: white;
        }

        .quantity-positive {
            color: #198754;
            font-weight: bold;
        }

        .quantity-negative {
            color: #dc3545;
            font-weight: bold;
        }

        .table th {
            background: #f1f0ff;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        @media(max-width: 576px) {
            .main-card {
                padding: 14px;
            }

            .container-main {
                margin: 20px auto;
            }
        }
    </style>
</head>

<body>

<div class="container-main">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h2 class="fw-bold">
                <?= $isArabic ? "سجل المخزون" : "Historique du stock" ?>
            </h2>

            <p class="text-muted mb-0">
                <?= $isArabic
                    ? "تتبع جميع عمليات إدخال وإخراج المخزون."
                    : "Suivez toutes les entrées et sorties du stock." ?>
            </p>
        </div>

        <div class="header-actions">

            <a href="../vendeur/history.php" class="btn btn-outline-primary">
                <?= $isArabic ? "سجل المبيعات" : "Historique des ventes" ?>
            </a>

            <a href="../admin/index.php" class="btn btn-purple">
                <?= $isArabic ? "لوحة التحكم" : "Dashboard" ?>
            </a>

        </div>

    </div>

    <div class="main-card mb-4">

        <form method="GET" class="row g-3">

            <div class="col-md-5">

                <label class="form-label">
                    <?= $isArabic ? "البحث عن منتج" : "Rechercher un produit" ?>
                </label>

                <input
                    type="text"
                    name="q"
                    class="form-control"
                    placeholder="<?= $isArabic
                        ? "الاسم، العلامة التجارية، الباركود أو SKU"
                        : "Nom, marque, barcode ou SKU" ?>"
                    value="<?= htmlspecialchars($q) ?>"
                >

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    <?= $isArabic ? "نوع الحركة" : "Type de mouvement" ?>
                </label>

                <select name="type" class="form-select">

                    <option value="">
                        <?= $isArabic ? "جميع الحركات" : "Tous les mouvements" ?>
                    </option>

                    <option value="purchase" <?= $type === "purchase" ? "selected" : "" ?>>
                        <?= $isArabic ? "شراء / إدخال" : "Achat / Entrée" ?>
                    </option>

                    <option value="sale" <?= $type === "sale" ? "selected" : "" ?>>
                        <?= $isArabic ? "بيع / إخراج" : "Vente / Sortie" ?>
                    </option>

                    <option value="adjustment" <?= $type === "adjustment" ? "selected" : "" ?>>
                        <?= $isArabic ? "تعديل" : "Ajustement" ?>
                    </option>

                </select>

            </div>

            <div class="col-md-3 d-flex align-items-end gap-2">

                <button type="submit" class="btn btn-purple flex-grow-1">
                    <?= $isArabic ? "بحث" : "Rechercher" ?>
                </button>

                <a href="history.php" class="btn btn-outline-secondary">
                    <?= $isArabic ? "إعادة" : "Reset" ?>
                </a>

            </div>

        </form>

    </div>

    <div class="main-card">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

            <h5 class="fw-bold mb-0">
                <?= $isArabic ? "حركات المخزون المسجلة" : "Mouvements enregistrés" ?>
            </h5>

            <span class="badge text-bg-primary">
                <?= $totalMovements ?>
                <?= $isArabic ? "عملية" : "opérations" ?>
            </span>

        </div>

        <?php if (empty($movements)): ?>

            <div class="text-center py-5">

                <h5>
                    <?= $isArabic ? "لم يتم العثور على أي حركة" : "Aucun mouvement trouvé" ?>
                </h5>

                <p class="text-muted">
                    <?= $isArabic
                        ? "لا توجد أي عملية تطابق عملية البحث."
                        : "Aucune opération ne correspond à votre recherche." ?>
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= $isArabic ? "المنتج" : "Produit" ?></th>
                            <th><?= $isArabic ? "النوع / النسخة" : "Variante" ?></th>
                            <th><?= $isArabic ? "الحركة" : "Type" ?></th>
                            <th><?= $isArabic ? "الكمية" : "Quantité" ?></th>
                            <th><?= $isArabic ? "المستخدم" : "Utilisateur" ?></th>
                            <th><?= $isArabic ? "ملاحظة" : "Note" ?></th>
                            <th><?= $isArabic ? "التاريخ" : "Date" ?></th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($movements as $movement): ?>

                        <tr>

                            <td>
                                <?= (int) $movement["id"] ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars($movement["product_name"]) ?>
                                </strong>

                                <?php if (!empty($movement["brand"])): ?>
                                    <div class="small text-muted">
                                        <?= htmlspecialchars($movement["brand"]) ?>
                                    </div>
                                <?php endif; ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(trim(
                                    ($movement["color"] ?? "") . " " .
                                    ($movement["size"] ?? "")
                                )) ?: "-" ?>

                                <?php if (!empty($movement["barcode"])): ?>
                                    <div class="small text-muted">
                                        <?= htmlspecialchars($movement["barcode"]) ?>
                                    </div>
                                <?php endif; ?>

                            </td>

                            <td>

                                <?php
                                $movementType = $movement["movement_type"];
                                $label = $movementLabels[$movementType]
                                    ?? ($isArabic ? "غير محدد" : "Non défini");
                                ?>

                                <?php if ($movementType === "purchase"): ?>

                                    <span class="badge text-bg-success">
                                        <?= htmlspecialchars($label) ?>
                                    </span>

                                <?php elseif ($movementType === "sale"): ?>

                                    <span class="badge text-bg-danger">
                                        <?= htmlspecialchars($label) ?>
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-warning">
                                        <?= htmlspecialchars($label) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php
                                $quantity = (int) $movement["quantity_change"];

                                $quantityClass = $quantity >= 0
                                    ? "quantity-positive"
                                    : "quantity-negative";
                                ?>

                                <span class="<?= $quantityClass ?>">
                                    <?= $quantity > 0 ? "+" : "" ?><?= $quantity ?>
                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $movement["full_name"]
                                    ?? ($isArabic ? "غير محدد" : "Non renseigné")
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($movement["note"] ?? "-") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($movement["created_at"] ?? "") ?>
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
