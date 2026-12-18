<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;
use App\Validation;
use App\Tarif;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});
Flight::route('POST /reserver', function () {
    $pdo  = Database::connexion();
    $post = Flight::request()->data;

    $client    = trim((string) ($post->client ?? $post->nom ?? ''));
    $couvertsS = trim((string) ($post->couverts ?? ''));
    $menu      = trim((string) ($post->menu ?? ''));
    $debut     = trim((string) ($post->date_debut ?? ''));
    $fin       = trim((string) ($post->date_fin ?? ''));
    $jour      = trim((string) ($post->date_jour ?? '2026-03-02'));

    $saisie = [
        'client' => $client,
        'nom' => $client,
        'couverts' => $couvertsS,
        'menu' => $menu,
        'date_debut' => $debut,
        'date_fin' => $fin
    ];

    $afficher = function (string $message, string $type) use ($pdo, $saisie, $jour) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message'      => $message,
            'type'         => $type,
            'saisie'       => $type === 'erreur' ? $saisie : [],
            'dateJour'     => $jour,
        ]);
    };

    // R1
    if (!Validation::nomValide($client)) {
        return $afficher('Le nom du client doit contenir de 1 à 40 caractères.', 'erreur');
    }
    if (!Validation::couvertsValides($couvertsS)) {
        return $afficher('Le nombre de couverts par jour doit être un entier de 1 à 50.', 'erreur');
    }
    if (!Validation::menuExiste($pdo, $menu)) {
        return $afficher("Ce menu n'existe pas.", 'erreur');
    }
    $couverts = (int) $couvertsS;

    // R2
    if (!Validation::dateValide($debut) || !Validation::dateValide($fin) || !Validation::dateValide($jour)) {
        return $afficher('Les dates doivent être au format AAAA-MM-JJ et exister réellement.', 'erreur');
    }
    if (!Validation::finApresDebut($debut, $fin)) {
        return $afficher('La date de fin ne peut pas être avant la date de début.', 'erreur');
    }
    if (!Validation::dureeValide($debut, $fin)) {
        return $afficher('La durée est limitée à 5 jours (premier et dernier jour compris).', 'erreur');
    }

    // R3
    if (!Disponibilite::delaiSuffisant($jour, $debut)) {
        return $afficher('Le premier jour doit être au moins 2 jours après la date du jour.', 'erreur');
    }

    // R4
    if (!Disponibilite::placesDisponibles($pdo, $debut, $fin, $couverts)) {
        return $afficher('Capacité de 120 couverts dépassée sur au moins un jour.', 'erreur');
    }

    // R5-R7 : calcul du montant
    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = ?');
    $stmt->execute([$menu]);
    $prix    = (int) $stmt->fetchColumn();
    $nbJours = Validation::nbJours($debut, $fin);
    $ecart   = (int) (new DateTimeImmutable($jour))->diff(new DateTimeImmutable($debut))->days;
    $montant = Tarif::calculerMontant($prix, $couverts, $nbJours, $ecart);

    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
     VALUES (?, ?, ?, ?, ?, ?, 'confirmee', ?)"
    );
    $stmt->execute([$client, $menu, $couverts, $debut, $fin, $montant, $jour]);

    return $afficher("Réservation enregistrée. Montant : $montant Ar.", 'succes');
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
