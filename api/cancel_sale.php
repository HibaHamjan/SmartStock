
<?php

require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

function respondCancel(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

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

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    respondCancel(400, [
        "success" => false,
        "message" => "Données invalides."
    ]);
}

$token = $data["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    respondCancel(403, [
        "success" => false,
        "message" => "Jeton de sécurité invalide. Actualisez la page."
    ]);
}

$saleId = filter_var(
    $data["sale_id"] ?? null,
    FILTER_VALIDATE_INT
);

$reason = trim((string) ($data["reason"] ?? ""));

if (!$saleId || $saleId < 1) {
    respondCancel(422, [
        "success" => false,
        "message" => "Identifiant de vente invalide."
    ]);
}

if (mb_strlen($reason) > 255) {
    respondCancel(422, [
        "success" => false,
        "message" => "Le motif ne doit pas dépasser 255 caractères."
    ]);
}

$userId = (int) $_SESSION["user_id"];

try {
    $pdo->beginTransaction();

    // Verrouiller la vente pour empêcher une double annulation.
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

    if ($sale["status"] === "cancelled") {
        throw new RuntimeException("Cette vente est déjà annulée.");
    }

    // Charger les détails de la vente.
    $detailsStmt = $pdo->prepare("
        SELECT variant_id, SUM(quantity) AS total_quantity
        FROM sale_details
        WHERE sale_id = ?
        GROUP BY variant_id
        ORDER BY variant_id
    ");

    $detailsStmt->execute([$saleId]);
    $details = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($details)) {
        throw new RuntimeException(
            "Impossible d'annuler une vente sans détails."
        );
    }

    $stockStmt = $pdo->prepare("
        UPDATE product_variants
        SET quantity = quantity + ?
        WHERE id = ?
    ");

    $movementStmt = $pdo->prepare("
        INSERT INTO stock_movements
        (variant_id, user_id, movement_type, quantity_change, note)
        VALUES (?, ?, 'return', ?, ?)
    ");

    foreach ($details as $detail) {
        $variantId = (int) $detail["variant_id"];
        $quantity = (int) $detail["total_quantity"];

        if ($variantId < 1 || $quantity < 1) {
            throw new RuntimeException("Détails de vente invalides.");
        }

        $stockStmt->execute([$quantity, $variantId]);

        if ($stockStmt->rowCount() !== 1) {
            throw new RuntimeException(
                "Impossible de restaurer le stock du produit."
            );
        }

        $movementStmt->execute([
            $variantId,
            $userId,
            $quantity,
            "Annulation vente #" . $saleId
        ]);
    }

    // Marquer la vente comme annulée.
    $cancelStmt = $pdo->prepare("
        UPDATE sales
        SET
            status = 'cancelled',
            cancelled_at = NOW(),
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

    $pdo->commit();

    respondCancel(200, [
        "success" => true,
        "message" => "Vente annulée et stock restauré avec succès.",
        "sale_id" => $saleId
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    respondCancel(422, [
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
