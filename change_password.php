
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
        "title" => "Changer mon mot de passe",
        "description" => "Choisissez un mot de passe personnel.",
        "current" => "Mot de passe actuel",
        "new" => "Nouveau mot de passe",
        "confirm" => "Confirmer le nouveau mot de passe",
        "save" => "Enregistrer",
        "back" => "Retour au tableau de bord",
        "invalid" => "Requête invalide.",
        "current_error" => "Le mot de passe actuel est incorrect.",
        "short" => "Le nouveau mot de passe doit contenir au moins 8 caractères.",
        "mismatch" => "Les mots de passe ne correspondent pas.",
        "success" => "Votre mot de passe a été modifié avec succès."
    ],
    "ar" => [
        "title" => "تغيير كلمة المرور",
        "description" => "اختَر كلمة مرور شخصية لحسابك.",
        "current" => "كلمة المرور الحالية",
        "new" => "كلمة المرور الجديدة",
        "confirm" => "تأكيد كلمة المرور الجديدة",
        "save" => "حفظ التغييرات",
        "back" => "العودة إلى لوحة التحكم",
        "invalid" => "طلب غير صالح.",
        "current_error" => "كلمة المرور الحالية غير صحيحة.",
        "short" => "يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل.",
        "mismatch" => "كلمتا المرور غير متطابقتين.",
        "success" => "تم تغيير كلمة المرور بنجاح."
    ]
];

$t = $tr[$lang] ?? $tr["fr"];

$error = "";
$success = "";

$userId = (int) $_SESSION["user_id"];
$hasPassword = userHasPassword($userId);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $error = $t["invalid"];

    } elseif (
        !is_string($currentPassword) ||
        !verifyUserPassword($userId, $currentPassword)
    ) {
        $error = $t["current_error"];

    } elseif (
        !is_string($newPassword) ||
        strlen($newPassword) < 8
    ) {
        $error = $t["short"];

    } elseif (
        !is_string($confirmPassword) ||
        $newPassword !== $confirmPassword
    ) {
        $error = $t["mismatch"];

    } else {

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "UPDATE users
             SET password_hash = ?
             WHERE id = ? AND active = 1"
        );

        $stmt->execute([$hash, $userId]);

        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        $hasPassword = true;
        $success = $t["success"];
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
                    <?= htmlspecialchars($t["current"]) ?>
                </label>

                <input
                    type="password"
                    name="current_password"
                    class="form-control"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">
                    <?= htmlspecialchars($t["new"]) ?>
                </label>

                <input
                    type="password"
                    name="new_password"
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
                <?= htmlspecialchars($t["save"]) ?>
            </button>

        </form>

        <?php if ($hasPassword): ?>
            <div class="mt-4">
                <a href="admin/index.php" class="text-decoration-none">
                    ← <?= htmlspecialchars($t["back"]) ?>
                </a>
            </div>
        <?php endif; ?>

    </div>

</div>

</body>
</html>
