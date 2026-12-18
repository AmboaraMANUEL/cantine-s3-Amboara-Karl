<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

class Validation
{
    // ---------- R1 : saisies correctes ----------

    public static function nomValide(string $nom): bool
    {
        $l = mb_strlen(trim($nom));
        return $l >= 1 && $l <= 40;
    }

    public static function couvertsValides(string $couverts): bool
    {
        $couverts = trim($couverts);
        return ctype_digit($couverts) && (int) $couverts >= 1 && (int) $couverts <= 50;
    }

    public static function menuExiste(PDO $pdo, string $code): bool
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = ?');
        $stmt->execute([$code]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ---------- R2 : dates correctes ----------

    /** Format AAAA-MM-JJ et date qui existe vraiment (2026-02-30 refusée). */
    public static function dateValide(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /** À appeler seulement si les deux dates sont valides. */
    public static function finApresDebut(string $debut, string $fin): bool
    {
        return new DateTimeImmutable($fin) >= new DateTimeImmutable($debut);
    }

    /** Nombre de jours, premier et dernier compris. */
    public static function nbJours(string $debut, string $fin): int
    {
        return (int) (new DateTimeImmutable($debut))->diff(new DateTimeImmutable($fin))->days + 1;
    }

    public static function dureeValide(string $debut, string $fin): bool
    {
        return self::nbJours($debut, $fin) <= 5;
    }
}