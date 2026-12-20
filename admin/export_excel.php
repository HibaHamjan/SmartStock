<?php
// admin/export_excel.php

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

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

function excelPrepareSheet(
    $sheet,
    string $title,
    array $headers,
    bool $ar
): void {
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
            "vertical" => Alignment::VERTICAL_CENTER,
            "wrapText" => true
        ]
    ]);

    $sheet->freezePane("A2");
    $sheet->setAutoFilter("A1:{$lastColumn}1");
    $sheet->getRowDimension(1)->setRowHeight(35);
}

function excelWriteRows($sheet, array $rows, bool $ar): void
{
    $rowNumber = 2;

    foreach ($rows as $row) {
        $column = 1;

        foreach ($row as $value) {
            $cell = Coordinate::stringFromColumnIndex($column)
                . $rowNumber;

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

    for ($i = 1; $i <= $lastColumnIndex; $i++) {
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

    // منع الأعمدة من أن تصبح عريضة جداً
    for ($i = 1; $i <= $lastColumnIndex; $i++) {
        $letter = Coordinate::stringFromColumnIndex($i);
        $currentWidth = $sheet->getColumnDimension($letter)->getWidth();

        if ($currentWidth > 35) {
            $sheet->getColumnDimension($letter)->setWidth(35);
        }
    }
}

function excelFormatColumns($sheet, array $moneyColumns = [], array $integerColumns = []): void
{
    $lastRow = max(2, $sheet->getHighestRow());

    foreach ($moneyColumns as $column) {
        $sheet->getStyle("{$column}2:{$column}{$lastRow}")
            ->getNumberFormat()
            ->setFormatCode('#,##0.00');
    }

    foreach ($integerColumns as $column) {
        $sheet->getStyle("{$column}2:{$column}{$lastRow}")
            ->getNumberFormat()
            ->setFormatCode('#,##0');
    }
}

// =====================================
// HEADERS
// =====================================

$headersStock = $ar
    ? [
        "المنتج", "الفئة", "الماركة", "الباركود", "SKU",
        "اللون", "المقاس", "الكمية", "حد التنبيه",
        "ثمن البيع (DH)", "ثمن الشراء (DH)"
    ]
    : [
        "Produit", "Catégorie", "Marque", "Code-barres", "SKU",
        "Couleur", "Taille", "Quantité", "Seuil minimum",
        "Prix vente (DH)", "Prix achat (DH)"
    ];

$headersSales = $ar
    ? [
        "رقم البيع", "التاريخ", "البائع", "المنتج",
        "الباركود", "SKU", "اللون", "المقاس",
        "الكمية المباعة", "الكمية المرتجعة", "الكمية المتبقية",
        "ثمن الوحدة (DH)", "المجموع الأصلي (DH)",
        "المبلغ المسترجع (DH)", "المجموع الصافي (DH)"
    ]
    : [
        "N° vente", "Date", "Vendeur", "Produit",
        "Code-barres", "SKU", "Couleur", "Taille",
        "Qté vendue", "Qté retournée", "Qté restante",
        "Prix unitaire (DH)", "Total original (DH)",
        "Montant remboursé (DH)", "Total net (DH)"
    ];

$headersProfit = $ar
    ? [
        "رقم البيع", "التاريخ", "البائع", "المنتج",
        "الباركود", "SKU", "اللون", "المقاس",
        "الكمية المباعة", "الكمية المرتجعة", "الكمية المتبقية",
        "ثمن البيع (DH)", "ثمن الشراء (DH)",
        "الربح الإجمالي (DH)", "Sayyar (DH)", "الربح الصافي (DH)"
    ]
    : [
        "N° vente", "Date", "Vendeur", "Produit",
        "Code-barres", "SKU", "Couleur", "Taille",
        "Qté vendue", "Qté retournée", "Qté restante",
        "Prix vente (DH)", "Prix achat (DH)",
        "Bénéfice brut (DH)", "Sayyar (DH)", "Bénéfice net (DH)"
    ];

// =====================================
// FEUILLE STOCK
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
        $r["sale_price"] !== null
            ? (float)$r["sale_price"]
            : "",
        $r["purchase_price"] !== null
            ? (float)$r["purchase_price"]
            : ""
    ];
}

excelWriteRows($stockSheet, $stockData, $ar);
excelFormatColumns($stockSheet, ["J", "K"], ["H", "I"]);

// =====================================
// FEUILLE VENTES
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
        (int)$r["sold_quantity"],
        (int)$r["returned_quantity"],
        (int)$r["remaining_quantity"],
        (float)$r["unit_price"],
        (float)$r["original_subtotal"],
        (float)$r["refund_amount"],
        (float)$r["net_subtotal"]
    ];
}

excelWriteRows($salesSheet, $salesData, $ar);
excelFormatColumns($salesSheet, ["L", "M", "N", "O"], ["I", "J", "K"]);

// =====================================
// FEUILLE BÉNÉFICES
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
        (int)$r["sold_quantity"],
        (int)$r["returned_quantity"],
        (int)$r["remaining_quantity"],
        (float)$r["unit_price"],
        (float)$r["unit_cost"],
        (float)$r["gross_profit"],
        (float)$r["sayyar"],
        (float)$r["net_profit"]
    ];
}

excelWriteRows($profitSheet, $profitData, $ar);
excelFormatColumns(
    $profitSheet,
    ["L", "M", "N", "O", "P"],
    ["I", "J", "K"]
);

// =====================================
// FINALISATION
// =====================================

$book->setActiveSheetIndex(0);

$filename = "SmartStock_Rapports_" . gmdate("Y-m-d_H-i-s") . ".xlsx";

$writer = new Xlsx($book);

while (ob_get_level() > 0) {
    ob_end_clean();
}

header(
    "Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
);

header(
    'Content-Disposition: attachment; filename="' . $filename . '"'
);

header("Cache-Control: max-age=0");
header("Pragma: public");
header("Expires: 0");

$writer->save("php://output");

$book->disconnectWorksheets();
unset($book);

exit;
