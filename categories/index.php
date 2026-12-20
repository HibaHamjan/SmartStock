<?php
require_once __DIR__ . "/../config/auth.php";
requireLogin("../index.php");
require_once __DIR__ . "/../includes/languages.php";
 require_once __DIR__ . "/../includes/sidebar.php"; 

$isArabic = $lang === "ar";

$messages = [
    "fr" => [
        "title" => "Gestion des catégories",
        "description" => "Ajouter et organiser les catégories des produits.",
        "dashboard" => "Tableau de bord",
        "add_category" => "Ajouter une catégorie",
        "edit_category" => "Modifier la catégorie",
        "category_name" => "Nom de la catégorie",
        "placeholder" => "Exemple : Vêtements",
        "save" => "Enregistrer",
        "add" => "Ajouter",
        "cancel" => "Annuler",
        "list" => "Liste des catégories",
        "categories" => "catégories",
        "empty" => "Aucune catégorie enregistrée",
        "empty_help" => "Ajoutez votre première catégorie.",
        "id" => "ID",
        "name" => "Nom",
        "product_count" => "Nombre de produits",
        "actions" => "Actions",
        "edit" => "Modifier",
        "delete" => "Supprimer",
        "confirm_delete" => "Voulez-vous vraiment supprimer cette catégorie ?",
        "used" => "Catégorie utilisée par des produits",
        "invalid_request" => "Requête invalide. Actualisez la page.",
        "required" => "Le nom de la catégorie est obligatoire.",
        "too_long" => "Le nom ne doit pas dépasser 100 caractères.",
        "invalid_data" => "Données invalides.",
        "invalid_category" => "Catégorie invalide.",
        "in_use" => "Impossible de supprimer cette catégorie : elle est utilisée par des produits.",
        "duplicate" => "Cette catégorie existe déjà.",
        "error" => "Une erreur est survenue. Réessayez.",
        "added_success" => "Catégorie ajoutée avec succès.",
        "updated_success" => "Catégorie modifiée avec succès.",
        "deleted_success" => "Catégorie supprimée avec succès."
    ],

    "ar" => [
        "title" => "إدارة الفئات",
        "description" => "إضافة وتنظيم فئات المنتجات.",
        "dashboard" => "لوحة التحكم",
        "add_category" => "إضافة فئة",
        "edit_category" => "تعديل الفئة",
        "category_name" => "اسم الفئة",
        "placeholder" => "مثال: الملابس",
        "save" => "حفظ",
        "add" => "إضافة",
        "cancel" => "إلغاء",
        "list" => "قائمة الفئات",
        "categories" => "فئات",
        "empty" => "لا توجد فئات مسجلة",
        "empty_help" => "أضف أول فئة للمنتجات.",
        "id" => "الرقم",
        "name" => "الاسم",
        "product_count" => "عدد المنتجات",
        "actions" => "الإجراءات",
        "edit" => "تعديل",
        "delete" => "حذف",
        "confirm_delete" => "هل تريد حقاً حذف هذه الفئة؟",
        "used" => "هذه الفئة مرتبطة بمنتجات",
        "invalid_request" => "طلب غير صالح. يرجى تحديث الصفحة.",
        "required" => "اسم الفئة مطلوب.",
        "too_long" => "يجب ألا يتجاوز اسم الفئة 100 حرف.",
        "invalid_data" => "البيانات غير صالحة.",
        "invalid_category" => "الفئة غير صالحة.",
        "in_use" => "لا يمكن حذف هذه الفئة لأنها مرتبطة بمنتجات.",
        "duplicate" => "هذه الفئة موجودة بالفعل.",
        "error" => "حدث خطأ. يرجى المحاولة مرة أخرى.",
        "added_success" => "تمت إضافة الفئة بنجاح.",
        "updated_success" => "تم تعديل الفئة بنجاح.",
        "deleted_success" => "تم حذف الفئة بنجاح."
    ]
];

$tr = $messages[$lang];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";
$editCategory = null;

// Traitement des formulaires
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = $tr["invalid_request"];

    } else {

        $action = $_POST["action"] ?? "";

        try {

            // Ajouter une catégorie
            if ($action === "add") {

                $name = trim($_POST["name"] ?? "");

                if ($name === "") {
                    $error = $tr["required"];

                } elseif (mb_strlen($name) > 100) {
                    $error = $tr["too_long"];

                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO categories (name) VALUES (:name)"
                    );

                    $stmt->execute([":name" => $name]);

                    header("Location: index.php?success=added");
                    exit;
                }
            }

            // Modifier une catégorie
            elseif ($action === "edit") {

                $id = (int) ($_POST["id"] ?? 0);
                $name = trim($_POST["name"] ?? "");

                if ($id <= 0 || $name === "") {
                    $error = $tr["invalid_data"];

                } elseif (mb_strlen($name) > 100) {
                    $error = $tr["too_long"];

                } else {
                    $stmt = $pdo->prepare("
                        UPDATE categories
                        SET name = :name
                        WHERE id = :id
                    ");

                    $stmt->execute([
                        ":name" => $name,
                        ":id" => $id
                    ]);

                    header("Location: index.php?success=updated");
                    exit;
                }
            }

            // Supprimer une catégorie
            elseif ($action === "delete") {

                $id = (int) ($_POST["id"] ?? 0);

                if ($id <= 0) {
                    $error = $tr["invalid_category"];

                } else {

                    $check = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM products
                        WHERE category_id = :id
                    ");

                    $check->execute([":id" => $id]);

                    $productCount = (int) $check->fetchColumn();

                    if ($productCount > 0) {
                        $error = $tr["in_use"];

                    } else {
                        $delete = $pdo->prepare("
                            DELETE FROM categories
                            WHERE id = :id
                        ");

                        $delete->execute([":id" => $id]);

                        header("Location: index.php?success=deleted");
                        exit;
                    }
                }
            }

        } catch (PDOException $e) {

            if ($e->getCode() === "23000") {
                $error = $tr["duplicate"];
            } else {
                error_log($e->getMessage());
                $error = $tr["error"];
            }
        }
    }
}

// Messages de confirmation
$successMessages = [
    "added" => $tr["added_success"],
    "updated" => $tr["updated_success"],
    "deleted" => $tr["deleted_success"]
];

$successKey = $_GET["success"] ?? "";

if (isset($successMessages[$successKey])) {
    $success = $successMessages[$successKey];
}

// Récupérer la catégorie à modifier
$editId = (int) ($_GET["edit"] ?? 0);

if ($editId > 0) {
    $stmt = $pdo->prepare("
        SELECT id, name
        FROM categories
        WHERE id = :id
    ");

    $stmt->execute([":id" => $editId]);
    $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Liste des catégories et nombre de produits
$stmt = $pdo->query("
    SELECT
        c.id,
        c.name,
        COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.name ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($direction) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($tr["title"]) ?> - SmartStock</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
            direction: <?= $isArabic ? "rtl" : "ltr" ?>;
            text-align: <?= $isArabic ? "right" : "left" ?>;
        }

        .container-main {
            max-width: 1050px;
            margin: 35px auto;
            padding: 0 15px;
        }

        .main-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .purple {
            background: #6c63ff;
            color: white;
        }

        .purple:hover {
            background: #574fe0;
            color: white;
        }

        .table th {
            background: #f1f0ff;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .actions-container {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        @media (max-width: 576px) {
            .main-card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<div class="container-main">
    <div class="ss-with-sidebar">


    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h2 class="fw-bold"><?= htmlspecialchars($tr["title"]) ?></h2>

            <p class="text-muted mb-0">
                <?= htmlspecialchars($tr["description"]) ?>
            </p>
        </div>

        <a href="../admin/index.php" class="btn btn-outline-secondary">
            <?= htmlspecialchars($tr["dashboard"]) ?>
        </a>

    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="main-card mb-4">

        <h5 class="fw-bold mb-3">
            <?= htmlspecialchars(
                $editCategory ? $tr["edit_category"] : $tr["add_category"]
            ) ?>
        </h5>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <?php if ($editCategory): ?>
                <input type="hidden" name="action" value="edit">
                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $editCategory["id"] ?>"
                >
            <?php else: ?>
                <input type="hidden" name="action" value="add">
            <?php endif; ?>

            <div class="row g-3 align-items-end">

                <div class="col-md-8">

                    <label class="form-label">
                        <?= htmlspecialchars($tr["category_name"]) ?>
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        maxlength="100"
                        required
                        placeholder="<?= htmlspecialchars($tr["placeholder"]) ?>"
                        value="<?= htmlspecialchars($editCategory["name"] ?? "") ?>"
                    >

                </div>

                <div class="col-md-4 d-flex gap-2">

                    <button type="submit" class="btn purple flex-grow-1">
                        <?= htmlspecialchars(
                            $editCategory ? $tr["save"] : $tr["add"]
                        ) ?>
                    </button>

                    <?php if ($editCategory): ?>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <?= htmlspecialchars($tr["cancel"]) ?>
                        </a>
                    <?php endif; ?>

                </div>

            </div>
        </form>

    </div>

    <div class="main-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <h5 class="fw-bold mb-0">
                <?= htmlspecialchars($tr["list"]) ?>
            </h5>

            <span class="badge text-bg-primary">
                <?= count($categories) ?>
                <?= htmlspecialchars($tr["categories"]) ?>
            </span>

        </div>

        <?php if (empty($categories)): ?>

            <div class="text-center py-5">

                <h6><?= htmlspecialchars($tr["empty"]) ?></h6>

                <p class="text-muted">
                    <?= htmlspecialchars($tr["empty_help"]) ?>
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr["id"]) ?></th>
                            <th><?= htmlspecialchars($tr["name"]) ?></th>
                            <th><?= htmlspecialchars($tr["product_count"]) ?></th>
                            <th><?= htmlspecialchars($tr["actions"]) ?></th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td><?= (int) $category["id"] ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($category["name"]) ?>
                                </strong>
                            </td>

                            <td>
                                <?= (int) $category["product_count"] ?>
                            </td>

                            <td>

                                <div class="actions-container">

                                    <a
                                        href="index.php?edit=<?= (int) $category["id"] ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        <?= htmlspecialchars($tr["edit"]) ?>
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm(<?= htmlspecialchars(json_encode($tr["confirm_delete"], JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8") ?>);"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                        >

                                        <input type="hidden" name="action" value="delete">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $category["id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            <?= (int) $category["product_count"] > 0
                                                ? "disabled title='" . htmlspecialchars($tr["used"], ENT_QUOTES, "UTF-8") . "'"
                                                : "" ?>
                                        >
                                            <?= htmlspecialchars($tr["delete"]) ?>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>
    
</div>
</div>

</body>
</html>
