<?php
/**
 * SmartStock - Shared Sidebar
 * Compatible with admin, products, categories, vendeur and stock pages.
 * Requires: $lang = "ar" or "fr"
 */

$sidebarLang = (isset($lang) && $lang === "ar") ? "ar" : "fr";
$sidebarIsArabic = ($sidebarLang === "ar");

/*
|--------------------------------------------------------------------------
| Base URL
|--------------------------------------------------------------------------
| Detect application base path automatically.
| Example: /SmartStock
*/

$sidebarScript = str_replace(
    "\\",
    "/",
    $_SERVER["SCRIPT_NAME"] ?? ""
);

$sidebarFolders = [
    "/admin/",
    "/products/",
    "/categories/",
    "/vendeur/",
    "/stock/"
];

$sidebarBase = rtrim(dirname($sidebarScript), "/");

foreach ($sidebarFolders as $folder) {
    if (strpos($sidebarScript, $folder) !== false) {
        $sidebarBase = substr(
            $sidebarScript,
            0,
            strpos($sidebarScript, $folder)
        );
        break;
    }
}

$sidebarBase = rtrim($sidebarBase, "/");

if ($sidebarBase === "/" || $sidebarBase === ".") {
    $sidebarBase = "";
}

/*
|--------------------------------------------------------------------------
| URL helper
|--------------------------------------------------------------------------
*/

$sidebarUrl = function ($path) use ($sidebarBase) {
    return $sidebarBase . "/" . ltrim($path, "/");
};

/*
|--------------------------------------------------------------------------
| Current page
|--------------------------------------------------------------------------
*/

$sidebarCurrent = parse_url(
    $_SERVER["SCRIPT_NAME"] ?? "",
    PHP_URL_PATH
);

$sidebarCurrent = rtrim($sidebarCurrent, "/");

if ($sidebarCurrent === "") {
    $sidebarCurrent = "/";
}

/*
|--------------------------------------------------------------------------
| Sidebar translations
|--------------------------------------------------------------------------
*/

$sidebarTranslations = [
    "fr" => [
        "brand" => "Gestion du stock et des ventes",
        "section" => "Navigation",
        "dashboard" => "Dashboard",
        "low_stock" => "Stock faible",
        "products" => "Produits",
        "categories" => "Catégories",
        "add_product" => "Ajouter un produit",
        "new_sale" => "Nouvelle vente",
        "sales_history" => "Historique des ventes",
        "sales_reports" => "Rapports des ventes",
        "stock_history" => "Historique des mouvements",
        "users" => "Utilisateurs",
        "password" => "Changer le mot de passe",
        "logout" => "Déconnexion",
        "open_menu" => "Ouvrir le menu",
        "navigation" => "Navigation principale"
    ],

    "ar" => [
        "brand" => "إدارة المخزون والمبيعات",
        "section" => "القائمة الرئيسية",
        "dashboard" => "لوحة التحكم",
        "low_stock" => "المخزون المنخفض",
        "products" => "المنتجات",
        "categories" => "الفئات",
        "add_product" => "إضافة منتج",
        "new_sale" => "بيع جديد",
        "sales_history" => "سجل المبيعات",
        "sales_reports" => "تقارير المبيعات",
        "stock_history" => "سجل حركات المخزون",
        "users" => "المستخدمون",
        "password" => "تغيير كلمة المرور",
        "logout" => "تسجيل الخروج",
        "open_menu" => "فتح القائمة",
        "navigation" => "القائمة الرئيسية"
    ]
];

$sidebarText = $sidebarTranslations[$sidebarLang];

/*
|--------------------------------------------------------------------------
| Navigation items
|--------------------------------------------------------------------------
| Paths are relative to the application root.
*/

$sidebarItems = [
    [
        "path" => "admin/index.php",
        "icon" => "⌂",
        "key" => "dashboard"
    ],
    [
        "path" => "admin/low_stock.php",
        "icon" => "⚠",
        "key" => "low_stock"
    ],
    [
        "path" => "products/index.php",
        "icon" => "▦",
        "key" => "products"
    ],
    [
        "path" => "categories/index.php",
        "icon" => "▤",
        "key" => "categories"
    ],
    [
        "path" => "products/create.php",
        "icon" => "+",
        "key" => "add_product"
    ],
    [
        "path" => "vendeur/index.php",
        "icon" => "＋",
        "key" => "new_sale"
    ],
    [
        "path" => "vendeur/history.php",
        "icon" => "◷",
        "key" => "sales_history"
    ],
    [
        "path" => "admin/sales.php",
        "icon" => "▥",
        "key" => "sales_reports"
    ],
    [
        "path" => "stock/history.php",
        "icon" => "⇄",
        "key" => "stock_history"
    ],
    [
        "path" => "admin/add_user.php",
        "icon" => "♙",
        "key" => "users"
    ]
];

/*
|--------------------------------------------------------------------------
| Check active link
|--------------------------------------------------------------------------
*/

$sidebarIsActive = function ($path) use (
    $sidebarUrl,
    $sidebarCurrent
) {
    $target = parse_url($sidebarUrl($path), PHP_URL_PATH);
    $target = rtrim($target, "/");

    return $sidebarCurrent === $target;
};

?>

<style>
:root {
    --ss-sidebar-width: 258px;
    --ss-sidebar-bg: #ffffff;
    --ss-sidebar-muted: #9692a8;
    --ss-sidebar-accent: #6c63ff;
    --ss-sidebar-hover: #f1f0ff;
    --ss-sidebar-text: #555269;
}

.ss-sidebar,
.ss-sidebar * {
    box-sizing: border-box;
}

.ss-sidebar {
    position: fixed;
    inset-block: 0;
    inset-inline-start: 0;
    z-index: 1100;
    width: var(--ss-sidebar-width);
    display: flex;
    flex-direction: column;
    padding: 22px 15px;
    color: var(--ss-sidebar-text);
    background: var(--ss-sidebar-bg);
    border-inline-end: 1px solid #eeeef5;
    box-shadow: 4px 0 22px rgba(20, 20, 45, .05);
    overflow-y: auto;
    transition: transform .25s ease;
}

/* BRAND */

.ss-sidebar-brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 4px 10px 24px;
    margin-bottom: 17px;
    border-bottom: 1px solid #eeeef5;
    color: #302d46;
    text-decoration: none;
}

.ss-sidebar-logo {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    border-radius: 13px;
    background: var(--ss-sidebar-accent);
    color: #ffffff;
    font-size: 23px;
    font-weight: 800;
}

.ss-sidebar-brand strong {
    display: block;
    font-size: 18px;
    letter-spacing: .2px;
}

.ss-sidebar-brand small {
    display: block;
    margin-top: 2px;
    color: var(--ss-sidebar-muted);
    font-size: 11px;
}

/* SECTION */

.ss-sidebar-label {
    padding: 0 11px;
    margin: 3px 0 10px;
    color: var(--ss-sidebar-muted);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.1px;
    text-transform: uppercase;
}

/* NAVIGATION */

.ss-sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.ss-sidebar-link {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 45px;
    padding: 10px 12px;
    border-radius: 10px;
    color: var(--ss-sidebar-text);
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    overflow: hidden;
    transition:
        background .25s ease,
        color .25s ease,
        transform .25s ease,
        box-shadow .25s ease;
}

/* HOVER */

.ss-sidebar-link:hover {
    background: var(--ss-sidebar-hover);
    color: var(--ss-sidebar-accent);
    transform: translateX(4px);
}

[dir="rtl"] .ss-sidebar-link:hover {
    transform: translateX(-4px);
}

/* ACTIVE */

.ss-sidebar-link.active {
    background: var(--ss-sidebar-accent);
    color: #ffffff;
    box-shadow: 0 5px 14px rgba(108, 99, 255, .22);
}

.ss-sidebar-link.active:hover {
    background: #5b52ed;
    color: #ffffff;
}

/* ICON */

.ss-sidebar-icon {
    display: grid;
    place-items: center;
    width: 23px;
    flex: 0 0 23px;
    font-size: 19px;
    line-height: 1;
    transition: transform .25s ease;
}

.ss-sidebar-link:hover .ss-sidebar-icon {
    transform: scale(1.12);
}

/* BOTTOM */

.ss-sidebar-spacer {
    flex: 1;
    min-height: 25px;
}

.ss-sidebar-bottom {
    padding-top: 15px;
    border-top: 1px solid #eeeef5;
}

.ss-sidebar-bottom .ss-sidebar-link.logout {
    color: #dc3545;
}

.ss-sidebar-bottom .ss-sidebar-link.logout:hover {
    background: #fff0f0;
    color: #dc3545;
}

/* CONTENT */

.ss-with-sidebar {
    margin-inline-start: var(--ss-sidebar-width);
    min-height: 100vh;
}

/* MOBILE */

.ss-sidebar-overlay {
    display: none;
}

.ss-sidebar-toggle {
    display: none;
    position: fixed;
    inset-block-start: 14px;
    inset-inline-start: 14px;
    z-index: 1090;
    width: 43px;
    height: 43px;
    border: 1px solid #eeeef5;
    border-radius: 11px;
    background: #ffffff;
    color: var(--ss-sidebar-accent);
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,.08);
}

[dir="rtl"] .ss-sidebar {
    box-shadow: -4px 0 22px rgba(20,20,45,.05);
}

@media (max-width: 900px) {

    .ss-sidebar {
        transform: translateX(-105%);
    }

    [dir="rtl"] .ss-sidebar {
        transform: translateX(105%);
    }

    .ss-sidebar.open {
        transform: translateX(0);
    }

    .ss-sidebar-overlay.show {
        display: block;
        position: fixed;
        inset: 0;
        z-index: 1095;
        background: rgba(0,0,0,.35);
    }

    .ss-sidebar-toggle {
        display: block;
    }

    .ss-with-sidebar {
        margin-inline-start: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .ss-sidebar,
    .ss-sidebar-link,
    .ss-sidebar-icon {
        transition: none !important;
    }
}
</style>

<button
    type="button"
    class="ss-sidebar-toggle"
    id="ssSidebarToggle"
    aria-label="<?= htmlspecialchars($sidebarText["open_menu"], ENT_QUOTES, "UTF-8") ?>"
    aria-expanded="false"
>
    ☰
</button>

<div class="ss-sidebar-overlay" id="ssSidebarOverlay"></div>

<aside
    class="ss-sidebar"
    id="ssSidebar"
    aria-label="<?= htmlspecialchars($sidebarText["navigation"], ENT_QUOTES, "UTF-8") ?>"
>

    <a
        class="ss-sidebar-brand"
        href="<?= htmlspecialchars($sidebarUrl("admin/index.php"), ENT_QUOTES, "UTF-8") ?>"
    >

        <span class="ss-sidebar-logo">S</span>

        <span>
            <strong>SmartStock</strong>
            <small><?= htmlspecialchars($sidebarText["brand"], ENT_QUOTES, "UTF-8") ?></small>
        </span>

    </a>

    <div class="ss-sidebar-label">
        <?= htmlspecialchars($sidebarText["section"], ENT_QUOTES, "UTF-8") ?>
    </div>

    <nav class="ss-sidebar-nav">

        <?php foreach ($sidebarItems as $item): ?>

            <?php $isActive = $sidebarIsActive($item["path"]); ?>

            <a
                class="ss-sidebar-link<?= $isActive ? " active" : "" ?>"
                href="<?= htmlspecialchars($sidebarUrl($item["path"]), ENT_QUOTES, "UTF-8") ?>"
                <?= $isActive ? 'aria-current="page"' : "" ?>
            >

                <span class="ss-sidebar-icon" aria-hidden="true">
                    <?= htmlspecialchars($item["icon"], ENT_QUOTES, "UTF-8") ?>
                </span>

                <span>
                    <?= htmlspecialchars($sidebarText[$item["key"]], ENT_QUOTES, "UTF-8") ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="ss-sidebar-spacer"></div>

    <div class="ss-sidebar-bottom">

        <a
            class="ss-sidebar-link"
            href="<?= htmlspecialchars($sidebarUrl("change_password.php"), ENT_QUOTES, "UTF-8") ?>"
        >
            <span class="ss-sidebar-icon" aria-hidden="true">⚙</span>
            <span><?= htmlspecialchars($sidebarText["password"], ENT_QUOTES, "UTF-8") ?></span>
        </a>

        <a
            class="ss-sidebar-link logout"
            href="<?= htmlspecialchars($sidebarUrl("logout.php"), ENT_QUOTES, "UTF-8") ?>"
        >
            <span class="ss-sidebar-icon" aria-hidden="true">⇥</span>
            <span><?= htmlspecialchars($sidebarText["logout"], ENT_QUOTES, "UTF-8") ?></span>
        </a>

    </div>

</aside>

<script>
(function () {

    const sidebar = document.getElementById("ssSidebar");
    const toggle = document.getElementById("ssSidebarToggle");
    const overlay = document.getElementById("ssSidebarOverlay");

    if (!sidebar || !toggle || !overlay) return;

    function closeSidebar() {
        sidebar.classList.remove("open");
        overlay.classList.remove("show");
        toggle.setAttribute("aria-expanded", "false");
    }

    toggle.addEventListener("click", function () {

        const willOpen = !sidebar.classList.contains("open");

        sidebar.classList.toggle("open", willOpen);
        overlay.classList.toggle("show", willOpen);

        toggle.setAttribute(
            "aria-expanded",
            willOpen ? "true" : "false"
        );

    });

    overlay.addEventListener("click", closeSidebar);

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeSidebar();
        }
    });

    sidebar.querySelectorAll(".ss-sidebar-link").forEach(function (link) {

        link.addEventListener("click", function () {
            if (window.innerWidth <= 900) {
                closeSidebar();
            }
        });

    });

})();
</script>
