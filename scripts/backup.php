<?php

require_once dirname(__DIR__) . "/config/database.php";

date_default_timezone_set("UTC");
set_time_limit(0);

/**
 * كتابة سطر داخل ملف النسخة الاحتياطية.
 */
function smartStockWriteBackupLine($file, string $line): void
{
    if (fwrite($file, $line . PHP_EOL) === false) {
        throw new RuntimeException("Backup writing failed.");
    }
}

/**
 * إنشاء نسخة SQL كاملة من قاعدة SmartStock.
 *
 * ترجع معلومات الملف عند النجاح.
 * ترمي Exception عند الفشل.
 */
function createSmartStockBackup(PDO $pdo): array
{
    $tables = [
        "app_settings",
        "users",
        "categories",
        "products",
        "product_variants",
        "sales",
        "sale_details",
        "stock_movements",
        "notifications"
    ];

    $backupDirectory = getenv("SMARTSTOCK_BACKUP_DIR");

    if (!$backupDirectory) {
        $backupDirectory =
            dirname(__DIR__, 3)
            . DIRECTORY_SEPARATOR
            . "smartstock_private_backups";
    }

    if (!is_dir($backupDirectory)) {
        if (!mkdir($backupDirectory, 0700, true) && !is_dir($backupDirectory)) {
            throw new RuntimeException("Cannot create backup directory.");
        }
    }

    if (!is_writable($backupDirectory)) {
        throw new RuntimeException("Backup directory is not writable.");
    }

    $filename =
        "smartstock_backup_"
        . gmdate("Y-m-d_H-i-s")
        . "_"
        . bin2hex(random_bytes(4))
        . ".sql";

    $filePath = $backupDirectory . DIRECTORY_SEPARATOR . $filename;

    $file = fopen($filePath, "xb");

    if (!$file) {
        throw new RuntimeException("Cannot create backup file.");
    }

    try {
        smartStockWriteBackupLine(
            $file,
            "-- SMARTSTOCK DATABASE BACKUP"
        );

        smartStockWriteBackupLine(
            $file,
            "-- Generated: " . gmdate("Y-m-d H:i:s") . " UTC"
        );

        smartStockWriteBackupLine(
            $file,
            "SET NAMES utf8mb4;"
        );

        smartStockWriteBackupLine(
            $file,
            "SET FOREIGN_KEY_CHECKS = 0;"
        );

        smartStockWriteBackupLine($file, "");

        /*
         * إنشاء الجداول من جديد عند الاسترجاع.
         */
        foreach (array_reverse($tables) as $table) {
            $safeTable = str_replace("`", "``", $table);

            smartStockWriteBackupLine(
                $file,
                "DROP TABLE IF EXISTS `{$safeTable}`;"
            );
        }

        smartStockWriteBackupLine($file, "");

        /*
         * بنية الجداول والبيانات.
         */
        foreach ($tables as $table) {
            $safeTable = str_replace("`", "``", $table);

            $createStatement = $pdo->query(
                "SHOW CREATE TABLE `{$safeTable}`"
            )->fetch(PDO::FETCH_ASSOC);

            if (!$createStatement) {
                throw new RuntimeException(
                    "Cannot read table structure: " . $table
                );
            }

            $createSql = $createStatement["Create Table"] ?? null;

            if (!$createSql) {
                throw new RuntimeException(
                    "Missing CREATE TABLE statement: " . $table
                );
            }

            smartStockWriteBackupLine(
                $file,
                "-- TABLE: " . $table
            );

           smartStockWriteBackupLine(
    $file,
    $createSql . ";"
);

            $columns = $pdo->query(
                "SHOW COLUMNS FROM `{$safeTable}`"
            )->fetchAll(PDO::FETCH_ASSOC);

            $columnNames = array_column($columns, "Field");

            if (empty($columnNames)) {
                throw new RuntimeException(
                    "No columns found in table: " . $table
                );
            }

            $columnSql = implode(
                ", ",
                array_map(
                    static function ($column) {
                        return "`" . str_replace("`", "``", $column) . "`";
                    },
                    $columnNames
                )
            );

            $rows = $pdo->query(
                "SELECT * FROM `{$safeTable}`"
            );

            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                $values = [];

                foreach ($columnNames as $column) {
                    $value = $row[$column];

                    if ($value === null) {
                        $values[] = "NULL";
                    } else {
                        $quoted = $pdo->quote((string) $value);

                        if ($quoted === false) {
                            throw new RuntimeException(
                                "Cannot encode a value in table: " . $table
                            );
                        }

                        $values[] = $quoted;
                    }
                }

                smartStockWriteBackupLine(
                    $file,
                    "INSERT INTO `{$safeTable}` ({$columnSql}) VALUES ("
                    . implode(", ", $values)
                    . ");"
                );
            }

            smartStockWriteBackupLine($file, "");
        }

        smartStockWriteBackupLine(
            $file,
            "SET FOREIGN_KEY_CHECKS = 1;"
        );

        smartStockWriteBackupLine(
            $file,
            "-- SMARTSTOCK BACKUP COMPLETED"
        );

        if (!fclose($file)) {
            $file = null;
            throw new RuntimeException("Cannot close backup file.");
        }

        $file = null;

        clearstatcache(true, $filePath);

        $size = filesize($filePath);

        if ($size === false || $size <= 0) {
            throw new RuntimeException("Backup file is empty.");
        }

        @chmod($filePath, 0600);

        return [
            "success" => true,
            "filename" => $filename,
            "path" => $filePath,
            "size" => $size
        ];

    } catch (Throwable $e) {
        if (is_resource($file)) {
            fclose($file);
        }

        if (is_file($filePath)) {
            @unlink($filePath);
        }

        throw $e;
    }
}

/*
 * تشغيل النسخ الاحتياطي من PowerShell فقط.
 * مثال:
 * cd C:\wamp64\www\SmartStock
 * php scripts/backup.php
 */
if (
    PHP_SAPI === "cli"
    && realpath($_SERVER["SCRIPT_FILENAME"] ?? "") === __FILE__
) {
    try {
        $result = createSmartStockBackup($pdo);

        echo "Backup created successfully." . PHP_EOL;
        echo "File: " . $result["filename"] . PHP_EOL;
        echo "Location: " . $result["path"] . PHP_EOL;
        echo "Size: " . number_format($result["size"]) . " bytes" . PHP_EOL;

    } catch (Throwable $e) {
        fwrite(
            STDERR,
            "Backup failed: " . $e->getMessage() . PHP_EOL
        );

        exit(1);
    }
}