
<?php

require_once __DIR__ . "/../config/auth.php";

requireLogin("../index.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Vérification CSRF
$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    exit("Session expirée. Actualisez la page et réessayez.");
}

// Récupération des identifiants
$productId = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
$variantId = filter_input(INPUT_POST, "variant_id", FILTER_VALIDATE_INT);

if (!$productId || !$variantId) {
    exit("Données invalides : product_id ou variant_id manquant.");
}

try {
    // Vérifier que la variante appartient au produit
    $check = $pdo->prepare("
        SELECT id
        FROM product_variants
        WHERE id = ? AND product_id = ? AND active = 1
    ");

    $check->execute([$variantId, $productId]);

    if (!$check->fetch()) {
        exit("Variante introuvable ou déjà désactivée.");
    }

    // Désactiver la variante sans supprimer son historique
    $stmt = $pdo->prepare("
        UPDATE product_variants
        SET active = 0, updated_at = NOW()
        WHERE id = ? AND product_id = ?
    ");

    $stmt->execute([$variantId, $productId]);

    header("Location: edit.php?id=" . $productId . "&variant_disabled=1");
    exit;

} catch (Throwable $e) {
    http_response_code(500);
    exit("Erreur : " . $e->getMessage());
}
