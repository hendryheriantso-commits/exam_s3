<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coopérative Moto</title>
</head>
<body>
    <h1>Liste journalière</h1>
    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <th>Jour</th><th>Moto</th><th>Livreur</th>
                <th>Km</th><th>Recette</th><th>Carburant</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($liste_journaliere as $item): ?>
                <tr>
                    <td><?= $item['jour'] ?></td>
                    <td><?= $item['moto'] ?></td>
                    <td><?= $item['livreur'] ?></td>
                    <td><?= $item['kilometres_effectues'] ?></td>
                    <td><?= $item['montant_recette'] ?></td>
                    <td><?= $item['montant_carburant'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Bénéfice par jour</h2>
    <table border="1" cellpadding="6">
        <thead>
            <tr><th>Jour</th><th>Recette</th><th>Carburant</th><th>Bénéfice</th></tr>
        </thead>
        <tbody>
            <?php foreach ($benefice_jour as $b): ?>
                <tr>
                    <td><?= $b['jour'] ?></td>
                    <td><?= $b['total_recette'] ?></td>
                    <td><?= $b['total_carburant'] ?></td>
                    <td><?= $b['benefice_jour'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>