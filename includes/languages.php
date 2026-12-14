<?php

$translations = [
    "fr" => [
        "app_name" => "SmartStock",
        "welcome" => "Bienvenue sur SmartStock",
        "login" => "Connexion",
        "logout" => "Déconnexion",
        "password" => "Mot de passe commun",
        "confirm_password" => "Confirmer le mot de passe",
        "create_space" => "Créer mon espace",
        "first_setup" => "Première configuration",
        "employees_names" => "Noms des employés",
        "choose_employee" => "Choisir votre nom",
        "continue" => "Continuer",
        "dashboard" => "Tableau de bord",
        "products" => "Produits",
        "stock" => "Stock",
        "sales" => "Ventes",
        "expenses" => "Dépenses",
        "employees" => "Employés",
        "add_employee" => "Ajouter un employé",
        "full_name" => "Nom complet",
        "save" => "Enregistrer",
        "cancel" => "Annuler",
        "search" => "Rechercher",
        "settings" => "Paramètres",
        "low_stock" => "Stock faible",
        "total_sales" => "Total des ventes",
        "available_products" => "Produits disponibles",
        "language" => "Langue",
        "welcome_message" => "Bienvenue dans votre espace de gestion.",
        "wrong_password" => "Mot de passe incorrect.",
        "invalid_request" => "Requête invalide.",
        "employee_added" => "Employé ajouté avec succès.",
        "configure_message" => "Configurez votre espace de gestion pour commencer.",
        "create_password" => "Créer un mot de passe",
"employee_example" => "Exemple : Ahmed, Sara, Youssef",
"welcome_back" => "Bon retour !",
"login_message" => "Connectez-vous pour accéder à votre espace SmartStock.",
"enter_password" => "Saisir le mot de passe",
"select_profile" => "Sélectionnez votre profil.",
"choose_employee_option" => "Choisir un employé",
"no_employee" => "Aucun employé actif. Ajoutez un employé pour continuer.",
"setup_success" => "Configuration terminée. Vous pouvez vous connecter.",
"setup_error" => "Erreur pendant la configuration.",
"password_short" => "Le mot de passe doit contenir au moins 8 caractères.",
"password_mismatch" => "Les mots de passe ne correspondent pas.",
"add_one_employee" => "Ajoutez au moins un nom d'employé.",
"employee_name_long" => "Un nom dépasse 100 caractères.",
"already_configured" => "Application déjà configurée.",
"footer" => "Gestion simple et intelligente"
    ],

    "ar" => [
        "app_name" => "سمارت ستوك",
        "welcome" => "مرحباً بك في سمارت ستوك",
        "login" => "تسجيل الدخول",
        "logout" => "تسجيل الخروج",
        "password" => "كلمة المرور المشتركة",
        "confirm_password" => "تأكيد كلمة المرور",
        "create_space" => "إنشاء مساحة العمل",
        "first_setup" => "الإعداد الأول",
        "employees_names" => "أسماء الموظفين",
        "choose_employee" => "اختر اسمك",
        "continue" => "متابعة",
        "dashboard" => "لوحة التحكم",
        "products" => "المنتجات",
        "stock" => "المخزون",
        "sales" => "المبيعات",
        "expenses" => "المصاريف",
        "employees" => "الموظفون",
        "add_employee" => "إضافة موظف",
        "full_name" => "الاسم الكامل",
        "save" => "حفظ",
        "cancel" => "إلغاء",
        "search" => "بحث",
        "settings" => "الإعدادات",
        "low_stock" => "مخزون منخفض",
        "total_sales" => "إجمالي المبيعات",
        "available_products" => "المنتجات المتوفرة",
        "language" => "اللغة",
        "welcome_message" => "مرحباً بك في مساحة إدارة المخزون.",
        "wrong_password" => "كلمة المرور غير صحيحة.",
        "invalid_request" => "طلب غير صالح.",
        "employee_added" => "تمت إضافة الموظف بنجاح.",
        "configure_message" => "قم بإعداد مساحة العمل الخاصة بك للبدء.",
"create_password" => "إنشاء كلمة مرور",
"employee_example" => "مثال: أحمد، سارة، يوسف",
"welcome_back" => "مرحباً بعودتك!",
"login_message" => "سجّل الدخول للوصول إلى مساحة SmartStock.",
"enter_password" => "أدخل كلمة المرور",
"select_profile" => "اختر ملفك الشخصي.",
"choose_employee_option" => "اختر موظفاً",
"no_employee" => "لا يوجد موظفون نشطون. أضف موظفاً للمتابعة.",
"setup_success" => "اكتمل الإعداد. يمكنك الآن تسجيل الدخول.",
"setup_error" => "حدث خطأ أثناء الإعداد.",
"password_short" => "يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.",
"password_mismatch" => "كلمتا المرور غير متطابقتين.",
"add_one_employee" => "أضف اسماً واحداً على الأقل من أسماء الموظفين.",
"employee_name_long" => "أحد الأسماء يتجاوز 100 حرف.",
"already_configured" => "تم إعداد التطبيق مسبقاً.",
"footer" => "إدارة بسيطة وذكية"
        
    ]
];

$supportedLanguages = ["fr", "ar"];

if (
    isset($_GET["lang"]) &&
    in_array($_GET["lang"], $supportedLanguages, true)
) {
    $selectedLanguage = $_GET["lang"];

    $_SESSION["language"] = $selectedLanguage;

    setcookie("smartstock_lang", $selectedLanguage, [
        "expires" => time() + (365 * 24 * 60 * 60),
        "path" => "/SmartStock/",
        "samesite" => "Lax",
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) &&
                    $_SERVER["HTTPS"] !== "off"
    ]);
}

$lang = $_SESSION["language"]
    ?? $_COOKIE["smartstock_lang"]
    ?? "fr";

if (!in_array($lang, $supportedLanguages, true)) {
    $lang = "fr";
}

$direction = $lang === "ar" ? "rtl" : "ltr";

function t(string $key): string
{
    global $translations, $lang;

    return $translations[$lang][$key]
        ?? $translations["fr"][$key]
        ?? $key;
}