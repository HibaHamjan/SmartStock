
<?php
// admin/export_pdf.php

use Mpdf\Mpdf;

ob_start();
ini_set("display_errors", "0");

require_once __DIR__ . "/../vendor/autoload.php";
require_once __DIR__ . "/export_helpers.php";

// =====================================
// تحديد نوع التقرير
// =====================================

$type = $_GET["type"] ?? "stock";

$allowedTypes = ["stock", "sales", "profit"];

if (!in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    exit("Invalid report type.");
}

[$from, $to] = exportGetDateFilters();

$ar = exportIsArabic();

// =====================================
// جلب البيانات والعناوين
// =====================================

if ($type === "stock") {

    $rows = exportGetStockRows();

    $title = exportText(
        "Rapport du stock",
        "تقرير المخزون"
    );

    $headers = $ar
        ? ["المنتج", "الفئة", "الباركود", "اللون", "المقاس", "الكمية", "ثمن البيع", "ثمن الشراء"]
        : ["Produit", "Catégorie", "Code-barres", "Couleur", "Taille", "Quantité", "Prix vente", "Prix achat"];

} elseif ($type === "sales") {

    $rows = exportGetSalesRows($from, $to);

    $title = exportText(
        "Rapport des ventes",
        "تقرير المبيعات"
    );

    $headers = $ar
        ? ["رقم البيع", "التاريخ", "البائع", "المنتج", "الكمية", "ثمن الوحدة", "المجموع"]
        : ["N° vente", "Date", "Vendeur", "Produit", "Quantité", "Prix unité", "Total"];

} else {

    $rows = exportGetProfitRows($from, $to);

    $title = exportText(
        "Rapport des bénéfices",
        "تقرير الأرباح"
    );

    $headers = $ar
        ? ["رقم البيع", "التاريخ", "البائع", "المنتج", "الكمية", "ثمن البيع", "ثمن الشراء", "الربح"]
        : ["N° vente", "Date", "Vendeur", "Produit", "Quantité", "Prix vente", "Prix achat", "Bénéfice"];
}

// =====================================
// بناء صفوف الجدول
// =====================================

$bodyRows = "";

foreach ($rows as $r) {

    if ($type === "stock") {

        $values = [
            $r["product_name"] ?? "",
            $r["category_name"] ?? "",
            $r["barcode"] ?? "",
            $r["color"] ?? "",
            $r["size"] ?? "",
            $r["quantity"] ?? 0,
            $r["sale_price"] ?? "",
            $r["purchase_price"] ?? ""
        ];

    } elseif ($type === "sales") {

        $values = [
            $r["sale_id"] ?? "",
            $r["created_at"] ?? "",
            $r["seller_name"] ?? "",
            $r["product_name"] ?? "",
            $r["quantity"] ?? 0,
            $r["unit_price"] ?? "",
            $r["subtotal"] ?? ""
        ];

    } else {

        $values = [
            $r["sale_id"] ?? "",
            $r["created_at"] ?? "",
            $r["seller_name"] ?? "",
            $r["product_name"] ?? "",
            $r["quantity"] ?? 0,
            $r["unit_price"] ?? "",
            $r["unit_cost"] ?? "",
            $r["profit"] ?? ""
        ];
    }

    $bodyRows .= "<tr>";

    foreach ($values as $value) {

        $display = ($value === null || $value === "")
            ? "—"
            : (string)$value;

        $bodyRows .= "<td>" .
            exportEscape($display) .
            "</td>";
    }

    $bodyRows .= "</tr>";
}

// حالة عدم وجود بيانات
if ($bodyRows === "") {

    $bodyRows = '<tr><td colspan="' . count($headers) . '">' .
        exportEscape(
            exportText(
                "Aucune donnée pour cette période.",
                "لا توجد بيانات خلال هذه الفترة."
            )
        ) .
        '</td></tr>';
}

// =====================================
// عناوين الجدول
// =====================================

$headerHtml = "";

foreach ($headers as $header) {

    $headerHtml .= "<th>" .
        exportEscape($header) .
        "</th>";
}

// =====================================
// معلومات التقرير
// =====================================

$period = exportDateLabel($from, $to);

$generatedAt = gmdate("d/m/Y H:i") . " UTC";

$direction = $ar ? "rtl" : "ltr";

$textAlign = $ar ? "right" : "left";

// =====================================
// HTML الخاص بملف PDF
// =====================================

$html = '
<!DOCTYPE html>
<html lang="' . ($ar ? "ar" : "fr") . '" dir="' . $direction . '">

<head>
<meta charset="UTF-8">

<style>

    body {
        font-family: dejavusans;
        font-size: 10px;
        color: #252525;
        direction: ' . $direction . ';
    }

    h1 {
        color: #5148d9;
        font-size: 19px;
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

    th {
        background-color: #6c63ff;
        color: #ffffff;
        padding: 8px 5px;
        text-align: center;
        font-size: 9px;
        font-weight: bold;
    }

    td {
        border: 1px solid #dddddd;
        padding: 7px 5px;
        text-align: center;
        vertical-align: middle;
        font-size: 9px;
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
    ' .
    exportEscape(exportText("Période : ", "الفترة: ")) .
    exportEscape($period) .
    ' | ' .
    exportEscape(exportText("Généré le : ", "تاريخ الإنشاء: ")) .
    exportEscape($generatedAt) .
'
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
// إعداد مجلد الملفات المؤقتة
// =====================================

$tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "smartstock_mpdf";

if (!is_dir($tempDir)) {
    mkdir($tempDir, 0775, true);
}

// =====================================
// إنشاء PDF باستعمال mPDF
// =====================================

$mpdf = new Mpdf([
    "mode" => "utf-8",
    "format" => "A4-L",

    "default_font" => "dejavusans",

    "autoScriptToLang" => true,
    "autoLangToFont" => true,

    "tempDir" => $tempDir,

    "margin_left" => 15,
    "margin_right" => 15,
    "margin_top" => 15,
    "margin_bottom" => 15
]);

$mpdf->SetDirectionality($direction);

$mpdf->SetTitle($title);
$mpdf->SetAuthor("SmartStock");

$mpdf->WriteHTML($html);

// =====================================
// تحميل PDF
// =====================================

$filename = "SmartStock_" . $type . "_" . gmdate("Y-m-d_H-i-s") . ".pdf";

// إزالة أي output سابق
while (ob_get_level() > 0) {
    ob_end_clean();
}

$mpdf->Output($filename, "D");

exit;
