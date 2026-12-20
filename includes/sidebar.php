<?php
/**
 * SmartStock shared sidebar
 * Include from pages inside /admin/.
 * Requires: $lang ("ar" or "fr").
 */

$sidebarLang = isset($lang) && $lang === "ar" ? "ar" : "fr";
$sidebarIsArabic = $sidebarLang === "ar";
$sidebarCurrent = basename($_SERVER["PHP_SELF"] ?? "index.php");

$sidebarItems = [
    ["file" => "index.php", "icon" => "⌂", "ar" => "لوحة التحكم", "fr" => "Dashboard"],
    ["file" => "low_stock.php", "icon" => "⚠", "ar" => "المخزون المنخفض", "fr" => "Stock faible"],
    ["file" => "../products/index.php", "icon" => "▦", "ar" => "المنتجات", "fr" => "Produits"],
    ["file" => "../categories/index.php", "icon" => "▤", "ar" => "الفئات", "fr" => "Catégories"],
    ["file" => "../products/create.php", "icon" => "+", "ar" => "إضافة منتج", "fr" => "Ajouter un produit"],
    ["file" => "../vendeur/index.php", "icon" => "＋", "ar" => "بيع جديد", "fr" => "Nouvelle vente"],
    ["file" => "../vendeur/history.php", "icon" => "◷", "ar" => "سجل المبيعات", "fr" => "Historique des ventes"],
    ["file" => "sales.php", "icon" => "▥", "ar" => "تقارير المبيعات", "fr" => "Rapports des ventes"],
    ["file" => "../stock/history.php", "icon" => "⇄", "ar" => "سجل المخزون", "fr" => "Historique du stock"],
    ["file" => "../add_user.php", "icon" => "♙", "ar" => "المستخدمون", "fr" => "Utilisateurs"],
];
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
    background: #ffffff;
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

/* SECTION LABEL */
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

/* HOVER MAUVE */
.ss-sidebar-link:hover {
    background: var(--ss-sidebar-hover);
    color: var(--ss-sidebar-accent);
    transform: translateX(4px);
}

[dir="rtl"] .ss-sidebar-link:hover {
    transform: translateX(-4px);
}

/* ACTIVE LINK */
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

/* BOTTOM LINKS */
.ss-sidebar-spacer {
    flex: 1;
    min-height: 25px;
}

.ss-sidebar-bottom {
    padding-top: 15px;
    border-top: 1px solid #eeeef5;
}

.ss-sidebar-bottom .ss-sidebar-link {
    color: var(--ss-sidebar-text);
}

.ss-sidebar-bottom .ss-sidebar-link:hover {
    background: var(--ss-sidebar-hover);
    color: var(--ss-sidebar-accent);
}

.ss-sidebar-bottom .ss-sidebar-link.logout {
    color: #dc3545;
}

.ss-sidebar-bottom .ss-sidebar-link.logout:hover {
    background: #fff0f0;
    color: #dc3545;
}

/* PAGE CONTENT */
.ss-with-sidebar {
    margin-inline-start: var(--ss-sidebar-width);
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

/* RESPONSIVE */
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

/* REDUCED MOTION */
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
    aria-label="<?= $sidebarIsArabic ? 'فتح القائمة' : 'Ouvrir le menu' ?>"
    aria-expanded="false"
>
    ☰
</button>

<div class="ss-sidebar-overlay" id="ssSidebarOverlay"></div>

<aside
    class="ss-sidebar"
    id="ssSidebar"
    aria-label="<?= $sidebarIsArabic ? 'القائمة الجانبية' : 'Navigation principale' ?>"
>

    <!-- BRAND -->
    <a class="ss-sidebar-brand" href="index.php">

        <span class="ss-sidebar-logo">S</span>

        <span>
            <strong>SmartStock</strong>

            <small>
                <?= $sidebarIsArabic
                    ? 'إدارة المخزون والمبيعات'
                    : 'Gestion du stock et des ventes' ?>
            </small>
        </span>

    </a>

    <!-- LABEL -->
    <div class="ss-sidebar-label">
        <?= $sidebarIsArabic ? 'القائمة الرئيسية' : 'Navigation' ?>
    </div>

    <!-- LINKS -->
    <nav class="ss-sidebar-nav">

        <?php foreach ($sidebarItems as $item): ?>

            <?php
                $targetFile = basename(
                    parse_url($item["file"], PHP_URL_PATH) ?: $item["file"]
                );

                $isActive = $sidebarCurrent === $targetFile;
            ?>

            <a
                class="ss-sidebar-link<?= $isActive ? ' active' : '' ?>"
                href="<?= htmlspecialchars($item['file'], ENT_QUOTES, 'UTF-8') ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
            >

                <span class="ss-sidebar-icon" aria-hidden="true">
                    <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>
                </span>

                <span>
                    <?= htmlspecialchars($item[$sidebarLang], ENT_QUOTES, 'UTF-8') ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="ss-sidebar-spacer"></div>

    <!-- BOTTOM LINKS -->
    <div class="ss-sidebar-bottom">

        <a class="ss-sidebar-link" href="../change_password.php">

            <span class="ss-sidebar-icon" aria-hidden="true">⚙</span>

            <span>
                <?= $sidebarIsArabic
                    ? 'تغيير كلمة المرور'
                    : 'Changer le mot de passe' ?>
            </span>

        </a>

        <a class="ss-sidebar-link logout" href="../logout.php">

            <span class="ss-sidebar-icon" aria-hidden="true">⇥</span>

            <span>
                <?= $sidebarIsArabic
                    ? 'تسجيل الخروج'
                    : 'Déconnexion' ?>
            </span>

        </a>

    </div>

</aside>

<script>
(function () {

    const sidebar = document.getElementById('ssSidebar');
    const toggle = document.getElementById('ssSidebarToggle');
    const overlay = document.getElementById('ssSidebarOverlay');

    if (!sidebar || !toggle || !overlay) return;

    function closeSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function () {

        const willOpen = !sidebar.classList.contains('open');

        sidebar.classList.toggle('open', willOpen);
        overlay.classList.toggle('show', willOpen);

        toggle.setAttribute(
            'aria-expanded',
            willOpen ? 'true' : 'false'
        );

    });

    overlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    sidebar.querySelectorAll('.ss-sidebar-link').forEach(function (link) {

        link.addEventListener('click', function () {

            if (window.innerWidth <= 900) {
                closeSidebar();
            }

        });

    });

})();
</script>
