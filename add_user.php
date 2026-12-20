<?php
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/includes/languages.php";

requireLogin("index.php");

$isArabic = ($lang === "ar");
$dir = $isArabic ? "rtl" : "ltr";

date_default_timezone_set("Africa/Casablanca");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

$tr = [
    "fr" => [
        "title" => "Gestion des employés",
        "description" => "Ajouter et modifier les membres de votre équipe.",
        "add_title" => "Ajouter un employé",
        "list_title" => "Liste des employés",
        "name" => "Nom complet",
        "name_placeholder" => "Saisir le nom complet",
        "password" => "Mot de passe personnel",
        "confirm" => "Confirmer le mot de passe",
        "add" => "Ajouter l'employé",
        "update" => "Enregistrer",
        "edit" => "Modifier le nom",
        "cancel" => "Annuler",
        "back" => "Retour au tableau de bord",
        "active" => "Actif",
        "inactive" => "Inactif",
        "id" => "N°",
        "actions" => "Actions",
        "empty" => "Aucun employé trouvé.",
        "invalid" => "Requête invalide.",
        "required" => "Veuillez saisir le nom.",
        "long" => "Le nom ne doit pas dépasser 100 caractères.",
        "short" => "Le mot de passe doit contenir au moins 8 caractères.",
        "mismatch" => "Les mots de passe ne correspondent pas.",
        "success_add" => "Employé ajouté avec succès.",
        "success_update" => "Nom de l'employé modifié avec succès.",
        "not_found" => "Employé introuvable.",
        "error" => "Une erreur est survenue. Veuillez réessayer.",
        "total" => "Nombre d'employés",
        "new_name" => "Nouveau nom",
        "edit_title" => "Modification du nom",
    ],
    "ar" => [
        "title" => "إدارة الموظفين",
        "description" => "إضافة أعضاء الفريق وتعديل أسمائهم.",
        "add_title" => "إضافة موظف جديد",
        "list_title" => "قائمة الموظفين",
        "name" => "الاسم الكامل",
        "name_placeholder" => "أدخل الاسم الكامل",
        "password" => "كلمة المرور الشخصية",
        "confirm" => "تأكيد كلمة المرور",
        "add" => "إضافة الموظف",
        "update" => "حفظ التعديل",
        "edit" => "تعديل الاسم",
        "cancel" => "إلغاء",
        "back" => "العودة إلى لوحة التحكم",
        "active" => "نشط",
        "inactive" => "غير نشط",
        "id" => "الرقم",
        "actions" => "الإجراءات",
        "empty" => "لا يوجد موظفون.",
        "invalid" => "طلب غير صالح.",
        "required" => "المرجو إدخال الاسم.",
        "long" => "يجب ألا يتجاوز الاسم 100 حرف.",
        "short" => "يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.",
        "mismatch" => "كلمتا المرور غير متطابقتين.",
        "success_add" => "تمت إضافة الموظف بنجاح.",
        "success_update" => "تم تعديل اسم الموظف بنجاح.",
        "not_found" => "الموظف غير موجود.",
        "error" => "وقع خطأ. المرجو المحاولة مرة أخرى.",
        "total" => "عدد الموظفين",
        "new_name" => "الاسم الجديد",
        "edit_title" => "تعديل الاسم",
    ]
];

$t = $tr[$lang] ?? $tr["fr"];

$error = "";
$success = "";
$oldName = "";

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($csrfToken, $token)
    ) {
        $error = $t["invalid"];

    } else {

        $action = $_POST["action"] ?? "";

        try {

            // إضافة موظف جديد
            if ($action === "add") {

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

                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare(
                        "INSERT INTO users (full_name, password_hash, active)
                         VALUES (:name, :password_hash, 1)"
                    );

                    $stmt->execute([
                        ":name" => $name,
                        ":password_hash" => $hash
                    ]);

                    $success = $t["success_add"];
                }

            // تعديل اسم موظف قديم
            } elseif ($action === "update_name") {

                $userId = filter_var(
                    $_POST["user_id"] ?? null,
                    FILTER_VALIDATE_INT
                );

                $newName = $_POST["new_name"] ?? "";
                $newName = is_string($newName) ? trim($newName) : "";

                if (!$userId || $userId < 1) {
                    $error = $t["invalid"];

                } elseif ($newName === "") {
                    $error = $t["required"];

                } elseif (mb_strlen($newName) > 100) {
                    $error = $t["long"];

                } else {

                    $check = $pdo->prepare(
                        "SELECT id FROM users WHERE id = :id LIMIT 1"
                    );

                    $check->execute([":id" => $userId]);

                    if (!$check->fetch(PDO::FETCH_ASSOC)) {
                        $error = $t["not_found"];

                    } else {

                        $update = $pdo->prepare(
                            "UPDATE users
                             SET full_name = :name
                             WHERE id = :id"
                        );

                        $update->execute([
                            ":name" => $newName,
                            ":id" => $userId
                        ]);

                        $success = $t["success_update"];
                    }
                }

            } else {
                $error = $t["invalid"];
            }

        } catch (Throwable $e) {
            error_log("User management error: " . $e->getMessage());
            $error = $t["error"];
        }
    }
}

// جلب جميع الموظفين
try {
    $stmt = $pdo->query(
        "SELECT id, full_name, active
         FROM users
         ORDER BY id DESC"
    );

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log("Users list error: " . $e->getMessage());
    $users = [];
    $error = $t["error"];
}

$totalUsers = count($users);
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, "UTF-8") ?>"
      dir="<?= $dir ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($t["title"]) ?> - SmartStock</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --primary: #6c63ff;
            --primary-dark: #574fe0;
            --background: #f6f7fb;
            --text: #25243a;
            --muted: #77778b;
            --border: #ececf3;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--background);
            color: var(--text);
            font-family: Arial, sans-serif;
            margin: 0;
            text-align: start;
        }

        .page-content {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 24px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 27px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            color: var(--muted);
            margin: 0;
        }

        .content-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 15px rgba(30, 30, 60, 0.04);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }

        .heading-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #f0efff;
            color: var(--primary);
            font-size: 18px;
        }

        .card-heading h2 {
            font-size: 19px;
            font-weight: 700;
            margin: 0;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            min-height: 45px;
            border: 1px solid #e3e3ed;
            border-radius: 9px;
            text-align: start;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.12);
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            border-radius: 9px;
            min-height: 43px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
            border-radius: 8px;
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
        }

        .users-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f0efff;
            color: var(--primary);
            padding: 8px 13px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 14px;
        }

        .table {
            vertical-align: middle;
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8f8fc;
            color: #66657a;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
            padding: 14px;
            border-bottom: 1px solid var(--border);
        }

        .table tbody td {
            padding: 14px;
            border-bottom: 1px solid #f0f0f5;
        }

        .user-name {
            font-weight: 600;
        }

        .status-active {
            background: #e7f8ee;
            color: #18864b;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-inactive {
            background: #fff0f0;
            color: #c03939;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .edit-form {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 260px;
        }

        .edit-form .form-control {
            min-height: 38px;
        }

        .back-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            color: var(--primary-dark);
        }

        .empty-state {
            text-align: center;
            padding: 35px 15px;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 35px;
            color: #c7c4ff;
            margin-bottom: 12px;
        }

        @media (max-width: 768px) {
            .page-content {
                padding: 20px 14px;
            }

            .content-card {
                padding: 18px 14px;
            }

            .page-header h1 {
                font-size: 23px;
            }

            .table-responsive {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/includes/sidebar.php"; ?>

<div class="ss-with-sidebar">
    <main class="page-content">

        <div class="page-header">
            <h1>
                <i class="fa-solid fa-users" style="color:#6c63ff;"></i>
                <?= htmlspecialchars($t["title"], ENT_QUOTES, "UTF-8") ?>
            </h1>

            <p><?= htmlspecialchars($t["description"], ENT_QUOTES, "UTF-8") ?></p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fa-solid fa-circle-check"></i>
                <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- إضافة موظف جديد -->
        <section class="content-card">

            <div class="card-heading">
                <div class="heading-icon">
                    <i class="fa-solid fa-user-plus"></i>
                </div>

                <h2><?= htmlspecialchars($t["add_title"], ENT_QUOTES, "UTF-8") ?></h2>
            </div>

            <form method="POST" action="add_user.php">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

                <input type="hidden" name="action" value="add">

                <div class="mb-3">
                    <label class="form-label">
                        <?= htmlspecialchars($t["name"], ENT_QUOTES, "UTF-8") ?>
                    </label>

                    <input type="text"
                           name="full_name"
                           class="form-control"
                           maxlength="100"
                           placeholder="<?= htmlspecialchars($t["name_placeholder"], ENT_QUOTES, "UTF-8") ?>"
                           required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <?= htmlspecialchars($t["password"], ENT_QUOTES, "UTF-8") ?>
                        </label>

                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="8"
                               autocomplete="new-password"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <?= htmlspecialchars($t["confirm"], ENT_QUOTES, "UTF-8") ?>
                        </label>

                        <input type="password"
                               name="confirm_password"
                               class="form-control"
                               minlength="8"
                               autocomplete="new-password"
                               required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa-solid fa-plus"></i>
                    <?= htmlspecialchars($t["add"], ENT_QUOTES, "UTF-8") ?>
                </button>

            </form>
        </section>

        <!-- قائمة الموظفين وتعديل أسمائهم -->
        <section class="content-card">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                <div class="card-heading mb-0">
                    <div class="heading-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>

                    <h2><?= htmlspecialchars($t["list_title"], ENT_QUOTES, "UTF-8") ?></h2>
                </div>

                <div class="users-count">
                    <i class="fa-solid fa-user-group"></i>
                    <?= htmlspecialchars($t["total"], ENT_QUOTES, "UTF-8") ?>:
                    <?= (int)$totalUsers ?>
                </div>

            </div>

            <?php if (empty($users)): ?>

                <div class="empty-state">
                    <i class="fa-solid fa-users"></i>
                    <p><?= htmlspecialchars($t["empty"], ENT_QUOTES, "UTF-8") ?></p>
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table">

                        <thead>
                            <tr>
                                <th><?= htmlspecialchars($t["id"], ENT_QUOTES, "UTF-8") ?></th>
                                <th><?= htmlspecialchars($t["name"], ENT_QUOTES, "UTF-8") ?></th>
                                <th><?= htmlspecialchars($t["edit_title"], ENT_QUOTES, "UTF-8") ?></th>
                                <th><?= htmlspecialchars($t["actions"], ENT_QUOTES, "UTF-8") ?></th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($users as $user): ?>

                            <tr>
                                <td><?= (int)$user["id"] ?></td>

                                <td>
                                    <div class="user-name">
                                        <?= htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8") ?>
                                    </div>

                                    <div class="mt-2">
                                        <?php if ((int)$user["active"] === 1): ?>
                                            <span class="status-active">
                                                <?= htmlspecialchars($t["active"], ENT_QUOTES, "UTF-8") ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="status-inactive">
                                                <?= htmlspecialchars($t["inactive"], ENT_QUOTES, "UTF-8") ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td colspan="2">

                                    <form method="POST"
                                          action="add_user.php"
                                          class="edit-form">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="update_name">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?= (int)$user["id"] ?>">

                                        <input type="text"
                                               name="new_name"
                                               class="form-control"
                                               maxlength="100"
                                               value="<?= htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8") ?>"
                                               required>

                                        <button type="submit"
                                                class="btn btn-outline-primary btn-sm"
                                                title="<?= htmlspecialchars($t["update"], ENT_QUOTES, "UTF-8") ?>">
                                            <i class="fa-solid fa-floppy-disk"></i>
                                            <?= htmlspecialchars($t["update"], ENT_QUOTES, "UTF-8") ?>
                                        </button>

                                    </form>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            <?php endif; ?>

        </section>

        <div class="mt-3">
            <a href="admin/index.php" class="back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <?= htmlspecialchars($t["back"], ENT_QUOTES, "UTF-8") ?>
            </a>
        </div>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
