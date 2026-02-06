<?php

$file = "tasks.json";
if (!file_exists($file)) file_put_contents($file, json_encode([]));
$tasks = json_decode(file_get_contents($file), true);


if (isset($_POST['add'])) {
    $tasks[] = [
        "id" => uniqid(),
        "titre" => $_POST['titre'],
        "description" => $_POST['description'],
        "priorite" => $_POST['priorite'],
        "statut" => "à faire",
        "date_creation" => date("Y-m-d"),
        "date_limite" => $_POST['date_limite']
    ];
    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT));
    header("Location: index.php"); exit;
}


if (isset($_GET['delete'])) {
    $tasks = array_values(array_filter($tasks, fn($t) => $t['id'] != $_GET['delete']));
    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT));
    header("Location: index.php"); exit;
}


if (isset($_GET['status'])) {
    foreach ($tasks as &$t) {
        if ($t['id'] == $_GET['status']) {
            if ($t['statut'] == "à faire") $t['statut'] = "en cours";
            elseif ($t['statut'] == "en cours") $t['statut'] = "terminée";
        }
    }
    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT));
    header("Location: index.php"); exit;
}


$search    = $_GET['search'] ?? "";
$fStatut   = $_GET['statut'] ?? "";
$fPriorite = $_GET['priorite'] ?? "";

$tasksFiltrees = array_filter($tasks, function ($t) use ($search, $fStatut, $fPriorite) {
    if ($search && !stristr($t['titre'].$t['description'], $search)) return false;
    if ($fStatut && $t['statut'] != $fStatut) return false;
    if ($fPriorite && $t['priorite'] != $fPriorite) return false;
    return true;
});


$total = count($tasks);
$terminees = count(array_filter($tasks, fn($t) => $t['statut'] == "terminée"));
$retard = count(array_filter($tasks, fn($t) =>
    $t['statut'] != "terminée" && strtotime($t['date_limite']) < time()
));
$pourcentage = $total ? round(($terminees / $total) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion des tâches</title>
<style>
body{
    font-family: Arial, sans-serif;
    background:#eef2f5;
    padding:20px;
}
.container{
    max-width:1100px;
    margin:auto;
}
h1,h2,h3{
    text-align:center;
}
form{
    background:white;
    padding:20px;
    border-radius:8px;
    margin-bottom:25px;
    box-shadow:0 2px 8px rgba(0,0,0,0.1);
}
input,textarea,select,button{
    width:100%;
    padding:10px;
    margin-top:10px;
    border-radius:5px;
    border:1px solid #ccc;
}
button{
    background:#198754;
    color:white;
    font-weight:bold;
    border:none;
    cursor:pointer;
}
.tasks{
    display:flex;
    flex-wrap:wrap;
    gap:15px;
}
.task{
    background:white;
    width:32%;
    padding:15px;
    border-radius:8px;
    box-shadow:0 2px 8px rgba(0,0,0,0.1);
}
.badge{
    display:inline-block;
    padding:5px 10px;
    border-radius:20px;
    color:white;
    font-size:12px;
    margin-right:5px;
}
.afaire{background:#6c757d}
.encours{background:#ffc107;color:black}
.terminee{background:#198754}
.retard{background:#dc3545}
.actions{
    margin-top:10px;
}
.actions a{
    display:inline-block;
    padding:6px 10px;
    color:white;
    text-decoration:none;
    border-radius:5px;
    font-size:13px;
}
.modifier{background:#0d6efd}
.supprimer{background:#dc3545}
.stats{
    background:#0d6efd;
    color:white;
    padding:20px;
    border-radius:8px;
    margin-top:30px;
}
.empty{
    background:white;
    padding:20px;
    text-align:center;
    border-radius:8px;
    font-weight:bold;
    color:#dc3545;
}
.basse { background:#0d6efd; }      
.moyenne { background:#fd7e14; }    
.haute { background:#dc3545; }      
</style>
</head>

<body>
<div class="container">

<h1>Gestion des Tâches</h1>

<form method="post">
<h3>Ajouter une tâche</h3>
<input name="titre" placeholder="Titre" required>
<textarea name="description" placeholder="Description"></textarea>
<select name="priorite">
<option value="basse">Basse</option>
<option value="moyenne">Moyenne</option>
<option value="haute">Haute</option>
</select>
<input type="date" name="date_limite" required>
<button name="add">Ajouter</button>
</form>

<form method="get">
<h3>Recherche et filtres</h3>
<input name="search" placeholder="Mot-clé" value="<?= $search ?>">
<select name="statut">
<option value="">Tous les statuts</option>
<option>à faire</option>
<option>en cours</option>
<option>terminée</option>
</select>
<select name="priorite">
<option value="">Toutes priorités</option>
<option value="basse">Basse</option>
<option value="moyenne">Moyenne</option>
<option value="haute">Haute</option>
</select>
<button>Filtrer</button>
</form>

<h2>Liste des tâches</h2>

<div class="tasks">
<?php if (empty($tasksFiltrees)): ?>
    <div class="empty">Aucune tâche trouvée</div>
<?php else: ?>
<?php foreach ($tasksFiltrees as $t):
$cls = match ($t['statut']) {
    "à faire"   => "afaire",
    "en cours"  => "encours",
    "terminée" => "terminee",
};
$late = ($t['statut'] != "terminée" && strtotime($t['date_limite']) < time());
?>
<div class="task">
<h4><?= $t['titre'] ?></h4>
<p><?= $t['description'] ?></p>
<span class="badge <?= $cls ?>"><?= $t['statut'] ?></span>
<span class="badge <?= $t['priorite'] ?>">
     <?= ucfirst($t['priorite']) ?>
</span>
<?php if ($late): ?><span class="badge retard">En retard</span><?php endif; ?>
<p><strong>Date creation :</strong> <?= $t['date_creation'] ?></p>
<p><strong>Date limite :</strong> <?= $t['date_limite'] ?></p>
<div class="actions">
<a href="?status=<?= $t['id'] ?>" class="modifier">Changer statut</a>
<a href="?delete=<?= $t['id'] ?>" class="supprimer">Supprimer</a>
</div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<div class="stats">
<h3>Statistiques</h3>
<p>Total : <?= $total ?></p>
<p>Tâches terminées : <?= $terminees ?></p>
<p>Pourcentage : <?= $pourcentage ?>%</p>
<p>Tâches en retard : <?= $retard ?></p>
</div>

</div>
</body>
</html>