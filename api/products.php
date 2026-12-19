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

if (mb_strlen($q) > 150) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Recherche trop longue."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    /*
    ==========================================
    1. RECHERCHE EXACTE PAR CODE-BARRES OU SKU
    ==========================================
    */

    $stmt = $pdo->prepare("
        SELECT
            pv.id AS variant_id,
            p.name AS product_name,
            p.brand,
            pv.barcode,
            pv.sku,
            pv.color,
            pv.size,
            pv.sale_price,
            pv.quantity

        FROM product_variants pv

        INNER JOIN products p
            ON p.id = pv.product_id

        WHERE p.active = 1
          AND pv.active = 1
          AND (
              pv.barcode = ?
              OR pv.sku = ?
          )

        ORDER BY
            p.name ASC,
            pv.color ASC,
            pv.size ASC
    ");

    $stmt->execute([
        $q,
        $q
    ]);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    ==========================================
    2. SI AUCUN CODE EXACT :
       RECHERCHE PAR NOM OU MARQUE
    ==========================================
    */

    if (empty($products)) {

        $like = "%" . $q . "%";

        $stmt = $pdo->prepare("
            SELECT
                pv.id AS variant_id,
                p.name AS product_name,
                p.brand,
                pv.barcode,
                pv.sku,
                pv.color,
                pv.size,
                pv.sale_price,
                pv.quantity

            FROM product_variants pv

            INNER JOIN products p
                ON p.id = pv.product_id

            WHERE p.active = 1
              AND pv.active = 1
              AND (
                  p.name LIKE ?
                  OR p.brand LIKE ?
              )

            ORDER BY
                p.name ASC,
                pv.color ASC,
                pv.size ASC

            LIMIT 30
        ");

        $stmt->execute([
            $like,
            $like
        ]);

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    echo json_encode([
        "success" => true,
        "products" => $products
    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    error_log("Products search error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur lors de la recherche."
    ], JSON_UNESCAPED_UNICODE);

}
