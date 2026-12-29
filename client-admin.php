<?php
require_once 'config.php';
session_start();

// Check if the admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login-admin.php");
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $nom = trim($_POST['nomCl'] ?? '');
    $prenom = trim($_POST['prenomCl'] ?? '');
    $telephone = trim($_POST['telCl'] ?? '');

    if ($nom === '' || $telephone === '') {
        $error = 'Emri dhe telefoni janë të detyrueshëm.';
    } elseif ($action === 'add') {
        $stmt = $pdo->prepare("SELECT idClient FROM client WHERE telCl = ?");
        $stmt->execute([$telephone]);
        if ($stmt->fetch()) {
            $error = 'Ky numër telefoni është përdorur tashmë.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO client (nomCl, prenomCl, telCl) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $prenom, $telephone]);
            $message = 'Klienti u shtua me sukses.';
        }
    } elseif ($action === 'edit') {
        $id = (int) ($_POST['idClient'] ?? 0);
        $stmt = $pdo->prepare("SELECT idClient FROM client WHERE telCl = ? AND idClient != ?");
        $stmt->execute([$telephone, $id]);
        if ($stmt->fetch()) {
            $error = 'Ky numër telefoni është përdorur tashmë.';
        } else {
            $stmt = $pdo->prepare("UPDATE client SET nomCl = ?, prenomCl = ?, telCl = ? WHERE idClient = ?");
            $stmt->execute([$nom, $prenom, $telephone, $id]);
            $message = 'Klienti u përditësua.';
        }
    }
}

if (isset($_GET['delete'])) {
    $clientId = (int) $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM client WHERE idClient = ?");
        $stmt->execute([$clientId]);
        $message = 'Klienti u fshi.';
    } catch (PDOException $e) {
        $error = 'Klienti nuk mund të fshihet sepse ka porosi të lidhura.';
    }
}

// Fetch all clients
$query = "SELECT * FROM client";
$stmt = $pdo->query($query);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Management</title>
    <link rel="stylesheet" href="frontend/css/admin.css">
</head>
<body>
    <div class="sidebar">
        <h2>Admin</h2>
        <nav>
            <a href="admin.php">Home Page</a>
            <a href="client-admin.php">Përdoruesit</a>
            <a href="menu-admin.php">Menuja</a>
            <a href="logout-admin.php">Sign Out</a>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>Menaxhimi i Përdoruesve</h1>
        </header>

        <?php if ($message): ?>
            <p class="success-message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form" id="client-form">
            <input type="hidden" name="action" id="client-action" value="add">
            <input type="hidden" name="idClient" id="client-id" value="">
            <input type="text" name="nomCl" id="client-nom" placeholder="Emri" required>
            <input type="text" name="prenomCl" id="client-prenom" placeholder="Mbiemri">
            <input type="text" name="telCl" id="client-phone" placeholder="Telefoni" required>
            <button type="submit" class="btn" id="client-submit">Shto përdorues</button>
            <button type="button" class="btn" id="client-cancel" onclick="resetClientForm()" style="display:none;">Anulo</button>
        </form>

        <!-- Table of Clients -->
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Emri</th>
                    <th>Mbiemri</th>
                    <th>Telefoni</th>
                    <th>Veprimet</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= htmlspecialchars($client['idClient']) ?></td>
                        <td><?= htmlspecialchars($client['nomCl']) ?></td>
                        <td><?= htmlspecialchars($client['prenomCl']) ?></td>
                        <td><?= htmlspecialchars($client['telCl']) ?></td>
                        <td>
                            <button type="button" class="action-button" onclick='editClient(<?= htmlspecialchars(json_encode($client), ENT_QUOTES, "UTF-8") ?>)'>Ndrysho</button>
                            <a href="client-admin.php?delete=<?= (int) $client['idClient'] ?>" onclick="return confirm('Të fshihet ky përdorues?')">
                                <button type="button" class="action-button danger">Fshi</button>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
<script>
function editClient(client) {
    document.getElementById('client-action').value = 'edit';
    document.getElementById('client-id').value = client.idClient;
    document.getElementById('client-nom').value = client.nomCl;
    document.getElementById('client-prenom').value = client.prenomCl || '';
    document.getElementById('client-phone').value = client.telCl;
    document.getElementById('client-submit').textContent = 'Ruaj ndryshimet';
    document.getElementById('client-cancel').style.display = 'inline-block';
    document.getElementById('client-form').scrollIntoView({behavior: 'smooth'});
}
function resetClientForm() {
    document.getElementById('client-form').reset();
    document.getElementById('client-action').value = 'add';
    document.getElementById('client-id').value = '';
    document.getElementById('client-submit').textContent = 'Shto përdorues';
    document.getElementById('client-cancel').style.display = 'none';
}
</script>
</html>