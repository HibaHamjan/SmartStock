<?php
/**
 * SmartStock - Cloudinary configuration
 */

$projectRoot = dirname(__DIR__);

// Composer autoload
$autoload = $projectRoot . "/vendor/autoload.php";

if (!file_exists($autoload)) {
    throw new RuntimeException("Composer autoload not found.");
}

require_once $autoload;

// Read Vercel environment variables
$cloudName = getenv("CLOUDINARY_CLOUD_NAME") ?: "";
$apiKey = getenv("CLOUDINARY_API_KEY") ?: "";
$apiSecret = getenv("CLOUDINARY_API_SECRET") ?: "";

// Check credentials
if ($cloudName === "" || $apiKey === "" || $apiSecret === "") {
    throw new RuntimeException("Cloudinary environment variables are missing.");
}

// Build Cloudinary URL for the official SDK
$cloudinaryUrl = "cloudinary://"
    . rawurlencode($apiKey)
    . ":"
    . rawurlencode($apiSecret)
    . "@"
    . rawurlencode($cloudName);

// Set environment variable for the SDK
putenv("CLOUDINARY_URL=" . $cloudinaryUrl);

return new \Cloudinary\Cloudinary();
