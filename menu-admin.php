<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login-admin.php");
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['nomPlat'] ?? '');
    $category = trim($_POST['categoriePlat'] ?? '');
    $cuisine = trim($_POST['TypeCuisine'] ?? '');
    $price = trim($_POST['prix'] ?? '');
    $image = trim($_POST['image'] ?? '');

    if ($name === '' || $category === '' || $cuisine === '' || $price === '' || $image === '') {
        $error = 'Plotëso të gjitha fushat e produktit.';
    } elseif (!is_numeric($price) || (float) $price < 0) {
        $error = 'Çmimi duhet të jetë një numër pozitiv.';
    } elseif ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO plat (nomPlat, categoriePlat, TypeCuisine, prix, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category, $cuisine, $price, $image]);
        $message = 'Produkti u shtua në menu.';
    } elseif ($action === 'edit') {
        $id = (int) ($_POST['idPlat'] ?? 0);
        $stmt = $pdo->prepare("UPDATE plat SET nomPlat = ?, categoriePlat = ?, TypeCuisine = ?, prix = ?, image = ? WHERE idPlat = ?");
        $stmt->execute([$name, $category, $cuisine, $price, $image, $id]);
        $message = 'Produkti u përditësua.';
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM plat WHERE idPlat = ?");
        $stmt->execute([$id]);
        $message = 'Produkti u fshi nga menuja.';
    } catch (PDOException $e) {
        $error = 'Produkti nuk mund të fshihet sepse përdoret në porosi.';
    }
}

$stmt = $pdo->query("SELECT * FROM plat ORDER BY idPlat DESC");
$plats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menaxhimi i Menusë</title>
    <link rel="stylesheet" href="frontend/css/admin.css?v=<?= time() ?>">
</head>
<body>
    <div class="sidebar">
        <h2>Admin</h2>
        <nav>
            <a href="admin.php">Faqja kryesore</a>
            <a href="client-admin.php">Përdoruesit</a>
            <a href="menu-admin.php">Menuja</a>
            <a href="logout-admin.php">Dil</a>
        </nav>
    </div>

    <div class="main-content">
        <header><h1>Menaxhimi i Menusë</h1></header>

        <?php if ($message): ?>
            <p class="success-message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form" id="product-form">
            <input type="hidden" name="action" id="product-action" value="add">
            <input type="hidden" name="idPlat" id="product-id" value="">
            <input type="text" name="nomPlat" id="product-name" placeholder="Emri i produktit" required>
            <select name="categoriePlat" id="product-category" required>
                <option value="">Kategoria</option>
                <option value="plat principal">Plat principal</option>
                <option value="entrée">Entrée</option>
                <option value="dessert">Dessert</option>
            </select>
            <input type="text" name="TypeCuisine" id="product-cuisine" placeholder="Lloji i kuzhinës" required>
            <input type="number" name="prix" id="product-price" placeholder="Çmimi (EUR)" min="0" step="0.01" required>
            <input type="url" name="image" id="product-image" placeholder="URL e fotos" required>
            <button type="submit" class="btn" id="product-submit">Shto produkt</button>
            <button type="button" class="btn" id="product-cancel" onclick="resetProductForm()" style="display:none;">Anulo</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Foto</th>
                    <th>Emri</th>
                    <th>Kategoria</th>
                    <th>Kuzhina</th>
                    <th>Çmimi</th>
                    <th>Veprimet</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plats as $plat): ?>
                    <tr>
                        <td><?= (int) $plat['idPlat'] ?></td>
                        <td><img class="product-thumb" src="<?= htmlspecialchars($plat['image']) ?>" alt="<?= htmlspecialchars($plat['nomPlat']) ?>"></td>
                        <td><?= htmlspecialchars($plat['nomPlat']) ?></td>
                        <td><?= htmlspecialchars($plat['categoriePlat']) ?></td>
                        <td><?= htmlspecialchars($plat['TypeCuisine']) ?></td>
                        <td><?= htmlspecialchars(number_format((float) $plat['prix'], 2)) ?> EUR</td>
                        <td>
                            <button type="button" class="action-button" onclick='editProduct(<?= htmlspecialchars(json_encode($plat), ENT_QUOTES, "UTF-8") ?>)'>Ndrysho</button>
                            <a href="menu-admin.php?delete=<?= (int) $plat['idPlat'] ?>" onclick="return confirm('Të fshihet ky produkt?')">
                                <button type="button" class="action-button danger">Fshi</button>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<script>
function editProduct(product) {
    document.getElementById('product-action').value = 'edit';
    document.getElementById('product-id').value = product.idPlat;
    document.getElementById('product-name').value = product.nomPlat;
    document.getElementById('product-category').value = product.categoriePlat;
    document.getElementById('product-cuisine').value = product.TypeCuisine;
    document.getElementById('product-price').value = product.prix;
    document.getElementById('product-image').value = product.image;
    document.getElementById('product-submit').textContent = 'Ruaj ndryshimet';
    document.getElementById('product-cancel').style.display = 'inline-block';
    document.getElementById('product-form').scrollIntoView({behavior: 'smooth'});
}
function resetProductForm() {
    document.getElementById('product-form').reset();
    document.getElementById('product-action').value = 'add';
    document.getElementById('product-id').value = '';
    document.getElementById('product-submit').textContent = 'Shto produkt';
    document.getElementById('product-cancel').style.display = 'none';
}
</script>
</body>
</html>
