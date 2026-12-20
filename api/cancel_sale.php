<?php

require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

function respondCancel(int $status, array $data): void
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
    respondCancel(401, [
        "success" => false,
        "message" => "Session expirée."
    ]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respondCancel(405, [
        "success" => false,
        "message" => "Méthode non autorisée."
    ]);
}

// REQUEST DATA

$data = json_decode(
    file_get_contents("php://input"),
    true
);

if (!is_array($data)) {
    respondCancel(400, [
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
    respondCancel(403, [
        "success" => false,
        "message" => "Jeton de sécurité invalide."
    ]);
}

// INPUT VALIDATION

$saleId = filter_var(
    $data["sale_id"] ?? null,
    FILTER_VALIDATE_INT
);

$reason = trim((string) ($data["reason"] ?? ""));

if (
    $saleId === false ||
    $saleId === null ||
    $saleId < 1
) {
    respondCancel(422, [
        "success" => false,
        "message" => "Identifiant de vente invalide."
    ]);
}

if (mb_strlen($reason, "UTF-8") > 255) {
    respondCancel(422, [
        "success" => false,
        "message" => "Le motif ne doit pas dépasser 255 caractères."
    ]);
}

$userId = (int) ($_SESSION["user_id"] ?? 0);

if ($userId < 1) {
    respondCancel(401, [
        "success" => false,
        "message" => "Session utilisateur invalide."
    ]);
}

// CANCELLATION PROCESS

try {

    $pdo->beginTransaction();

    // VERIFY ACTIVE USER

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
        throw new RuntimeException(
            "Vente introuvable."
        );
    }

    if ($sale["status"] === "cancelled") {
        throw new RuntimeException(
            "Cette vente est déjà annulée."
        );
    }

    if ($sale["status"] !== "completed") {
        throw new RuntimeException(
            "Cette vente ne peut pas être annulée."
        );
    }

    // GET SALE DETAILS AND RETURNED QUANTITIES

    $detailsStmt = $pdo->prepare("
        SELECT
            sd.variant_id,
            SUM(sd.quantity) AS sold_quantity,
            SUM(
                COALESCE(rd.returned_quantity, 0)
            ) AS returned_quantity

        FROM sale_details sd

        LEFT JOIN (
            SELECT
                sale_detail_id,
                SUM(quantity) AS returned_quantity
            FROM return_details
            GROUP BY sale_detail_id
        ) rd
            ON rd.sale_detail_id = sd.id

        WHERE sd.sale_id = ?

        GROUP BY sd.variant_id

        ORDER BY sd.variant_id
    ");

    $detailsStmt->execute([$saleId]);

    $details = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($details)) {
        throw new RuntimeException(
            "Impossible d'annuler une vente sans détails."
        );
    }

    // CALCUL REMAINING QUANTITIES

    $restockItems = [];

    foreach ($details as $detail) {

        $variantId = (int) $detail["variant_id"];
        $soldQuantity = (int) $detail["sold_quantity"];
        $returnedQuantity = (int) $detail["returned_quantity"];

        if (
            $variantId < 1 ||
            $soldQuantity < 1 ||
            $returnedQuantity < 0 ||
            $returnedQuantity > $soldQuantity
        ) {
            throw new RuntimeException(
                "Quantités de vente ou de retour invalides."
            );
        }

        $remainingQuantity =
            $soldQuantity - $returnedQuantity;

        if ($remainingQuantity > 0) {
            $restockItems[] = [
                "variant_id" => $variantId,
                "quantity" => $remainingQuantity
            ];
        }
    }

    // LOCK ALL VARIANTS BEFORE RESTOCKING

    $variantStmt = $pdo->prepare("
        SELECT id
        FROM product_variants
        WHERE id = ?
        FOR UPDATE
    ");

    foreach ($restockItems as $item) {

        $variantStmt->execute([
            $item["variant_id"]
        ]);

        if (!$variantStmt->fetchColumn()) {
            throw new RuntimeException(
                "Une variante de produit est introuvable."
            );
        }
    }

    // RESTORE STOCK

    $stockStmt = $pdo->prepare("
        UPDATE product_variants
        SET quantity = quantity + ?
        WHERE id = ?
    ");

    // STOCK MOVEMENTS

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

    $restoredItems = 0;
    $restoredQuantity = 0;

    foreach ($restockItems as $item) {

        $variantId = $item["variant_id"];
        $quantity = $item["quantity"];

        $stockStmt->execute([
            $quantity,
            $variantId
        ]);

        // RECORD MOVEMENT

        $movementStmt->execute([
            $variantId,
            $userId,
            $quantity,
            "Annulation vente #" . $saleId .
            " - Quantité restante après retours"
        ]);

        $restoredItems++;
        $restoredQuantity += $quantity;
    }

    // MARK SALE AS CANCELLED

    $cancelStmt = $pdo->prepare("
        UPDATE sales
        SET
            status = 'cancelled',
            cancelled_at = UTC_TIMESTAMP(),
            cancelled_by = ?,
            cancellation_reason = ?
        WHERE id = ?
          AND status = 'completed'
    ");

    $cancelStmt->execute([
        $userId,
        $reason !== "" ? $reason : null,
        $saleId
    ]);

    if ($cancelStmt->rowCount() !== 1) {
        throw new RuntimeException(
            "La vente n'a pas pu être annulée."
        );
    }

    // COMMIT

    $pdo->commit();

    respondCancel(200, [
        "success" => true,
        "message" => "Vente annulée avec succès.",
        "sale_id" => $saleId,
        "restored_items" => $restoredItems,
        "restored_quantity" => $restoredQuantity
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Cancel sale error: " . $e->getMessage()
    );

    respondCancel(500, [
        "success" => false,
        "message" => "Une erreur est survenue lors de l'annulation."
    ]);
}
