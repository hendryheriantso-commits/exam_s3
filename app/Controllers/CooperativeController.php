<?php
// controllers/CooperativeController.php

namespace App\Controllers;

use App\Models\CooperativeModel;
use Flight;
use flight\Engine;

class CooperativeController
{
    private Engine $app;
    private CooperativeModel $model;

    public function __construct(Engine $app, CooperativeModel $model)
    {
        $this->app = $app;
        $this->model = $model;
    }

    public function index(): void
    {
        // $this->app->render('layout', [
        //     'title' => 'Accueil — Coopérative Moto',
        //     'view' => 'home',
        //     'data' => [
        //         'liste_journaliere' => $this->model->getListeJournaliere(),
        //         'benefice_jour' => $this->model->getBeneficeParJour(),
        //     ],
        // ]);
        Flight::render('velo', [
            'liste_journaliere' => $this->model->getListeJournaliere(),
            'benefice_jour' => $this->model->getBeneficeParJour(),
        ]);
    }

    public function tournees(): void
    {
        $message = null;
        $ok = true;
        if ($this->app->request()->method === 'POST') {
            $res = $this->model->ajouterTournee($this->app->request()->data->getData());
            $ok = $res['ok'];
            $message = $res['message'];
        }

        $this->app->render('layout', [
            'title' => 'Saisie des tournées',
            'view' => 'tournees',
            'data' => [
                'message' => $message,
                'ok' => $ok,
                'motos' => $this->model->getMotos(),
                'livreurs' => $this->model->getLivreurs(),
                'depots' => $this->model->getDepots(),
                'zones' => $this->model->getZones(),
                'liste_journaliere' => $this->model->getListeJournaliere(),
            ],
        ]);
    }

    public function benefices(): void
    {
        $this->app->render('layout', [
            'title' => 'Bénéfices et rentabilité',
            'view' => 'benefices',
            'data' => [
                'par_moto' => $this->model->getBeneficeParMoto(),
                'par_jour' => $this->model->getBeneficeParJour(),
                'top_tournees' => $this->model->getTourneesPlusRentablesParJour(),
            ],
        ]);
    }

    public function pannes(): void
    {
        $message = null;
        if ($this->app->request()->method === 'POST') {
            $d = $this->app->request()->data;
            $this->model->ajouterPanne(
                (int) $d->moto_id,
                (string) $d->date_debut,
                (string) $d->date_fin,
                (string) ($d->motif ?? '')
            );
            $message = 'Panne enregistrée.';
        }

        $dateDispo = (string) ($this->app->request()->query->date ?? date('Y-m-d'));

        $this->app->render('layout', [
            'title' => 'Pannes et disponibilité',
            'view' => 'pannes',
            'data' => [
                'message' => $message,
                'motos' => $this->model->getMotos(),
                'date_dispo' => $dateDispo,
                'disponibles' => $this->model->getMotosDisponibles($dateDispo),
                'taux_pannes' => $this->model->getTauxPannesParMois(),
            ],
        ]);
    }

    public function salaires(): void
    {
        $message = null;
        if ($this->app->request()->method === 'POST') {
            $d = $this->app->request()->data;
            $dateApp = !empty($d->date_application) ? str_replace('T', ' ', (string) $d->date_application) . ':00' : date('Y-m-d H:i:s');
            $this->model->ajouterParametreSalaire($dateApp, (float) $d->taux_superieur, (float) $d->taux_inferieur);
            $message = 'Nouveaux taux enregistrés (les anciens calculs restent inchangés).';
        }

        $this->app->render('layout', [
            'title' => 'Salaires des livreurs',
            'view' => 'salaires',
            'data' => [
                'message' => $message,
                'salaires' => $this->model->getSalairesJournaliers(),
                'historique' => $this->model->getHistoriqueParametres(),
            ],
        ]);
    }
}