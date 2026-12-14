<?php
// admin/export_helpers.php
// Fonctions communes aux exports Excel et PDF.

require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../includes/languages.php";

requireLogin("../index.php");

date_default_timezone_set("UTC");

function exportEscape($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function exportIsArabic(): bool
{
    global $lang;
    return ($lang ?? "fr") === "ar";
}

function exportText(string $fr, string $ar): string
{
    return exportIsArabic() ? $ar : $fr;
}

function exportValidDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    [$year, $month, $day] = array_map("intval", explode("-", $date));
    return checkdate($month, $day, $year);
}

function exportGetDateFilters(): array
{
    $from = trim($_GET["from"] ?? "");
    $to = trim($_GET["to"] ?? "");

    if ($from !== "" && !exportValidDate($from)) {
        $from = "";
    }

    if ($to !== "" && !exportValidDate($to)) {
        $to = "";
    }

    // Si les dates sont inversées, on les échange.
    if ($from !== "" && $to !== "" && $from > $to) {
        [$from, $to] = [$to, $from];
    }

    return [$from, $to];
}

function exportDateWhere(string $alias, string $from, string $to, array &$params): string
{
    $where = "";

    if ($from !== "") {
        $where .= " AND {$alias}.created_at >= ?";
        $params[] = $from . " 00:00:00";
    }

    if ($to !== "") {
        $end = (new DateTimeImmutable($to, new DateTimeZone("UTC")))
            ->modify("+1 day")
            ->format("Y-m-d") . " 00:00:00";

        $where .= " AND {$alias}.created_at < ?";
        $params[] = $end;
    }

    return $where;
}

function exportGetStockRows(): array
{
    global $pdo;

    $sql = "
        SELECT
            p.name AS product_name,
            c.name AS category_name,
            p.brand,
            pv.barcode,
            pv.sku,
            pv.color,
            pv.size,
            pv.quantity,
            pv.min_stock,
            pv.sale_price,
            pv.purchase_price
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN product_variants pv
            ON pv.product_id = p.id AND pv.active = 1
        WHERE p.active = 1
        ORDER BY p.name ASC, pv.id ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function exportGetSalesRows(string $from, string $to): array
{
    global $pdo;

    $params = [];
    $dateWhere = exportDateWhere("s", $from, $to, $params);

    $sql = "
        SELECT
            s.id AS sale_id,
            s.created_at,
            u.full_name AS seller_name,
            p.name AS product_name,
            pv.barcode,
            pv.sku,
            pv.color,
            pv.size,
            sd.quantity,
            sd.unit_price,
            sd.subtotal
        FROM sales s
        INNER JOIN sale_details sd ON sd.sale_id = s.id
        INNER JOIN users u ON u.id = s.user_id
        LEFT JOIN product_variants pv ON pv.id = sd.variant_id
        LEFT JOIN products p ON p.id = pv.product_id
        WHERE s.status = 'completed' {$dateWhere}
        ORDER BY s.created_at DESC, s.id DESC, sd.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function exportGetProfitRows(string $from, string $to): array
{
    global $pdo;

    $params = [];
    $dateWhere = exportDateWhere("s", $from, $to, $params);

    $sql = "
        SELECT
            s.id AS sale_id,
            s.created_at,
            u.full_name AS seller_name,
            p.name AS product_name,
            pv.barcode,
            pv.sku,
            pv.color,
            pv.size,
            sd.quantity,
            sd.unit_price,
            sd.unit_cost,
            (sd.unit_price - sd.unit_cost) * sd.quantity AS profit
        FROM sales s
        INNER JOIN sale_details sd ON sd.sale_id = s.id
        INNER JOIN users u ON u.id = s.user_id
        LEFT JOIN product_variants pv ON pv.id = sd.variant_id
        LEFT JOIN products p ON p.id = pv.product_id
        WHERE s.status = 'completed'
          AND sd.unit_cost IS NOT NULL
          {$dateWhere}
        ORDER BY s.created_at DESC, s.id DESC, sd.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function exportDateLabel(string $from, string $to): string
{
    if ($from === "" && $to === "") {
        return exportText("Toutes les dates", "جميع التواريخ");
    }

    return ($from !== "" ? $from : "…") . " → " . ($to !== "" ? $to : "…");
}
