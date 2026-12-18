<?php

namespace App; 

use DateTime;
use PDO;

class Disponibilite{
    // R3
    public static function delaiSuffisant(string $dateJour,string $dateDebut) : bool{  
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($dateDebut))->format('%r%a');
        return $ecart >=2;
    }

    //R4
    public static function placesDisponibles(PDO $pdo,string $dateDebut,string $dateFin,int $couvert) : bool{
        $jour = new DateTime($dateDebut);
        $dernier = new DateTime($dateFin);

        while($jour <= $dernier){
            $date = new DateTime($dateFin);
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(couverts,0)
                FROM reservations 
                WHERE status = 'confirmee' AND date_debut <= ? AND date_fin >= ? 
            ");
            $stmt->execute([$date,$date]);
            $dateReserves = (int) $stmt->fetchColumn();

            if(($dateReserves + $couvert) > 120){
                return false;
            }
            $jour->modify('+1 day');
        }
        return true;
    }
}