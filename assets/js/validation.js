/* =============================================================================
   THE MEDIX - Contrôles de saisie en JavaScript (Non-HTML)
   Validation côté client doublée côté serveur dans les Controllers PHP
   ============================================================================= */

function err(id, msg) {
  var e = document.getElementById("err-" + id);
  var i = document.getElementById(id);
  if (e) e.textContent = msg || "";
  if (i) i.classList.toggle("is-invalid", !!msg);
  return !msg;
}

function lenOk(id, min, max, label) {
  var elem = document.getElementById(id);
  if (!elem) return true;
  var v = elem.value.trim();
  if (!v) return err(id, label + " est obligatoire.");
  if (v.length < min) return err(id, label + " : minimum " + min + " caractères.");
  if (v.length > max) return err(id, label + " : maximum " + max + " caractères.");
  return err(id, "");
}

// Validation Groupe (Ajout / Modification)
function validerGroupe() {
  var a = lenOk("nom", 3, 50, "Le nom du groupe");
  var b = lenOk("description", 10, 300, "La description");
  var c = lenOk("regles", 10, 500, "Les règles du groupe");
  return a && b && c;
}

// Validation Publication (Ajout / Modification)
function validerPublication() {
  var a = lenOk("titre", 5, 150, "Le titre de la publication");
  var b = lenOk("contenu", 10, 5000, "Le contenu");
  
  var catElem = document.getElementById("categorie");
  var catOk = true;
  if (catElem && !catElem.value) {
    catOk = err("categorie", "Veuillez sélectionner une catégorie.");
  } else if (catElem) {
    err("categorie", "");
  }

  var typeElem = document.getElementById("type_publication");
  var typeOk = true;
  if (typeElem && !typeElem.value) {
    typeOk = err("type_publication", "Veuillez sélectionner un type de publication.");
  } else if (typeElem) {
    err("type_publication", "");
  }

  return a && b && catOk && typeOk;
}

// Validation Commentaire
function validerCommentaire() {
  var elem = document.getElementById("commContent");
  if (!elem) return true;
  var v = elem.value.trim();
  if (!v) return err("comm", "Veuillez saisir votre commentaire avant de publier.");
  if (v.length < 3) return err("comm", "Votre commentaire doit comporter au moins 3 caractères.");
  return err("comm", "");
}

// Validation Invitation
function validerInvitation() {
  var elem = document.getElementById("inviteSelect");
  if (!elem) return true;
  if (!elem.value) {
    return err("invite", "Veuillez sélectionner un membre dans la liste déroulante.");
  }
  return err("invite", "");
}

// Validation Signalement de commentaire
function validerSignalement() {
  var txt = document.getElementById("motifText");
  if (!txt) return true;
  var v = txt.value.trim();
  if (!v || v.length < 5) {
    return err("motif", "Veuillez préciser la raison de ce signalement (au moins 5 caractères).");
  }
  return err("motif", "");
}
