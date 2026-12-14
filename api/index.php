<?php

$root = realpath(__DIR__ . "/..");
$relative = $_GET["path"] ?? "index.php";

if (!is_string($relative)) {
    http_response_code(400);
    exit("Invalid request.");
}

$relative = rawurldecode($relative);

if (
    str_contains($relative, "..") ||
    str_contains($relative, "\\") ||
    str_contains($relative, "\0")
) {
    http_response_code(400);
    exit("Invalid path.");
}

$target = realpath($root . DIRECTORY_SEPARATOR . ltrim($relative, "/"));

if (
    !$target ||
    !str_starts_with($target, $root . DIRECTORY_SEPARATOR) ||
    !str_ends_with(strtolower($target), ".php")
) {
    http_response_code(404);
    exit("Page not found.");
}

if ($target === realpath(__FILE__)) {
    exit("SmartStock PHP Runtime OK");
}

require $target;
