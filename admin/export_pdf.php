<?php
// admin/export_pdf.php

use Mpdf\Mpdf;

ob_start();
ini_set("display_errors", "0");

require_once __DIR__ . "/../vendor/autoload.php";
require_once __DIR__ . "/export_helpers.php";

// =====================================
// TYPE DU RAPPORT
// =====================================

$type = isset($_GET["type"]) && is_string($_GET["type"])
    ? $_GET["type"]
    : "stock";

$allowedTypes = ["stock", "sales", "profit"];

if (!in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    exit("Invalid report type.");
}

[$from, $to] = exportGetDateFilters();

$ar = exportIsArabic();

// =====================================
// RÉCUPÉRATION DES DONNÉES
// =====================================

if ($type === "stock") {

    $rows = exportGetStockRows();

    $title = exportText("Rapport du stock", "تقرير المخزون");

    $headers = $ar
        ? [
            "المنتج", "الفئة", "الماركة", "الباركود",
            "SKU", "اللون", "المقاس", "الكمية",
            "حد التنبيه", "ثمن البيع (DH)", "ثمن الشراء (DH)"
        ]
        : [
            "Produit", "Catégorie", "Marque", "Code-barres",
            "SKU", "Couleur", "Taille", "Quantité",
            "Seuil minimum", "Prix vente (DH)", "Prix achat (DH)"
        ];

} elseif ($type === "sales") {

    $rows = exportGetSalesRows($from, $to);

    $title = exportText("Rapport des ventes", "تقرير المبيعات");

    $headers = $ar
        ? [
            "رقم البيع", "التاريخ", "البائع", "المنتج",
            "الباركود", "SKU", "اللون", "المقاس",
            "الكمية المباعة", "الكمية المرتجعة",
            "الكمية المتبقية", "ثمن الوحدة (DH)",
            "المجموع الأصلي (DH)", "المبلغ المسترجع (DH)",
            "المجموع الصافي (DH)"
        ]
        : [
            "N° vente", "Date", "Vendeur", "Produit",
            "Code-barres", "SKU", "Couleur", "Taille",
            "Qté vendue", "Qté retournée", "Qté restante",
            "Prix unitaire (DH)", "Total original (DH)",
            "Montant remboursé (DH)", "Total net (DH)"
        ];

} else {

    $rows = exportGetProfitRows($from, $to);

    $title = exportText("Rapport des bénéfices", "تقرير الأرباح");

    $headers = $ar
        ? [
            "رقم البيع", "التاريخ", "البائع", "المنتج",
            "الباركود", "SKU", "اللون", "المقاس",
            "الكمية المباعة", "الكمية المرتجعة",
            "الكمية المتبقية", "ثمن البيع (DH)",
            "ثمن الشراء (DH)", "الربح الإجمالي (DH)",
            "Sayyar (DH)", "الربح الصافي (DH)"
        ]
        : [
            "N° vente", "Date", "Vendeur", "Produit",
            "Code-barres", "SKU", "Couleur", "Taille",
            "Qté vendue", "Qté retournée", "Qté restante",
            "Prix vente (DH)", "Prix achat (DH)",
            "Bénéfice brut (DH)", "Sayyar (DH)",
            "Bénéfice net (DH)"
        ];
}

// =====================================
// FORMATAGE DES VALEURS
// =====================================

function pdfValue($value): string
{
    if ($value === null || $value === "") {
        return "—";
    }

    if (is_numeric($value)) {
        return number_format((float)$value, 2, ".", " ");
    }

    return (string)$value;
}

// =====================================
// CONSTRUCTION DU TABLEAU
// =====================================

$bodyRows = "";

foreach ($rows as $r) {

    if ($type === "stock") {

        $values = [
            $r["product_name"] ?? "",
            $r["category_name"] ?? "",
            $r["brand"] ?? "",
            $r["barcode"] ?? "",
            $r["sku"] ?? "",
            $r["color"] ?? "",
            $r["size"] ?? "",
            $r["quantity"] ?? 0,
            $r["min_stock"] ?? 0,
            $r["sale_price"] ?? "",
            $r["purchase_price"] ?? ""
        ];

    } elseif ($type === "sales") {

        $values = [
            $r["sale_id"] ?? "",
            $r["created_at"] ?? "",
            $r["seller_name"] ?? "",
            $r["product_name"] ?? "",
            $r["barcode"] ?? "",
            $r["sku"] ?? "",
            $r["color"] ?? "",
            $r["size"] ?? "",
            $r["sold_quantity"] ?? 0,
            $r["returned_quantity"] ?? 0,
            $r["remaining_quantity"] ?? 0,
            $r["unit_price"] ?? "",
            $r["original_subtotal"] ?? "",
            $r["refund_amount"] ?? 0,
            $r["net_subtotal"] ?? 0
        ];

    } else {

        $values = [
            $r["sale_id"] ?? "",
            $r["created_at"] ?? "",
            $r["seller_name"] ?? "",
            $r["product_name"] ?? "",
            $r["barcode"] ?? "",
            $r["sku"] ?? "",
            $r["color"] ?? "",
            $r["size"] ?? "",
            $r["sold_quantity"] ?? 0,
            $r["returned_quantity"] ?? 0,
            $r["remaining_quantity"] ?? 0,
            $r["unit_price"] ?? "",
            $r["unit_cost"] ?? "",
            $r["gross_profit"] ?? 0,
            $r["sayyar"] ?? 0,
            $r["net_profit"] ?? 0
        ];
    }

    $bodyRows .= "<tr>";

    foreach ($values as $index => $value) {

        $display = pdfValue($value);

        $bodyRows .= '<td>'
            . exportEscape($display)
            . '</td>';
    }

    $bodyRows .= "</tr>";
}

// =====================================
// AUCUNE DONNÉE
// =====================================

if ($bodyRows === "") {

    $bodyRows = '<tr><td colspan="' . count($headers) . '">'
        . exportEscape(
            exportText(
                "Aucune donnée pour cette période.",
                "لا توجد بيانات خلال هذه الفترة."
            )
        )
        . '</td></tr>';
}

// =====================================
// HEADERS HTML
// =====================================

$headerHtml = "";

foreach ($headers as $header) {

    $headerHtml .= "<th>"
        . exportEscape($header)
        . "</th>";
}

// =====================================
// INFORMATIONS
// =====================================

$period = exportDateLabel($from, $to);

$moroccoTimezone = new DateTimeZone("Africa/Casablanca");

$generatedAt = (new DateTimeImmutable(
    "now",
    $moroccoTimezone
))->format("d/m/Y H:i");

$direction = $ar ? "rtl" : "ltr";
$textAlign = $ar ? "right" : "left";

// =====================================
// HTML PDF
// =====================================

$html = '
<!DOCTYPE html>
<html lang="' . ($ar ? "ar" : "fr") . '" dir="' . $direction . '">

<head>
<meta charset="UTF-8">

<style>

    body {
        font-family: dejavusans;
        font-size: 8px;
        color: #252525;
        direction: ' . $direction . ';
    }

    h1 {
        color: #5148d9;
        font-size: 17px;
        margin-bottom: 8px;
        text-align: ' . $textAlign . ';
    }

    .meta {
        color: #666666;
        margin-bottom: 16px;
        font-size: 9px;
        text-align: ' . $textAlign . ';
    }

    table {
        width: 100%;
        border-collapse: collapse;
        direction: ' . $direction . ';
    }

    thead {
        display: table-header-group;
    }

    th {
        background-color: #6c63ff;
        color: #ffffff;
        padding: 6px 3px;
        text-align: center;
        font-size: 7px;
        font-weight: bold;
    }

    td {
        border: 1px solid #dddddd;
        padding: 5px 3px;
        text-align: center;
        vertical-align: middle;
        font-size: 7px;
        word-wrap: break-word;
    }

    tr:nth-child(even) {
        background-color: #f7f7fb;
    }

    .footer {
        margin-top: 18px;
        color: #777777;
        font-size: 8px;
        text-align: center;
    }

</style>
</head>

<body>

<h1>' . exportEscape($title) . '</h1>

<div class="meta">
    '
    . exportEscape(exportText("Période : ", "الفترة: "))
    . exportEscape($period)
    . ' | '
    . exportEscape(exportText("Généré le : ", "تاريخ الإنشاء: "))
    . exportEscape($generatedAt)
    . '
</div>

<table>

    <thead>
        <tr>' . $headerHtml . '</tr>
    </thead>

    <tbody>
        ' . $bodyRows . '
    </tbody>

</table>

<div class="footer">
    SmartStock
</div>

</body>
</html>';

// =====================================
// DOSSIER TEMPORAIRE
// =====================================

$tempDir = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . "smartstock_mpdf";

if (!is_dir($tempDir)) {
    if (!mkdir($tempDir, 0775, true) && !is_dir($tempDir)) {
        throw new RuntimeException(
            "Impossible de créer le dossier temporaire PDF."
        );
    }
}

// =====================================
// CRÉATION PDF
// =====================================

$mpdf = new Mpdf([
    "mode" => "utf-8",
    "format" => "A4-L",

    "default_font" => "dejavusans",

    "autoScriptToLang" => true,
    "autoLangToFont" => true,

    "tempDir" => $tempDir,

    "margin_left" => 10,
    "margin_right" => 10,
    "margin_top" => 15,
    "margin_bottom" => 15
]);

$mpdf->SetDirectionality($direction);

$mpdf->SetTitle($title);
$mpdf->SetAuthor("SmartStock");

$mpdf->WriteHTML($html);

// =====================================
// TÉLÉCHARGEMENT
// =====================================

$filename = "SmartStock_"
    . $type
    . "_"
    . gmdate("Y-m-d_H-i-s")
    . ".pdf";

while (ob_get_level() > 0) {
    ob_end_clean();
}

$mpdf->Output($filename, "D");

exit;
