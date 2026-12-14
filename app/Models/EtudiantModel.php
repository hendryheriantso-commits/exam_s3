<?php
namespace App\Models;

use PDO;

/** Accès à la table etudiant : tout le SQL est ici. */
class EtudiantModel
{
    public function __construct(private PDO $db) {}
    
    public function findAll(): array
    {
        return $this->db->query('SELECT * FROM etudiant ORDER BY nom')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM etudiant WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function delete(int $id): void{
        $st = $this->db->prepare('DELETE FROM etudiant where id = ?');
        $st->execute([$id]);
    }

    public function ajouter(string $nom,string $prenom, string $email,string $promo): void{
        $st = $this->db->prepare('INSERT INTO etudiant(nom,prenom,email,promo) VALUES (?,?,?,?)' );
        $st->execute([$nom,$prenom,$email,$promo]);
    }
}
