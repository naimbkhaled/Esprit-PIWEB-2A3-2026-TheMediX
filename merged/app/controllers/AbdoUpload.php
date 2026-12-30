<?php
/* Envoi d'images (articles) : vérification, enregistrement, suppression */
class AbdoUpload {
  const MAX_BYTES = 2 * 1024 * 1024;   // 2 Mo
  const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
  const DIR = '/uploads/abdo_article/articles/';

  /* Retourne [infos|null, erreur|null] ; infos = null si aucun fichier envoyé */
  public static function validate(?array $f): array {
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    switch ($f['error']) {
      case UPLOAD_ERR_OK: break;
      case UPLOAD_ERR_INI_SIZE:
      case UPLOAD_ERR_FORM_SIZE: return [null, "L'image est trop volumineuse (2 Mo maximum)."];
      default:                   return [null, "Erreur lors de l'envoi de l'image. Réessayez."];
    }
    if (!is_uploaded_file($f['tmp_name'])) return [null, 'Fichier invalide.'];
    if ($f['size'] > self::MAX_BYTES)      return [null, "L'image est trop volumineuse (2 Mo maximum)."];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);   // vrai contenu, pas l'extension
    if (!isset(self::TYPES[$mime]))        return [null, 'Format non accepté : utilisez JPG, PNG, WebP ou GIF.'];
    $size = @getimagesize($f['tmp_name']);
    if ($size === false)                   return [null, "Ce fichier n'est pas une image valide."];
    if ($size[0] < 200 || $size[1] < 120)  return [null, "L'image est trop petite (minimum 200 × 120 px)."];
    if ($size[0] > 6000 || $size[1] > 6000) return [null, "L'image est trop grande (maximum 6000 × 6000 px)."];

    return [['tmp' => $f['tmp_name'], 'ext' => self::TYPES[$mime]], null];
  }

  /* Enregistre avec un nom aléatoire ; retourne le chemin relatif (ex. uploads/articles/ab12.jpg) */
  public static function save(array $up): ?string {
    $dir = PUBLIC_PATH . self::DIR;
    if (!is_dir($dir) && !mkdir($dir, 0777, true)) return null;
    $name = bin2hex(random_bytes(8)) . '.' . $up['ext'];
    return move_uploaded_file($up['tmp'], $dir . $name) ? ltrim(self::DIR, '/') . $name : null;
  }

  /* Supprime une image uploadée (ignore les URL externes et tout chemin inattendu) */
  public static function delete(string $path): void {
    if (preg_match('#^uploads/abdo_article/articles/[a-f0-9]{16}\.(jpg|png|webp|gif)$#', $path)) @unlink(PUBLIC_PATH . '/' . $path);
  }
}
