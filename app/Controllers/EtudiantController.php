<?php
namespace App\Controllers;

use App\Models\EtudiantModel;
use Flight;

class EtudiantController
{
    public function index(): void
    {
        $model = new EtudiantModel(Flight::db());
        Flight::render('liste', ['etudiants' => $model->findAll()]);
    }

    function creer_etudiant(): void{
        Flight::render('ajouter');
    }
    
    // Flight transmet les paramètres d'URL sous forme de chaîne
    public function show(string $id): void
    {
        $model = new EtudiantModel(Flight::db());
        $etudiant = $model->find((int) $id);
        if ($etudiant === null) {
            Flight::notFound();
            return;
        }
        Flight::render('fiche', ['e' => $etudiant]);
    }

    // fonctioon pour delete un eleve
    public function delete(string $id): void{
        $model = new EtudiantModel(Flight::db());
        $model->delete($id);
        Flight::redirect('/');
    }

    // fonction pour ajouter un eleve

    public function store(): void
    {
        $nom = $_POST['nom'];
        $prenom = $_POST['prenom'];
        $email = $_POST['email'];
        $promo = $_POST['promo'];

        $model = new EtudiantModel(Flight::db());

        $model->ajouter($nom, $prenom, $email, $promo); 

        Flight::redirect('/');
    }
}
