<?php
/* Contrôle de saisie côté serveur */
class AbdoValidator {

  /* ----- Catégorie ----- */
  public static function category(string $nom, AbdoCategoryRepository $model, int $exceptId = 0): array {
    $nom = abdo_article_clean($nom);
    $err = null;
    if ($nom === '')                                         $err = 'Le nom de la catégorie est obligatoire.';
    elseif (abdo_article_str_len($nom) < 2 || abdo_article_str_len($nom) > 60)         $err = 'Le nom doit contenir entre 2 et 60 caractères.';
    elseif (!preg_match("/^[\p{L}\p{N} '’&\-]+$/u", $nom))    $err = 'Caractères autorisés : lettres, chiffres, espaces, apostrophe, tiret et &.';
    elseif ($model->existsByName($nom, $exceptId))           $err = 'Cette catégorie existe déjà.';
    return [$nom, $err];
  }

  /* ----- Article ----- */
  public static function article(array $in, array $categoryIds): array {
    $d = [
      'titre'            => abdo_article_clean($in['titre'] ?? ''),
      'category_id'      => (int)($in['category_id'] ?? 0),
      'date_publication' => trim((string)($in['date_publication'] ?? '')),
      'source'           => abdo_article_clean($in['source'] ?? ''),
      'chapeau'          => abdo_article_clean($in['chapeau'] ?? ''),
      'contenu'          => abdo_article_clean_multiline($in['contenu'] ?? ''),
      'statut'           => (string)($in['statut'] ?? ''),
    ];
    $e = [];

    if ($d['titre'] === '')                         $e['titre'] = 'Le titre est obligatoire.';
    elseif (abdo_article_str_len($d['titre']) < 5)               $e['titre'] = 'Le titre doit contenir au moins 5 caractères.';
    elseif (abdo_article_str_len($d['titre']) > 150)             $e['titre'] = 'Le titre ne doit pas dépasser 150 caractères.';

    if (!in_array($d['category_id'], array_map('intval', $categoryIds), true))
                                                    $e['category_id'] = 'Choisissez une catégorie valide.';

    $dt = DateTime::createFromFormat('!Y-m-d', $d['date_publication']);
    if ($d['date_publication'] === '')              $e['date_publication'] = 'La date est obligatoire.';
    elseif (!$dt || $dt->format('Y-m-d') !== $d['date_publication']) $e['date_publication'] = 'Date invalide.';
    elseif ($dt < new DateTime('2000-01-01'))       $e['date_publication'] = 'La date est trop ancienne.';

    if ($d['source'] === '')                        $e['source'] = 'La source est obligatoire.';
    elseif (abdo_article_str_len($d['source']) < 2 || abdo_article_str_len($d['source']) > 100) $e['source'] = 'La source doit contenir entre 2 et 100 caractères.';

    if (abdo_article_str_len($d['chapeau']) > 300)               $e['chapeau'] = 'Le chapeau ne doit pas dépasser 300 caractères.';

    if (abdo_article_str_len($d['contenu']) > 5000)              $e['contenu'] = 'Le contenu ne doit pas dépasser 5000 caractères.';
    elseif ($d['contenu'] !== '') {
      $hasSection = false;
      foreach (explode("\n", $d['contenu']) as $i => $line) {
        $line = trim($line);
        if ($line === '') continue;
        $n = $i + 1;
        if (str_starts_with($line, '- ') || str_starts_with($line, '> ')) {
          if (!$hasSection) { $e['contenu'] = "Ligne $n : une liste ou un encadré doit suivre une section « Titre | texte »."; break; }
          if (trim(substr($line, 2)) === '') { $e['contenu'] = "Ligne $n : le texte est vide."; break; }
          continue;
        }
        $p = explode('|', $line, 2);
        if (count($p) !== 2 || trim($p[0]) === '' || trim($p[1]) === '') {
          $e['contenu'] = "Ligne $n invalide : utilisez « Titre | texte » (ou « - élément », « > encadré »).";
          break;
        }
        $hasSection = true;
      }
    }

    if (!in_array($d['statut'], ['pub', 'draft'], true)) $e['statut'] = 'Statut invalide.';
    elseif ($d['statut'] === 'pub') {
      if ($d['chapeau'] === '' && !isset($e['chapeau']))  $e['chapeau'] = 'Le chapeau est obligatoire pour publier un article.';
      if ($d['contenu'] === '' && !isset($e['contenu']))  $e['contenu'] = 'Le contenu est obligatoire pour publier un article.';
    }
    return [$d, $e];
  }

  public static function doctorArticle(array $in, array $categoryIds): array {
    $status = (string)($in['statut'] ?? 'draft');
    $copy = $in;
    $copy['statut'] = 'draft';
    [$data, $errors] = self::article($copy, $categoryIds);
    if (!in_array($status, ['draft', 'pending'], true)) {
      $errors['statut'] = 'Choisissez Brouillon ou En attente de validation.';
    }
    $data['statut'] = in_array($status, ['draft', 'pending'], true) ? $status : 'draft';
    return [$data, $errors];
  }

  /* ----- Mesure de glycémie ----- */
  public static function mesure(array $in): array {
    $d = [
      'valeur'     => str_replace(',', '.', trim((string)($in['valeur'] ?? ''))),
      'unite'      => (string)($in['unite'] ?? ''),
      'horodatage' => trim((string)($in['horodatage'] ?? '')),
      'source'     => (string)($in['source'] ?? ''),
    ];
    $e = [];
    if (!in_array($d['unite'], AbdoMesureRepository::UNITES, true))   $e['unite'] = 'Unité invalide.';
    if (!in_array($d['source'], AbdoMesureRepository::SOURCES, true)) $e['source'] = 'Source invalide.';

    $range = $d['unite'] === 'mmol/L' ? [1.1, 33.3] : [20, 600];
    if ($d['valeur'] === '')                 $e['valeur'] = 'La valeur est obligatoire.';
    elseif (!is_numeric($d['valeur']))       $e['valeur'] = 'La valeur doit être un nombre.';
    elseif ((float)$d['valeur'] < $range[0] || (float)$d['valeur'] > $range[1])
                                             $e['valeur'] = "La valeur doit être comprise entre {$range[0]} et {$range[1]} " . ($d['unite'] ?: 'mg/dL') . '.';

    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $d['horodatage']);
    if ($d['horodatage'] === '')                                    $e['horodatage'] = "L'horodatage est obligatoire.";
    elseif (!$dt || $dt->format('Y-m-d\TH:i') !== $d['horodatage']) $e['horodatage'] = 'Date et heure invalides.';
    elseif ($dt > new DateTime())                                   $e['horodatage'] = "L'horodatage ne peut pas être dans le futur.";
    elseif ($dt < new DateTime('2000-01-01'))                       $e['horodatage'] = "L'horodatage est trop ancien.";
    return [$d, $e];
  }
}
