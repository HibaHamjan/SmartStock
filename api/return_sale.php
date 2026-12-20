<?php

require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

function respondReturn(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// AUTHENTICATION

if (!isLoggedIn()) {
    respondReturn(401, [
        "success" => false,
        "message" => "Session expirée."
    ]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respondReturn(405, [
        "success" => false,
        "message" => "Méthode non autorisée."
    ]);
}

// REQUEST

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    respondReturn(400, [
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
    respondReturn(403, [
        "success" => false,
        "message" => "Jeton de sécurité invalide."
    ]);
}

// VALIDATION

$saleId = filter_var(
    $data["sale_id"] ?? null,
    FILTER_VALIDATE_INT
);

$items = $data["items"] ?? [];
$reason = trim((string) ($data["reason"] ?? ""));

if ($saleId === false || $saleId === null || $saleId < 1) {
    respondReturn(422, [
        "success" => false,
        "message" => "Identifiant de vente invalide."
    ]);
}

if (!is_array($items) || empty($items) || count($items) > 100) {
    respondReturn(422, [
        "success" => false,
        "message" => "Produits retournés invalides."
    ]);
}

if (mb_strlen($reason) > 255) {
    respondReturn(422, [
        "success" => false,
        "message" => "Le motif ne doit pas dépasser 255 caractères."
    ]);
}

$userId = (int) ($_SESSION["user_id"] ?? 0);

if ($userId < 1) {
    respondReturn(401, [
        "success" => false,
        "message" => "Session utilisateur invalide."
    ]);
}

// VALIDATE ITEMS

$requestedItems = [];

foreach ($items as $item) {

    if (!is_array($item)) {
        respondReturn(422, [
            "success" => false,
            "message" => "Détails de retour invalides."
        ]);
    }

    $detailId = filter_var(
        $item["sale_detail_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $item["quantity"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $detailId === false || $detailId === null || $detailId < 1 ||
        $quantity === false || $quantity === null || $quantity < 1
    ) {
        respondReturn(422, [
            "success" => false,
            "message" => "Identifiant ou quantité invalide."
        ]);
    }

    if (isset($requestedItems[$detailId])) {
        respondReturn(422, [
            "success" => false,
            "message" => "Produit répété dans la demande."
        ]);
    }

    $requestedItems[$detailId] = $quantity;
}

ksort($requestedItems);

// PROCESS RETURN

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
        throw new RuntimeException("Utilisateur invalide.");
    }

    // LOCK SALE

    $saleStmt = $pdo->prepare("
        SELECT id, status
        FROM sales
        WHERE id = ?
        FOR UPDATE
    ");

    $saleStmt->execute([$saleId]);

    $sale = $saleStmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        throw new RuntimeException("Vente introuvable.");
    }

    if ($sale["status"] !== "completed") {
        throw new RuntimeException(
            "Impossible de retourner une vente annulée."
        );
    }

    // PREPARE QUERIES

    $detailStmt = $pdo->prepare("
        SELECT
            sd.id,
            sd.variant_id,
            sd.quantity AS sold_quantity,
            sd.unit_price,
            sd.unit_cost
        FROM sale_details sd
        WHERE sd.id = ?
          AND sd.sale_id = ?
        FOR UPDATE
    ");

    $returnedStmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM return_details
        WHERE sale_detail_id = ?
    ");

    $variantStmt = $pdo->prepare("
        SELECT id
        FROM product_variants
        WHERE id = ?
        FOR UPDATE
    ");

    $validatedItems = [];

    $totalRefund = 0;
    $totalSayyarReversed = 0;

    // VALIDATE EVERY ITEM

    foreach ($requestedItems as $detailId => $returnQuantity) {

        $detailStmt->execute([
            $detailId,
            $saleId
        ]);

        $detail = $detailStmt->fetch(PDO::FETCH_ASSOC);

        if (!$detail) {
            throw new RuntimeException(
                "Produit introuvable dans cette vente."
            );
        }

        if ($detail["unit_cost"] === null) {
            throw new RuntimeException(
                "Coût d'achat historique manquant."
            );
        }

        $variantId = (int) $detail["variant_id"];

        // Verify and lock variant

        $variantStmt->execute([$variantId]);

        if (!$variantStmt->fetchColumn()) {
            throw new RuntimeException(
                "Variante de produit introuvable."
            );
        }

        $soldQuantity = (int) $detail["sold_quantity"];

        // Already returned quantity

        $returnedStmt->execute([$detailId]);

        $alreadyReturned = (int) $returnedStmt->fetchColumn();

        $remainingQuantity = $soldQuantity - $alreadyReturned;

        if ($remainingQuantity < 1) {
            throw new RuntimeException(
                "Ce produit a déjà été entièrement retourné."
            );
        }

        if ($returnQuantity > $remainingQuantity) {
            throw new RuntimeException(
                "Quantité retournée supérieure à la quantité restante."
            );
        }

        $unitPrice = round((float) $detail["unit_price"], 2);
        $unitCost = round((float) $detail["unit_cost"], 2);

        if (
            !is_finite($unitPrice) ||
            !is_finite($unitCost) ||
            $unitPrice < 0 ||
            $unitCost < 0
        ) {
            throw new RuntimeException(
                "Montants historiques invalides."
            );
        }

        // GROSS PROFIT PER UNIT

        $grossProfitPerUnit = round(
            $unitPrice - $unitCost,
            2
        );

        // SAYYAR PER UNIT

        if ($grossProfitPerUnit < 0) {
            $sayyarPerUnit = 0;
        } elseif ($grossProfitPerUnit >= 100) {
            $sayyarPerUnit = 20;
        } else {
            $sayyarPerUnit = 10;
        }

        // REFUND

        $refundAmount = round(
            $unitPrice * $returnQuantity,
            2
        );

        $sayyarReversed = round(
            $sayyarPerUnit * $returnQuantity,
            2
        );

        $validatedItems[] = [
            "sale_detail_id" => (int) $detail["id"],
            "variant_id" => $variantId,
            "quantity" => $returnQuantity,
            "unit_price" => $unitPrice,
            "unit_cost" => $unitCost,
            "sayyar_reversed" => $sayyarReversed,
            "subtotal" => $refundAmount
        ];

        $totalRefund += $refundAmount;
        $totalSayyarReversed += $sayyarReversed;
    }

    $totalRefund = round($totalRefund, 2);
    $totalSayyarReversed = round($totalSayyarReversed, 2);

    // CREATE RETURN

    $returnStmt = $pdo->prepare("
        INSERT INTO returns (
            sale_id,
            user_id,
            total_refund,
            total_sayyar_reversed,
            reason
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $returnStmt->execute([
        $saleId,
        $userId,
        $totalRefund,
        $totalSayyarReversed,
        $reason !== "" ? $reason : null
    ]);

    $returnId = (int) $pdo->lastInsertId();

    // INSERT RETURN DETAILS

    $insertDetailStmt = $pdo->prepare("
        INSERT INTO return_details (
            return_id,
            sale_detail_id,
            quantity,
            unit_price,
            unit_cost,
            sayyar_reversed,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    // RESTORE STOCK

    $stockStmt = $pdo->prepare("
        UPDATE product_variants
        SET quantity = quantity + ?
        WHERE id = ?
    ");

    // RECORD STOCK MOVEMENT

    $movementStmt = $pdo->prepare("
        INSERT INTO stock_movements (
            variant_id,
            user_id,
            movement_type,
            quantity_change,
            note
        )
        VALUES (?, ?, 'return', ?, ?)
    ");

    foreach ($validatedItems as $item) {

        $insertDetailStmt->execute([
            $returnId,
            $item["sale_detail_id"],
            $item["quantity"],
            $item["unit_price"],
            $item["unit_cost"],
            $item["sayyar_reversed"],
            $item["subtotal"]
        ]);

        $stockStmt->execute([
            $item["quantity"],
            $item["variant_id"]
        ]);

        // Record movement

        $movementStmt->execute([
            $item["variant_id"],
            $userId,
            $item["quantity"],
            "Retour vente #" . $saleId .
            " - Retour #" . $returnId
        ]);
    }

    // COMMIT

    $pdo->commit();

    respondReturn(200, [
        "success" => true,
        "message" => "Retour enregistré avec succès.",
        "return_id" => $returnId,
        "sale_id" => $saleId,
        "total_refund" => $totalRefund,
        "total_sayyar_reversed" => $totalSayyarReversed,
        "items" => count($validatedItems)
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Return sale error: " . $e->getMessage()
    );

    respondReturn(500, [
        "success" => false,
        "message" => "Une erreur est survenue lors du retour."
    ]);
}
