
<?php

require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/includes/languages.php";

$error = "";
$success = "";

$passwordConfigured = isAppPasswordConfigured();
$users = getActiveUsers();

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $error = t("invalid_request");

    } elseif (!$passwordConfigured) {

        // Première configuration de SmartStock

        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";
        $namesText = $_POST["employee_names"] ?? "";

        if (!is_string($namesText)) {
            $namesText = "";
        }

        $names = array_filter(
            array_map(
                "trim",
                preg_split("/[\r\n,]+/", $namesText) ?: []
            ),
            function ($name) {
                return $name !== "";
            }
        );

        $names = array_values($names);

        if (!is_string($password) || strlen($password) < 8) {

            $error = t("password_short");

        } elseif (
            !is_string($confirmPassword) ||
            $password !== $confirmPassword
        ) {

            $error = t("password_mismatch");

        } elseif (count($names) === 0) {

            $error = t("add_one_employee");

        } else {

            try {

                $pdo->beginTransaction();

                $check = $pdo->prepare(
                    "SELECT setting_value
                     FROM app_settings
                     WHERE setting_key = ?
                     FOR UPDATE"
                );

                $check->execute(["shared_password_hash"]);

                if ($check->fetchColumn() !== false) {
                    throw new RuntimeException("already_configured");
                }

                foreach ($names as $name) {

                    if (mb_strlen($name) > 100) {
                        throw new RuntimeException("employee_name_long");
                    }
                }

                // Mot de passe partagé initial
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO app_settings (setting_key, setting_value)
                     VALUES (?, ?)"
                );

                $stmt->execute([
                    "shared_password_hash",
                    $hash
                ]);

                // Les premiers employés n'ont pas encore de mot de passe personnel
                $insertUser = $pdo->prepare(
                    "INSERT INTO users (full_name, active)
                     VALUES (?, 1)"
                );

                foreach ($names as $name) {
                    $insertUser->execute([$name]);
                }

                $pdo->commit();

                header("Location: index.php?setup=success");
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($e instanceof RuntimeException) {
                    $error = t($e->getMessage());
                } else {
                    $error = t("setup_error");
                }
            }
        }

    } else {

        // Connexion avec le compte de l'employé

        $password = $_POST["password"] ?? "";

        $userId = filter_var(
            $_POST["user_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if (!$userId || $userId <= 0) {

            $error = $lang === "ar"
                ? "المرجو اختيار اسم الموظف."
                : "Veuillez choisir votre nom.";

        } elseif (
            !is_string($password) ||
            !verifyUserPassword((int) $userId, $password)
        ) {

            $error = t("wrong_password");

        } elseif (!setCurrentUser((int) $userId)) {

            $error = t("invalid_request");

        } else {

            unset($_SESSION["password_verified"]);

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            // Premier accès d'un ancien employé :
            // il doit créer son mot de passe personnel.
            if (!userHasPassword((int) $userId)) {

                header("Location: change_password.php?first=1");
                exit;
            }

            header("Location: admin/index.php");
            exit;
        }
    }
}

// Message après la première configuration
if (
    isset($_GET["setup"]) &&
    $_GET["setup"] === "success"
) {
    $success = t("setup_success");
}

$passwordConfigured = isAppPasswordConfigured();
$users = getActiveUsers();

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, "UTF-8") ?>"
      dir="<?= htmlspecialchars($direction, ENT_QUOTES, "UTF-8") ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SmartStock | <?= htmlspecialchars(t("welcome")) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="auth-page">

    <div class="auth-card">

        <!-- Choix de langue -->
        <div class="language-switcher">

            <a href="?lang=fr"
               class="<?= $lang === "fr" ? "active" : "" ?>">
                FR
            </a>

            <a href="?lang=ar"
               class="<?= $lang === "ar" ? "active" : "" ?>">
                العربية
            </a>

        </div>

        <!-- Logo -->
        <div class="logo">

            <div class="logo-icon">S</div>

            <h1>SmartStock</h1>

        </div>

        <!-- Messages -->
        <?php if ($error): ?>

            <div class="alert alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <?php if ($success): ?>

            <div class="alert alert-success">
                <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>


        <?php if (!$passwordConfigured): ?>

            <!-- Première configuration -->

            <h2><?= htmlspecialchars(t("welcome")) ?></h2>

            <p class="subtitle">
                <?= htmlspecialchars(t("configure_message")) ?>
            </p>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                >

                <div class="form-group">

                    <label>
                        <?= htmlspecialchars(t("password")) ?>
                    </label>

                    <input
                        type="password"
                        name="password"
                        placeholder="<?= htmlspecialchars(t("create_password")) ?>"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>
                        <?= htmlspecialchars(t("confirm_password")) ?>
                    </label>

                    <input
                        type="password"
                        name="confirm_password"
                        placeholder="<?= htmlspecialchars(t("confirm_password")) ?>"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>
                        <?= htmlspecialchars(t("employees_names")) ?>
                    </label>

                    <textarea
                        name="employee_names"
                        rows="4"
                        placeholder="<?= htmlspecialchars(t("employee_example")) ?>"
                        required
                    ></textarea>

                </div>

                <button type="submit">
                    <?= htmlspecialchars(t("create_space")) ?>
                </button>

            </form>


        <?php else: ?>

            <!-- Connexion -->

            <h2><?= htmlspecialchars(t("welcome_back")) ?></h2>

            <p class="subtitle">
                <?= htmlspecialchars(t("login_message")) ?>
            </p>

            <?php if (count($users) > 0): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                    >

                    <div class="form-group">

                        <label>
                            <?= htmlspecialchars(t("choose_employee")) ?>
                        </label>

                        <select name="user_id" required>

                            <option value="">
                                <?= htmlspecialchars(t("choose_employee_option")) ?>
                            </option>

                            <?php foreach ($users as $user): ?>

                                <option value="<?= (int) $user["id"] ?>">
                                    <?= htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8") ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>
                            <?= htmlspecialchars(t("password")) ?>
                        </label>

                        <input
                            type="password"
                            name="password"
                            placeholder="<?= htmlspecialchars(t("enter_password")) ?>"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                    <button type="submit">
                        <?= htmlspecialchars(t("login")) ?>
                    </button>

                </form>

            <?php else: ?>

                <div class="alert alert-error">
                    <?= htmlspecialchars(t("no_employee")) ?>
                </div>

            <?php endif; ?>

        <?php endif; ?>


        <!-- Footer -->
        <p style="text-align:center; color:#85899c; font-size:12px; margin-top:28px;">

            SmartStock &copy; 2026 —

            <?= htmlspecialchars(t("footer")) ?>

        </p>

    </div>

</div>

</body>
</html>
