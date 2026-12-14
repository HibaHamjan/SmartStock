
<?php

require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Session expirée."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$q = trim($_GET["q"] ?? "");

if ($q === "") {
    echo json_encode([
        "success" => true,
        "products" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            pv.id AS variant_id,
            p.name AS product_name,
            p.brand,
            pv.barcode,
            pv.sku,
            pv.color,
            pv.size,
            pv.purchase_price,
            pv.sale_price,
            pv.quantity
        FROM product_variants pv
        INNER JOIN products p ON p.id = pv.product_id
        WHERE p.active = 1
          AND pv.active = 1
          AND (
              p.name LIKE ?
              OR p.brand LIKE ?
              OR pv.barcode = ?
              OR pv.sku = ?
          )
        ORDER BY
            CASE WHEN pv.barcode = ? THEN 0 ELSE 1 END,
            p.name ASC
        LIMIT 30
    ");

    $like = "%" . $q . "%";

    $stmt->execute([
        $like,
        $like,
        $q,
        $q,
        $q
    ]);

    echo json_encode([
        "success" => true,
        "products" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur lors de la recherche."
    ], JSON_UNESCAPED_UNICODE);
}
