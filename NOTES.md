# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |RANDRIANARISOA ANDRIAMPANIRY Amboara Manuel  | ETU4755 |AmboaraMANUEL|
| Étudiant B | | ETU | |

Adresse du dépôt public : https://github.com/AmboaraMANUEL/cantine-s3-Amboara-Karl 

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Parce que le client pourrait changer les champs en inspectant la page qui pourrait corrompre la base
2.  Car dans la requetes SQL de R4 seul les reservations avec `status confirmee` sont les seuls a compter puisque si il compte on aurait un debordement car les reservations par jour sont que de 120 , Mme Hanta ne sortait pas quoi enlevé ou retenir : CAS N1-22 
3. Si une saisie casse plusieurs règles en même temps, l'ordre fixe garantit que tout le monde voit le même premier refus au lieu d'un message différent selon le code ou la personne qui teste. ex :Client « Rakoto », menu classique, 51 couverts, du 2026-03-03 au 2026-03-03, avec la date du jour 2026-03-02.

51 couverts dépasse la limite de 50, donc R1 est violée.
Le début est demain, soit 1 jour après la date du jour, donc R3 est violée aussi (il faut au moins 2 jours).  R1 et R3 sont violées en même temps, mais comme l'ordre est R1 puis R3, seul le refus R1 s'affiche.

### Niveau 2

1. En PHP, 0.1 + 0.2 == 0.3 donne false , peut être un probleme de float qui ne stoque pas exactement les nombres a la virgule de façon exacte.On garde donc l'argent en entiers (Ariary) pour éviter ces petites erreurs de calcul et garantir des montants toujours exacts.
2. Garder la ligne en annulee permet de justifier les comptes de la cantine : on perd surtout le montant d'origine et le remboursement, ainsi que la date d'annulation (qui explique le pourcentage rendu).
3. C'est mieux pour les testes car la date du jour est controlée .Les jeux d'essai donnent toujours le même résultat quel que soit le jour où l'on teste.
On peut facilement simuler n'importe quel écart (veille, jour J, 2 jours, 7 jours, réservation déjà commencée comme N2-17, ou autre date comme N2-14) sans modifier l'horloge du système ni attendre le passage des jours.
