<?php
require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");

require_once __DIR__ . "/../includes/languages.php";
require_once __DIR__ . "/../includes/sidebar.php";

$isArabic = ($lang === "ar");

$tr = [
    "fr" => [
        "title" => "Mes produits",
        "subtitle" => "Gestion et suivi de votre stock",
        "dashboard" => "← Retour au tableau de bord",
        "add_product" => "+ Ajouter un produit",
        "search_placeholder" => "Nom, marque, code-barres, couleur...",
        "all_categories" => "Toutes les catégories",
        "search" => "Rechercher",
        "camera" => "Scanner un code-barres",
        "scanner_title" => "Scanner le code-barres",
        "scanner_help" => "Placez le code-barres devant la caméra.",
        "scanner_close" => "Fermer",
        "camera_error" => "Impossible d'accéder à la caméra. Vérifiez l'autorisation du navigateur.",
        "reset" => "Réinitialiser",
        "found" => "produit(s) trouvé(s)",
        "empty_title" => "Aucun produit trouvé",
        "empty_text" => "Essayez une autre recherche ou ajoutez un produit.",
        "product" => "Produit",
        "category" => "Catégorie",
        "brand" => "Marque",
        "variants" => "Variantes",
        "quantity" => "Quantité totale",
        "stock_status" => "État du stock",
        "no_category" => "Sans catégorie",
        "low_stock" => "Stock faible",
        "normal" => "Normal"
    ],
    "ar" => [
        "title" => "منتجاتي",
        "subtitle" => "إدارة ومتابعة المخزون",
        "dashboard" => "العودة إلى لوحة التحكم ←",
        "add_product" => "+ إضافة منتج",
        "search_placeholder" => "الاسم، الماركة، الباركود، اللون...",
        "all_categories" => "جميع الفئات",
        "search" => "بحث",
        "camera" => "مسح الباركود بالكاميرا",
        "scanner_title" => "مسح الباركود",
        "scanner_help" => "وجّه الباركود أمام الكاميرا.",
        "scanner_close" => "إغلاق",
        "camera_error" => "تعذر تشغيل الكاميرا. تحقق من صلاحية استعمالها في المتصفح.",
        "reset" => "إعادة ضبط",
        "found" => "منتج تم العثور عليه",
        "empty_title" => "لم يتم العثور على أي منتج",
        "empty_text" => "جرب بحثاً آخر أو أضف منتجاً جديداً.",
        "product" => "المنتج",
        "category" => "الفئة",
        "brand" => "الماركة",
        "variants" => "الأنواع",
        "quantity" => "الكمية الإجمالية",
        "stock_status" => "حالة المخزون",
        "no_category" => "بدون فئة",
        "low_stock" => "مخزون منخفض",
        "normal" => "عادي"
    ]
][$lang];

$q = trim($_GET["q"] ?? "");
$categoryId = (int)($_GET["category"] ?? 0);

// Récupérer les catégories
$categories = $pdo->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Conditions de recherche
$where = ["p.active = 1"];
$params = [];

if ($q !== "") {
    $where[] = "(
        p.name LIKE ?
        OR p.brand LIKE ?
        OR EXISTS (
            SELECT 1
            FROM product_variants vx
            WHERE vx.product_id = p.id
            AND (
                vx.barcode LIKE ?
                OR vx.sku LIKE ?
                OR vx.color LIKE ?
                OR vx.size LIKE ?
            )
        )
    )";

    $search = "%$q%";

    $params = array_merge($params, [
        $search,
        $search,
        $search,
        $search,
        $search,
        $search
    ]);
}

if ($categoryId > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryId;
}

// Récupérer les produits avec leurs images
$sql = "
    SELECT
        p.id,
        p.name,
        p.brand,
        p.description,
        p.image_url,
        c.name AS category_name,
        COUNT(v.id) AS variants_count,
        COALESCE(SUM(v.quantity), 0) AS total_quantity,
        COALESCE(
            SUM(
                CASE
                    WHEN v.quantity <= v.min_stock THEN 1
                    ELSE 0
                END
            ), 0
        ) AS low_stock_count
    FROM products p
    LEFT JOIN categories c
        ON c.id = p.category_id
    LEFT JOIN product_variants v
        ON v.product_id = p.id
        AND v.active = 1
    WHERE " . implode(" AND ", $where) . "
    GROUP BY
        p.id,
        p.name,
        p.brand,
        p.description,
        p.image_url,
        c.name
    ORDER BY p.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($direction) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($tr["title"]) ?> - SmartStock</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f4f6f9;
            font-family: Arial, sans-serif;
            color: #263238;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
        }

        .ss-with-sidebar {
            margin-inline-start: 258px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
        }

        .subtitle {
            color: #777;
            margin: 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 14px;
            white-space: nowrap;
        }

        .btn-primary {
            background: #6c63ff;
            color: white;
        }

        .btn-primary:hover {
            background: #574fe0;
            color: white;
        }

        .btn-secondary {
            background: #e9eaf5;
            color: #333;
        }

        .btn-secondary:hover {
            background: #dcddec;
            color: #222;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        input, select {
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            flex: 1;
            min-width: 180px;
            text-align: inherit;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #6c63ff;
            box-shadow: 0 0 0 3px rgba(108, 99, 255, .12);
        }

        .camera-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-width: 44px;
            padding: 10px 12px;
            border: 1px solid #d8d5ff;
            border-radius: 8px;
            background: #f2f1ff;
            color: #574fe0;
            cursor: pointer;
            font-size: 18px;
        }

        .camera-btn:hover {
            background: #e8e6ff;
        }

        .scanner-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(15, 18, 35, .72);
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .scanner-modal.open {
            display: flex;
        }

        .scanner-box {
            width: 100%;
            max-width: 460px;
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 12px 40px rgba(0,0,0,.25);
        }

        .scanner-box h3 {
            margin: 0 0 8px;
        }

        .scanner-help {
            color: #777;
            font-size: 14px;
            margin: 0 0 15px;
        }

        #barcode-reader {
            width: 100%;
            overflow: hidden;
            border-radius: 10px;
        }

        #scanner-status {
            color: #b45309;
            font-size: 13px;
            margin: 12px 0;
            min-height: 18px;
        }

        .scanner-close {
            margin-top: 8px;
        }

        .table-container {
            background: white;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 15px;
            text-align: inherit;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #fafafa;
            color: #666;
            font-size: 13px;
        }

        tr:hover td {
            background: #fcfcff;
        }

        /* Image et nom du produit */
        .product-cell {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 180px;
        }

        .product-thumbnail {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            flex-shrink: 0;
        }

        .product-name {
            color: #6c63ff;
            text-decoration: none;
            font-weight: bold;
        }

        .product-name:hover {
            text-decoration: underline;
        }

        .badge {
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .badge-normal {
            background: #e5f7ed;
            color: #18834a;
        }

        .badge-low {
            background: #fff0d8;
            color: #a56500;
        }

        .empty {
            text-align: center;
            padding: 45px 15px;
            color: #777;
        }

        .count {
            margin-bottom: 15px;
            color: #777;
            font-size: 14px;
        }

        @media(max-width: 900px) {
            .ss-with-sidebar {
                margin-inline-start: 0;
            }
        }

        @media(max-width: 600px) {
            body {
                padding: 12px;
            }

            .header {
                align-items: flex-start;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions .btn {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="ss-with-sidebar">

    <div class="container">

        <div class="header">

            <div>
                <h1><?= e($tr["title"]) ?></h1>

                <p class="subtitle">
                    <?= e($tr["subtitle"]) ?>
                </p>
            </div>

            <div class="header-actions">

                <a href="../admin/index.php" class="btn btn-secondary">
                    <?= e($tr["dashboard"]) ?>
                </a>

                <a href="create.php" class="btn btn-primary">
                    <?= e($tr["add_product"]) ?>
                </a>

            </div>

        </div>

        <form method="GET" class="filters">

            <input
                type="search"
                id="productSearch"
                name="q"
                placeholder="<?= e($tr["search_placeholder"]) ?>"
                value="<?= e($q) ?>"
            >

            <button
                type="button"
                class="camera-btn"
                id="openScanner"
                title="<?= e($tr["camera"]) ?>"
                aria-label="<?= e($tr["camera"]) ?>"
            >
                <span aria-hidden="true">📷</span>
            </button>

            <select name="category">

                <option value="0">
                    <?= e($tr["all_categories"]) ?>
                </option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category["id"] ?>"
                        <?= $categoryId === (int)$category["id"] ? "selected" : "" ?>
                    >
                        <?= e($category["name"]) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                <?= e($tr["search"]) ?>
            </button>

            <a href="index.php" class="btn btn-secondary">
                <?= e($tr["reset"]) ?>
            </a>

        </form>

        <div class="scanner-modal" id="scannerModal" role="dialog" aria-modal="true" aria-labelledby="scannerTitle">
            <div class="scanner-box">
                <h3 id="scannerTitle"><?= e($tr["scanner_title"]) ?></h3>
                <p class="scanner-help"><?= e($tr["scanner_help"]) ?></p>

                <div id="barcode-reader"></div>
                <p id="scanner-status" role="status" aria-live="polite"></p>

                <button type="button" class="btn btn-secondary scanner-close" id="closeScanner">
                    <?= e($tr["scanner_close"]) ?>
                </button>
            </div>
        </div>

        <div class="count">
            <?= count($products) ?>
            <?= e($tr["found"]) ?>
        </div>

        <div class="table-container">

            <?php if (empty($products)): ?>

                <div class="empty">
                    <h3><?= e($tr["empty_title"]) ?></h3>
                    <p><?= e($tr["empty_text"]) ?></p>
                </div>

            <?php else: ?>

                <table>

                    <thead>
                        <tr>
                            <th><?= e($tr["product"]) ?></th>
                            <th><?= e($tr["category"]) ?></th>
                            <th><?= e($tr["brand"]) ?></th>
                            <th><?= e($tr["variants"]) ?></th>
                            <th><?= e($tr["quantity"]) ?></th>
                            <th><?= e($tr["stock_status"]) ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <tr>

                                <td>
                                    <div class="product-cell">

                                        <?php
                                        $imageUrl = trim((string)($product["image_url"] ?? ""));
                                        ?>

                                        <?php if ($imageUrl !== ""): ?>
                                            <img
                                                src="<?= e($imageUrl) ?>"
                                                alt="<?= e($product["name"]) ?>"
                                                class="product-thumbnail"
                                                loading="lazy"
                                                onerror="this.remove();"
                                            >
                                        <?php endif; ?>

                                        <a
                                            href="show.php?id=<?= (int)$product["id"] ?>"
                                            class="product-name"
                                        >
                                            <?= e($product["name"]) ?>
                                        </a>

                                    </div>
                                </td>

                                <td>
                                    <?= e($product["category_name"] ?? $tr["no_category"]) ?>
                                </td>

                                <td>
                                    <?= e($product["brand"] ?: "-") ?>
                                </td>

                                <td>
                                    <?= (int)$product["variants_count"] ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= (int)$product["total_quantity"] ?>
                                    </strong>
                                </td>

                                <td>

                                    <?php if ((int)$product["low_stock_count"] > 0): ?>

                                        <span class="badge badge-low">
                                            <?= e($tr["low_stock"]) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="badge badge-normal">
                                            <?= e($tr["normal"]) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

    </div>

</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const openButton = document.getElementById("openScanner");
    const closeButton = document.getElementById("closeScanner");
    const modal = document.getElementById("scannerModal");
    const searchInput = document.getElementById("productSearch");
    const searchForm = document.querySelector(".filters");
    const status = document.getElementById("scanner-status");

    let scanner = null;
    let scannerRunning = false;

    async function stopScanner() {
        if (scanner && scannerRunning) {
            try {
                await scanner.stop();
            } catch (error) {
                console.warn("Scanner stop:", error);
            }
            scannerRunning = false;
        }

        if (scanner) {
            try {
                await scanner.clear();
            } catch (error) {
                console.warn("Scanner clear:", error);
            }
            scanner = null;
        }
    }

    async function closeScanner() {
        await stopScanner();
        modal.classList.remove("open");
        status.textContent = "";
    }

    async function startScanner() {
        if (typeof Html5Qrcode === "undefined") {
            status.textContent = "<?= e($tr["camera_error"]) ?>";
            return;
        }

        status.textContent = "";
        scanner = new Html5Qrcode("barcode-reader");

        try {
            await scanner.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: function(viewWidth, viewHeight) {
                        const width = Math.min(viewWidth * 0.85, 320);
                        const height = Math.min(viewHeight * 0.45, 140);
                        return { width: width, height: height };
                    },
                    aspectRatio: 1.777
                },
                async function(decodedText) {
                    searchInput.value = decodedText;
                    await closeScanner();
                    searchForm.submit();
                },
                function() {
                    // Ignorer les erreurs de lecture entre deux images.
                }
            );

            scannerRunning = true;
        } catch (error) {
            console.error("Camera error:", error);
            status.textContent = "<?= e($tr["camera_error"]) ?>";
            await stopScanner();
        }
    }

    openButton.addEventListener("click", async () => {
        modal.classList.add("open");
        await startScanner();
    });

    closeButton.addEventListener("click", closeScanner);

    modal.addEventListener("click", (event) => {
        if (event.target === modal) {
            closeScanner();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal.classList.contains("open")) {
            closeScanner();
        }
    });
})();
</script>

</body>
</html>
