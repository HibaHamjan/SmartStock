
<?php

require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/includes/languages.php";

requireLogin("index.php");

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$isArabic = ($lang === "ar");

$tr = [
    "fr" => [
        "title" => "Ajouter un employé",
        "description" => "Ajouter un nouveau membre à votre équipe.",
        "name" => "Nom complet",
        "name_placeholder" => "Saisir le nom complet",
        "password" => "Mot de passe personnel",
        "confirm" => "Confirmer le mot de passe",
        "add" => "Ajouter l'employé",
        "back" => "Retour au tableau de bord",
        "invalid" => "Requête invalide.",
        "required" => "Veuillez saisir le nom.",
        "long" => "Le nom est trop long.",
        "short" => "Le mot de passe doit contenir au moins 8 caractères.",
        "mismatch" => "Les mots de passe ne correspondent pas.",
        "success" => "Employé ajouté avec succès.",
        "error" => "Une erreur est survenue pendant l'ajout."
    ],
    "ar" => [
        "title" => "إضافة موظف",
        "description" => "إضافة عضو جديد إلى فريق العمل.",
        "name" => "الاسم الكامل",
        "name_placeholder" => "أدخل الاسم الكامل",
        "password" => "كلمة المرور الخاصة",
        "confirm" => "تأكيد كلمة المرور",
        "add" => "إضافة الموظف",
        "back" => "العودة إلى لوحة التحكم",
        "invalid" => "طلب غير صالح.",
        "required" => "المرجو إدخال الاسم.",
        "long" => "الاسم طويل جداً.",
        "short" => "يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.",
        "mismatch" => "كلمتا المرور غير متطابقتين.",
        "success" => "تمت إضافة الموظف بنجاح.",
        "error" => "وقع خطأ أثناء إضافة الموظف."
    ]
];

$t = $tr[$lang] ?? $tr["fr"];

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $error = $t["invalid"];

    } else {

        $name = $_POST["full_name"] ?? "";
        $password = $_POST["password"] ?? "";
        $confirm = $_POST["confirm_password"] ?? "";

        $name = is_string($name) ? trim($name) : "";

        if ($name === "") {
            $error = $t["required"];

        } elseif (mb_strlen($name) > 100) {
            $error = $t["long"];

        } elseif (!is_string($password) || strlen($password) < 8) {
            $error = $t["short"];

        } elseif (!is_string($confirm) || $password !== $confirm) {
            $error = $t["mismatch"];

        } else {

            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, password_hash, active)
                     VALUES (?, ?, 1)"
                );

                $stmt->execute([$name, $hash]);

                $success = $t["success"];

            } catch (Throwable $e) {
                $error = $t["error"];
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>"
      dir="<?= htmlspecialchars($direction) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($t["title"]) ?> - SmartStock</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
            font-family: Arial, sans-serif;
        }

        .main-container {
            max-width: 600px;
            margin: 60px auto;
            padding: 20px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
        }

        .btn-primary {
            background: #6c63ff;
            border-color: #6c63ff;
        }

        .btn-primary:hover {
            background: #574fe0;
            border-color: #574fe0;
        }

        .form-control {
            text-align: inherit;
        }
    </style>
</head>

<body>

<div class="container main-container">

    <div class="form-card">

        <h2 class="mb-2"><?= htmlspecialchars($t["title"]) ?></h2>

        <p class="text-muted mb-4">
            <?= htmlspecialchars($t["description"]) ?>
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="mb-3">
                <label class="form-label">
                    <?= htmlspecialchars($t["name"]) ?>
                </label>

                <input
                    type="text"
                    name="full_name"
                    class="form-control"
                    maxlength="100"
                    placeholder="<?= htmlspecialchars($t["name_placeholder"]) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">
                    <?= htmlspecialchars($t["password"]) ?>
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="mb-4">
                <label class="form-label">
                    <?= htmlspecialchars($t["confirm"]) ?>
                </label>

                <input
                    type="password"
                    name="confirm_password"
                    class="form-control"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <?= htmlspecialchars($t["add"]) ?>
            </button>

        </form>

        <div class="mt-4">
            <a href="admin/index.php" class="text-decoration-none">
                ← <?= htmlspecialchars($t["back"]) ?>
            </a>
        </div>

    </div>

</div>

</body>
</html>
