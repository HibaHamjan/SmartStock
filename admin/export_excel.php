
<?php
// admin/export_excel.php

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

// مهم: منع أي رسائل PHP من إفساد ملف Excel
ob_start();
ini_set("display_errors", "0");

require_once __DIR__ . "/../vendor/autoload.php";
require_once __DIR__ . "/export_helpers.php";

[$from, $to] = exportGetDateFilters();

$stockRows = exportGetStockRows();
$salesRows = exportGetSalesRows($from, $to);
$profitRows = exportGetProfitRows($from, $to);

$book = new Spreadsheet();

$book->getProperties()
    ->setCreator("SmartStock")
    ->setTitle("SmartStock - " . exportText("Rapports", "التقارير"))
    ->setSubject("Export des données SmartStock");

$ar = exportIsArabic();

function excelPrepareSheet($sheet, string $title, array $headers, bool $ar): void
{
    $sheet->setTitle($title);
    $sheet->setRightToLeft($ar);
    $sheet->fromArray($headers, null, "A1");

    $lastColumn = $sheet->getHighestColumn();

    $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
        "font" => [
            "bold" => true,
            "color" => ["rgb" => "FFFFFF"]
        ],
        "fill" => [
            "fillType" => Fill::FILL_SOLID,
            "startColor" => ["rgb" => "6C63FF"]
        ],
        "alignment" => [
            "horizontal" => Alignment::HORIZONTAL_CENTER,
            "vertical" => Alignment::VERTICAL_CENTER
        ]
    ]);

    $sheet->freezePane("A2");
    $sheet->setAutoFilter("A1:{$lastColumn}1");
    $sheet->getRowDimension(1)->setRowHeight(25);
}

function excelWriteRows($sheet, array $rows, bool $ar): void
{
    $rowNumber = 2;

    foreach ($rows as $row) {
        $column = 1;

        foreach ($row as $value) {
            $cell = Coordinate::stringFromColumnIndex($column) . $rowNumber;

            if (is_int($value) || is_float($value)) {
                $sheet->setCellValue($cell, $value);
            } else {
                $sheet->setCellValueExplicit(
                    $cell,
                    (string)($value ?? ""),
                    DataType::TYPE_STRING
                );
            }

            $column++;
        }

        $rowNumber++;
    }

    $lastColumnIndex = Coordinate::columnIndexFromString(
        $sheet->getHighestColumn()
    );

    for ($i = 1; $i <= max(1, $lastColumnIndex); $i++) {
        $columnLetter = Coordinate::stringFromColumnIndex($i);
        $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
    }

    $lastRow = max(1, $sheet->getHighestRow());
    $lastColumn = $sheet->getHighestColumn();

    $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
        ->getAlignment()
        ->setVertical(Alignment::VERTICAL_CENTER);

    if ($ar) {
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }
}

// عناوين ورقة المخزون
$headersStock = $ar
    ? ["المنتج", "الفئة", "الماركة", "الباركود", "SKU", "اللون", "المقاس", "الكمية", "حد التنبيه", "ثمن البيع (DH)", "ثمن الشراء (DH)"]
    : ["Produit", "Catégorie", "Marque", "Code-barres", "SKU", "Couleur", "Taille", "Quantité", "Seuil minimum", "Prix vente (DH)", "Prix achat (DH)"];

// عناوين ورقة المبيعات
$headersSales = $ar
    ? ["رقم البيع", "التاريخ", "البائع", "المنتج", "الباركود", "SKU", "اللون", "المقاس", "الكمية", "ثمن الوحدة (DH)", "المجموع (DH)"]
    : ["N° vente", "Date", "Vendeur", "Produit", "Code-barres", "SKU", "Couleur", "Taille", "Quantité", "Prix unitaire (DH)", "Total (DH)"];

// عناوين ورقة الأرباح
$headersProfit = $ar
    ? ["رقم البيع", "التاريخ", "البائع", "المنتج", "الباركود", "SKU", "اللون", "المقاس", "الكمية", "ثمن البيع (DH)", "ثمن الشراء (DH)", "الربح (DH)"]
    : ["N° vente", "Date", "Vendeur", "Produit", "Code-barres", "SKU", "Couleur", "Taille", "Quantité", "Prix vente (DH)", "Prix achat (DH)", "Bénéfice (DH)"];

// =====================================
// ورقة المخزون
// =====================================

$stockSheet = $book->getActiveSheet();

excelPrepareSheet(
    $stockSheet,
    $ar ? "المخزون" : "Stock",
    $headersStock,
    $ar
);

$stockData = [];

foreach ($stockRows as $r) {
    $stockData[] = [
        $r["product_name"] ?? "",
        $r["category_name"] ?? "",
        $r["brand"] ?? "",
        $r["barcode"] ?? "",
        $r["sku"] ?? "",
        $r["color"] ?? "",
        $r["size"] ?? "",
        (int)($r["quantity"] ?? 0),
        (int)($r["min_stock"] ?? 0),
        $r["sale_price"] !== null ? (float)$r["sale_price"] : "",
        $r["purchase_price"] !== null ? (float)$r["purchase_price"] : ""
    ];
}

excelWriteRows($stockSheet, $stockData, $ar);

// =====================================
// ورقة المبيعات
// =====================================

$salesSheet = $book->createSheet();

excelPrepareSheet(
    $salesSheet,
    $ar ? "المبيعات" : "Ventes",
    $headersSales,
    $ar
);

$salesData = [];

foreach ($salesRows as $r) {
    $salesData[] = [
        (int)$r["sale_id"],
        $r["created_at"] ?? "",
        $r["seller_name"] ?? "",
        $r["product_name"] ?? "",
        $r["barcode"] ?? "",
        $r["sku"] ?? "",
        $r["color"] ?? "",
        $r["size"] ?? "",
        (int)$r["quantity"],
        (float)$r["unit_price"],
        (float)$r["subtotal"]
    ];
}

excelWriteRows($salesSheet, $salesData, $ar);

// =====================================
// ورقة الأرباح
// =====================================

$profitSheet = $book->createSheet();

excelPrepareSheet(
    $profitSheet,
    $ar ? "الأرباح" : "Bénéfices",
    $headersProfit,
    $ar
);

$profitData = [];

foreach ($profitRows as $r) {
    $profitData[] = [
        (int)$r["sale_id"],
        $r["created_at"] ?? "",
        $r["seller_name"] ?? "",
        $r["product_name"] ?? "",
        $r["barcode"] ?? "",
        $r["sku"] ?? "",
        $r["color"] ?? "",
        $r["size"] ?? "",
        (int)$r["quantity"],
        (float)$r["unit_price"],
        (float)$r["unit_cost"],
        (float)$r["profit"]
    ];
}

excelWriteRows($profitSheet, $profitData, $ar);

// اختيار الورقة الأولى
$book->setActiveSheetIndex(0);

// اسم الملف
$filename = "SmartStock_Rapports_" . gmdate("Y-m-d_H-i-s") . ".xlsx";

// إنشاء ملف Excel
$writer = new Xlsx($book);

// إزالة أي output سابق قبل إرسال الملف
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Headers ديال التحميل
header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header('Content-Disposition: attachment; filename="' . $filename . '"');
header("Cache-Control: max-age=0");
header("Pragma: public");
header("Expires: 0");

// إرسال ملف Excel
$writer->save("php://output");

$book->disconnectWorksheets();
unset($book);

exit;
