<?php

namespace App;

class Tarif{
    public static function calculerMontant(int $prixCouvert,int $couverts , int $nbJours,int $ecart) : int{
        $repas = $couverts * $nbJours;
        $montants = $repas * $prixCouvert;
        // R5
        if($ecart >= 2 && $ecart <= 4){
            $dixPourCent = intdiv($montants * 10, 100); 
            $montants = $montants + $dixPourCent;
        }
        //R6
        if($repas >= 100){
            $dixPourCent = intdiv($montants * 10, 100);
            $montants = $montants - $dixPourCent;
        }

        //R7
        $montants_repas = intdiv($montants * 99 , 100) *100; 
        return $montants_repas ;
    }
}