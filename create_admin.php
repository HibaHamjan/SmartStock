
<?php
session_start();

require_once "config/database.php";

$message = "";
$error = "";

$adminExists = (int) $pdo
    ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
    ->fetchColumn();

if ($_SERVER["REQUEST_METHOD"] === "POST" && $adminExists === 0) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Requête invalide. Réessayez.";
    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($fullName === "" || $username === "" || $password === "") {
            $error = "Remplissez tous les champs.";
        } elseif (strlen($password) < 8) {
            $error = "Le mot de passe doit contenir au moins 8 caractères.";
        } elseif ($password !== $confirmPassword) {
            $error = "Les mots de passe ne correspondent pas.";
        } else {

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $sql = "INSERT INTO users
                        (username, password_hash, full_name, role)
                        VALUES (?, ?, ?, 'admin')";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $username,
                    $passwordHash,
                    $fullName
                ]);

                $message = "Compte Admin créé avec succès !";
                $adminExists = 1;

            } catch (PDOException $e) {
                $error = "Erreur : ce nom d'utilisateur existe peut-être déjà.";
            }
        }
    }
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer le compte Admin - SmartStock</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f5fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        h2 {
            text-align: center;
            color: #6c63ff;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 20px;
            border: none;
            border-radius: 6px;
            background: #6c63ff;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .message {
            color: green;
            text-align: center;
        }

        .error {
            color: red;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>SmartStock</h2>

    <?php if ($message): ?>

        <p class="message">
            <?= htmlspecialchars($message) ?>
        </p>

        <p>Votre compte administrateur est prêt.</p>

    <?php elseif ($adminExists > 0): ?>

        <p class="message">
            Un compte Admin existe déjà !
        </p>

        <p>La création d'un deuxième compte Admin depuis cette page est désactivée.</p>

    <?php else: ?>

        <p>Créer le premier compte administrateur.</p>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <label>Nom complet</label>
            <input type="text" name="full_name" required>

            <label>Nom d'utilisateur</label>
            <input type="text" name="username" required>

            <label>Mot de passe</label>
            <input type="password" name="password" minlength="8" required>

            <label>Confirmer le mot de passe</label>
            <input type="password" name="confirm_password" minlength="8" required>

            <button type="submit">Créer le compte Admin</button>

        </form>

    <?php endif; ?>

</div>

</body>
</html>
