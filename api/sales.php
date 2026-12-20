<?php

require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

function respond(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// AUTHENTICATION

if (!isLoggedIn()) {
    respond(401, [
        "success" => false,
        "message" => "Session expirée."
    ]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, [
        "success" => false,
        "message" => "Méthode non autorisée."
    ]);
}

// REQUEST

$data = json_decode(
    file_get_contents("php://input"),
    true
);

if (!is_array($data)) {
    respond(400, [
        "success" => false,
        "message" => "Données invalides."
    ]);
}

// CSRF

$token = $data["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    respond(403, [
        "success" => false,
        "message" => "Jeton de sécurité invalide. Actualisez la page."
    ]);
}

// VALIDATE USER

$userId = (int) ($_SESSION["user_id"] ?? 0);

if ($userId < 1) {
    respond(401, [
        "success" => false,
        "message" => "Session utilisateur invalide."
    ]);
}

// VALIDATE CART

$items = $data["items"] ?? [];

if (
    !is_array($items) ||
    count($items) === 0 ||
    count($items) > 100
) {
    respond(422, [
        "success" => false,
        "message" => "Panier vide ou invalide."
    ]);
}

// SAYYAR

function calculateSayyar(float $grossProfitPerUnit): float
{
    if ($grossProfitPerUnit < 0) {
        return 0;
    }

    if ($grossProfitPerUnit >= 100) {
        return 20;
    }

    return 10;
}

try {

    $pdo->beginTransaction();

    // VERIFY USER

    $userStmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND active = 1
        FOR UPDATE
    ");

    $userStmt->execute([$userId]);

    if (!$userStmt->fetchColumn()) {
        throw new RuntimeException(
            "Utilisateur invalide."
        );
    }

    // VALIDATE AND GROUP CART

    $quantities = [];
    $prices = [];

    foreach ($items as $item) {

        if (!is_array($item)) {
            throw new RuntimeException(
                "Données du panier invalides."
            );
        }

        $variantId = filter_var(
            $item["variant_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $item["quantity"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $variantId === false ||
            $variantId === null ||
            $variantId < 1 ||
            $quantity === false ||
            $quantity === null ||
            $quantity < 1
        ) {
            throw new RuntimeException(
                "Produit ou quantité invalide."
            );
        }

        if (isset($quantities[$variantId])) {
            throw new RuntimeException(
                "Une variante ne peut pas apparaître plusieurs fois dans le panier."
            );
        }

        $rawPrice = $item["unit_price"] ?? null;

        if (
            $rawPrice !== null &&
            (
                !is_numeric($rawPrice) ||
                !is_finite((float) $rawPrice) ||
                (float) $rawPrice < 0 ||
                (float) $rawPrice > 99999999.99
            )
        ) {
            throw new RuntimeException(
                "Prix de vente invalide."
            );
        }

        $quantities[$variantId] = $quantity;
        $prices[$variantId] = $rawPrice;
    }

    ksort($quantities);

    // PREPARE FINANCIAL TOTALS

    $validatedItems = [];

    $total = 0;
    $totalGrossProfit = 0;
    $totalSayyar = 0;
    $totalNetProfit = 0;

    // LOCK AND CHECK VARIANTS

    $selectStmt = $pdo->prepare("
        SELECT
            pv.id,
            pv.sale_price,
            pv.purchase_price,
            pv.quantity,
            pv.active,
            p.active AS product_active,
            p.name AS product_name

        FROM product_variants pv

        INNER JOIN products p
            ON p.id = pv.product_id

        WHERE pv.id = ?

        FOR UPDATE
    ");

    foreach ($quantities as $variantId => $quantity) {

        $selectStmt->execute([$variantId]);

        $variant = $selectStmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$variant ||
            (int) $variant["active"] !== 1 ||
            (int) $variant["product_active"] !== 1
        ) {
            throw new RuntimeException(
                "Un produit du panier est indisponible."
            );
        }

        if ((int) $variant["quantity"] < $quantity) {
            throw new RuntimeException(
                "Stock insuffisant pour : " .
                $variant["product_name"]
            );
        }

        // SALE PRICE

        $rawPrice = $prices[$variantId];

        if ($rawPrice === null) {
            $rawPrice = $variant["sale_price"];
        }

        if ($rawPrice === null || $rawPrice === "") {
            throw new RuntimeException(
                "Prix de vente non défini pour : " .
                $variant["product_name"]
            );
        }

        $unitPrice = round((float) $rawPrice, 2);

        $unitCost = round(
            (float) $variant["purchase_price"],
            2
        );

        if (
            !is_finite($unitPrice) ||
            !is_finite($unitCost) ||
            $unitPrice < 0 ||
            $unitCost < 0 ||
            $unitPrice > 99999999.99 ||
            $unitCost > 99999999.99
        ) {
            throw new RuntimeException(
                "Prix invalide pour : " .
                $variant["product_name"]
            );
        }

        // SUBTOTAL

        $subtotal = round(
            $unitPrice * $quantity,
            2
        );

        // GROSS PROFIT PER UNIT

        $grossProfitPerUnit = round(
            $unitPrice - $unitCost,
            2
        );

        // GROSS PROFIT

        $grossProfit = round(
            $grossProfitPerUnit * $quantity,
            2
        );

        // SAYYAR

        $sayyarPerUnit = calculateSayyar(
            $grossProfitPerUnit
        );

        $sayyar = round(
            $sayyarPerUnit * $quantity,
            2
        );

        // NET PROFIT

        $netProfit = round(
            $grossProfit - $sayyar,
            2
        );

        // TOTALS

        $total += $subtotal;
        $totalGrossProfit += $grossProfit;
        $totalSayyar += $sayyar;
        $totalNetProfit += $netProfit;

        $validatedItems[] = [
            "variant_id" => (int) $variant["id"],
            "quantity" => $quantity,
            "unit_price" => $unitPrice,
            "unit_cost" => $unitCost,
            "subtotal" => $subtotal,
            "gross_profit" => $grossProfit,
            "sayyar" => $sayyar,
            "net_profit" => $netProfit
        ];
    }

    // ROUND TOTALS

    $total = round($total, 2);

    $totalGrossProfit = round(
        $totalGrossProfit,
        2
    );

    $totalSayyar = round(
        $totalSayyar,
        2
    );

    $totalNetProfit = round(
        $totalNetProfit,
        2
    );

    // CREATE SALE

    $saleStmt = $pdo->prepare("
        INSERT INTO sales (
            user_id,
            total,
            status
        )
        VALUES (?, ?, 'completed')
    ");

    $saleStmt->execute([
        $userId,
        $total
    ]);

    $saleId = (int) $pdo->lastInsertId();

    // INSERT SALE DETAILS

    $detailStmt = $pdo->prepare("
        INSERT INTO sale_details (
            sale_id,
            variant_id,
            quantity,
            unit_price,
            unit_cost,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    // UPDATE STOCK

    $updateStmt = $pdo->prepare("
        UPDATE product_variants
        SET quantity = quantity - ?
        WHERE id = ?
          AND quantity >= ?
    ");

    // STOCK MOVEMENT

    $movementStmt = $pdo->prepare("
        INSERT INTO stock_movements (
            variant_id,
            user_id,
            movement_type,
            quantity_change,
            note
        )
        VALUES (?, ?, 'sale', ?, ?)
    ");

    foreach ($validatedItems as $item) {

        // SAVE DETAIL

        $detailStmt->execute([
            $saleId,
            $item["variant_id"],
            $item["quantity"],
            $item["unit_price"],
            $item["unit_cost"],
            $item["subtotal"]
        ]);

        // DECREASE STOCK

        $updateStmt->execute([
            $item["quantity"],
            $item["variant_id"],
            $item["quantity"]
        ]);

        if ($updateStmt->rowCount() !== 1) {
            throw new RuntimeException(
                "Impossible de mettre à jour le stock."
            );
        }

        // RECORD MOVEMENT

        $movementStmt->execute([
            $item["variant_id"],
            $userId,
            -$item["quantity"],
            "Vente #" . $saleId
        ]);
    }

    // COMMIT

    $pdo->commit();

    respond(200, [
        "success" => true,
        "message" => "Vente enregistrée avec succès.",
        "sale_id" => $saleId,
        "total" => $total,
        "gross_profit" => $totalGrossProfit,
        "sayyar" => $totalSayyar,
        "net_profit" => $totalNetProfit
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Sale error: " . $e->getMessage()
    );

    respond(422, [
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
