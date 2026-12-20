
<?php
/**
 * SmartStock shared sidebar
 * Include this file from pages inside /admin/.
 * Requires: $lang ("ar" or "fr").
 */

$sidebarLang = isset($lang) && $lang === "ar" ? "ar" : "fr";
$sidebarIsArabic = $sidebarLang === "ar";
$sidebarCurrent = basename($_SERVER["PHP_SELF"] ?? "index.php");

$sidebarItems = [
    ["file" => "index.php", "icon" => "⌂", "ar" => "لوحة التحكم", "fr" => "Dashboard"],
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
    --ss-sidebar-bg: #17172b;
    --ss-sidebar-muted: #a9a9c2;
    --ss-sidebar-accent: #6c63ff;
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
    color: #fff;
    background: var(--ss-sidebar-bg);
    box-shadow: 4px 0 22px rgba(20, 20, 45, .12);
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
    border-bottom: 1px solid rgba(255,255,255,.10);
    color: #fff;
    text-decoration: none;
}

.ss-sidebar-logo {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: var(--ss-sidebar-accent);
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
    color: #d9d9e8;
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

/* حركة الرابط عند المرور */
.ss-sidebar-link:hover {
    background: rgba(255, 255, 255, .09);
    color: #fff;
    transform: translateX(4px);
}

/* الحركة في اللغة العربية */
[dir="rtl"] .ss-sidebar-link:hover {
    transform: translateX(-4px);
}

/* الرابط النشط */
.ss-sidebar-link.active {
    background: var(--ss-sidebar-accent);
    color: #fff;
    box-shadow: 0 5px 14px rgba(108, 99, 255, .25);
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

/* تكبير الأيقونة قليلاً */
.ss-sidebar-link:hover .ss-sidebar-icon {
    transform: scale(1.12);
}

.ss-sidebar-link.active .ss-sidebar-icon {
    transform: scale(1.05);
}

/* BOTTOM LINKS */
.ss-sidebar-spacer {
    flex: 1;
    min-height: 25px;
}

.ss-sidebar-bottom {
    padding-top: 15px;
    border-top: 1px solid rgba(255,255,255,.10);
}

.ss-sidebar-bottom .ss-sidebar-link {
    color: #c7c7d8;
}

.ss-sidebar-bottom .ss-sidebar-link.logout {
    color: #ff9b9b;
}

.ss-sidebar-bottom .ss-sidebar-link.logout:hover {
    background: rgba(220, 53, 69, .14);
    color: #ff9b9b;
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
    border: 0;
    border-radius: 11px;
    background: var(--ss-sidebar-bg);
    color: #fff;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,.15);
}

[dir="rtl"] .ss-sidebar {
    box-shadow: -4px 0 22px rgba(20,20,45,.12);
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
        background: rgba(0,0,0,.42);
    }

    .ss-sidebar-toggle {
        display: block;
    }

    .ss-with-sidebar {
        margin-inline-start: 0;
    }
}

/* تقليل الحركة لمن يفضل ذلك */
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

    <!-- NAVIGATION LABEL -->
    <div class="ss-sidebar-label">
        <?= $sidebarIsArabic ? 'القائمة الرئيسية' : 'Navigation' ?>
    </div>

    <!-- NAVIGATION LINKS -->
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

    // إغلاق القائمة بعد اختيار صفحة في الهاتف
    sidebar.querySelectorAll('.ss-sidebar-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 900) {
                closeSidebar();
            }
        });
    });
})();
</script>
