<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

class Disponibilite
{
    // R3
    public static function delaiSuffisant(string $dateJour, string $dateDebut): bool
    {
        $ecart = (int) (new DateTimeImmutable($dateJour))
            ->diff(new DateTimeImmutable($dateDebut))
            ->format('%r%a');
        return $ecart >= 2;
    }

    // R4
    public static function placesDisponibles(PDO $pdo, string $dateDebut, string $dateFin, int $couverts): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= ? AND date_fin >= ?"
        );

        $jour    = new DateTimeImmutable($dateDebut);
        $dernier = new DateTimeImmutable($dateFin);

        while ($jour <= $dernier) {
            $date = $jour->format('Y-m-d');
            $stmt->execute([$date, $date]);
            if (((int) $stmt->fetchColumn()) + $couverts > 120) {
                return false;
            }
            $jour = $jour->modify('+1 day');
        }
        return true;
    }
}