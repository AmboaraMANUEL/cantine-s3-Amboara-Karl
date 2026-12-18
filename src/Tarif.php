<?php

namespace App;

class Tarif{
    public static function calculerMontant(int $prixCouvert,int $couverts , int $nbJours,int $ecart) : int{
        $repas = $couverts * $nbJours;
        $montant = $repas * $prixCouvert;
        // R5
        if($ecart >= 2 && $ecart <= 4){
            $dixPourCent = intdiv($montant * 10, 100); 
            $montant = $montant + $dixPourCent;
        }
        //R6
        if($repas >= 100){
            $dixPourCent = intdiv($montant * 10, 100);
            $montant = $montant - $dixPourCent;
        }

        //R7
        $montant_repas = intdiv($montant * 99 , 100) *100; 
        return $montant_repas ;
    }
}