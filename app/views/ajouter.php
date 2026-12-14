<?php ob_start(); ?>

<h1>Ajouter un étudiant</h1>

<p><a href="/">&larr; Retour à la liste</a></p>

<form method="POST" action="/etudiant/ajouter">

    <div>
        <label for="nom">Nom :</label>
        <input type="text" id="nom" name="nom" required>
    </div>

    <div>
        <label for="prenom">Prénom :</label>
        <input type="text" id="prenom" name="prenom" required>
    </div>

    <div>
        <label for="email">Email :</label>
        <input type="email" id="email" name="email" required>
    </div>

    <div>
        <label for="promo">Promotion :</label>
        <input type="text" id="promo" name="promo" required>
    </div>

    <br>

    <button type="submit">Ajouter l'étudiant</button>

</form>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>  