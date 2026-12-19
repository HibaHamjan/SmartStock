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
    $from = isset($_GET["from"]) && is_string($_GET["from"])
        ? trim($_GET["from"])
        : "";

    $to = isset($_GET["to"]) && is_string($_GET["to"])
        ? trim($_GET["to"])
        : "";

    if ($from !== "" && !exportValidDate($from)) {
        $from = "";
    }

    if ($to !== "" && !exportValidDate($to)) {
        $to = "";
    }

    if ($from !== "" && $to !== "" && $from > $to) {
        [$from, $to] = [$to, $from];
    }

    return [$from, $to];
}

/**
 * Dates saisies selon le calendrier marocain,
 * converties en UTC pour comparer avec created_at.
 */
function exportDateWhere(
    string $alias,
    string $from,
    string $to,
    array &$params
): string {
    $where = "";
    $moroccoTimezone = new DateTimeZone("Africa/Casablanca");
    $utcTimezone = new DateTimeZone("UTC");

    if ($from !== "") {
        $start = new DateTimeImmutable(
            $from . " 00:00:00",
            $moroccoTimezone
        );

        $where .= " AND {$alias}.created_at >= ?";
        $params[] = $start->setTimezone($utcTimezone)->format("Y-m-d H:i:s");
    }

    if ($to !== "") {
        $end = (new DateTimeImmutable(
            $to . " 00:00:00",
            $moroccoTimezone
        ))->modify("+1 day");

        $where .= " AND {$alias}.created_at < ?";
        $params[] = $end->setTimezone($utcTimezone)->format("Y-m-d H:i:s");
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
            ON pv.product_id = p.id
            AND pv.active = 1
        WHERE p.active = 1
        ORDER BY p.name ASC, pv.id ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Ventes terminées avec quantités retournées et montants remboursés.
 */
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

            sd.quantity AS sold_quantity,

            COALESCE(ret.returned_quantity, 0) AS returned_quantity,

            GREATEST(
                sd.quantity - COALESCE(ret.returned_quantity, 0),
                0
            ) AS remaining_quantity,

            sd.unit_price,

            sd.subtotal AS original_subtotal,

            COALESCE(ret.refund_amount, 0) AS refund_amount,

            GREATEST(
                sd.subtotal - COALESCE(ret.refund_amount, 0),
                0
            ) AS net_subtotal

        FROM sales s

        INNER JOIN sale_details sd
            ON sd.sale_id = s.id

        INNER JOIN users u
            ON u.id = s.user_id

        LEFT JOIN product_variants pv
            ON pv.id = sd.variant_id

        LEFT JOIN products p
            ON p.id = pv.product_id

        LEFT JOIN (
            SELECT
                rd.sale_detail_id,
                SUM(rd.quantity) AS returned_quantity,
                SUM(rd.subtotal) AS refund_amount
            FROM return_details rd
            GROUP BY rd.sale_detail_id
        ) ret ON ret.sale_detail_id = sd.id

        WHERE s.status = 'completed'
        {$dateWhere}

        ORDER BY s.created_at DESC, s.id DESC, sd.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Bénéfice net après retours et Sayyar.
 * Les lignes entièrement retournées ne génèrent aucun bénéfice.
 */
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

            sd.quantity AS sold_quantity,

            COALESCE(ret.returned_quantity, 0) AS returned_quantity,

            GREATEST(
                sd.quantity - COALESCE(ret.returned_quantity, 0),
                0
            ) AS remaining_quantity,

            sd.unit_price,
            sd.unit_cost,

            (
                (sd.unit_price - sd.unit_cost)
                * GREATEST(
                    sd.quantity - COALESCE(ret.returned_quantity, 0),
                    0
                )
            ) AS gross_profit,

            CASE
                WHEN GREATEST(
                    sd.quantity - COALESCE(ret.returned_quantity, 0),
                    0
                ) <= 0 THEN 0

                WHEN (
                    (sd.unit_price - sd.unit_cost)
                    * GREATEST(
                        sd.quantity - COALESCE(ret.returned_quantity, 0),
                        0
                    )
                ) < 0 THEN 0

                WHEN (
                    (sd.unit_price - sd.unit_cost)
                    * GREATEST(
                        sd.quantity - COALESCE(ret.returned_quantity, 0),
                        0
                    )
                ) < 100 THEN 10

                ELSE 20
            END AS sayyar,

            (
                (
                    (sd.unit_price - sd.unit_cost)
                    * GREATEST(
                        sd.quantity - COALESCE(ret.returned_quantity, 0),
                        0
                    )
                )
                -
                CASE
                    WHEN GREATEST(
                        sd.quantity - COALESCE(ret.returned_quantity, 0),
                        0
                    ) <= 0 THEN 0

                    WHEN (
                        (sd.unit_price - sd.unit_cost)
                        * GREATEST(
                            sd.quantity - COALESCE(ret.returned_quantity, 0),
                            0
                        )
                    ) < 0 THEN 0

                    WHEN (
                        (sd.unit_price - sd.unit_cost)
                        * GREATEST(
                            sd.quantity - COALESCE(ret.returned_quantity, 0),
                            0
                        )
                    ) < 100 THEN 10

                    ELSE 20
                END
            ) AS net_profit

        FROM sales s

        INNER JOIN sale_details sd
            ON sd.sale_id = s.id

        INNER JOIN users u
            ON u.id = s.user_id

        LEFT JOIN product_variants pv
            ON pv.id = sd.variant_id

        LEFT JOIN products p
            ON p.id = pv.product_id

        LEFT JOIN (
            SELECT
                rd.sale_detail_id,
                SUM(rd.quantity) AS returned_quantity
            FROM return_details rd
            GROUP BY rd.sale_detail_id
        ) ret ON ret.sale_detail_id = sd.id

        WHERE s.status = 'completed'
          AND sd.unit_cost IS NOT NULL
          AND sd.quantity > COALESCE(ret.returned_quantity, 0)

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

    return ($from !== "" ? $from : "…")
        . " → "
        . ($to !== "" ? $to : "…");
}
