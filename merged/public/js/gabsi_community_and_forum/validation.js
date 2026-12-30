/* =============================================================================
   THE MEDIX - Validation (JS non-HTML), SweetAlert2 & Recherche Instantanée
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

  var lienElem = document.getElementById("lien_externe");
  var lienOk = true;
  if (lienElem && lienElem.value.trim() !== "") {
    try {
      new URL(lienElem.value.trim());
      err("lien_externe", "");
    } catch (_) {
      lienOk = err("lien_externe", "Veuillez saisir une URL valide (ex: https://...).");
    }
  } else if (lienElem) {
    err("lien_externe", "");
  }

  return a && b && catOk && typeOk && lienOk;
}

// Validation Commentaire principal
function validerCommentaire() {
  var elem = document.getElementById("commContent");
  if (!elem) return true;
  var v = elem.value.trim();
  if (!v) return err("comm", "Veuillez saisir votre commentaire avant de publier.");
  if (v.length < 2) return err("comm", "Votre commentaire doit comporter au moins 2 caractères.");
  return err("comm", "");
}

// Validation Réponse ou Edition inline de commentaire
function validerInlineText(form) {
  var ta = form.querySelector("textarea[name='contenu']");
  if (!ta) return true;
  var v = ta.value.trim();
  if (v.length < 2) {
    ta.classList.add("is-invalid");
    return false;
  }
  ta.classList.remove("is-invalid");
  return true;
}

// Validation Signalement
function validerSignalement() {
  var txt = document.getElementById("motifText");
  if (!txt) return true;
  var v = txt.value.trim();
  if (!v || v.length < 5) {
    return err("motif", "Veuillez préciser la raison du signalement (au moins 5 caractères).");
  }
  return err("motif", "");
}

// Validation Rejet Admin
function validerRejet() {
  return lenOk("motif", 5, 200, "La cause du rejet");
}

// Validation Login Admin
function validerLogin() {
  var a = lenOk("login", 3, 30, "L’identifiant");
  var p = document.getElementById("mdp") ? document.getElementById("mdp").value : "";
  var b = p.length >= 6 ? err("mdp", "") : err("mdp", p.length ? "Mot de passe : minimum 6 caractères." : "Le mot de passe est obligatoire.");
  return a && b;
}

document.addEventListener("DOMContentLoaded", function () {
  var form = document.getElementById("admin-login-form");
  if (!form) return;

  form.addEventListener("submit", function (event) {
    if (!validerLogin()) event.preventDefault();
  });
});

// =============================================================================
// SweetAlert2 — Boîte de dialogue de confirmation (identique à la capture)
// =============================================================================
function medixConfirm(title, text, confirmBtnText, onConfirm) {
  if (typeof Swal !== "undefined") {
    Swal.fire({
      title: title || "Confirmation",
      text: text || "Voulez-vous confirmer cette action ?",
      icon: "warning",
      showCancelButton: true,
      reverseButtons: true,
      confirmButtonText: confirmBtnText || "Confirmer",
      cancelButtonText: "Annuler",
      customClass: {
        confirmButton: "swal-medix-confirm",
        cancelButton: "swal-medix-cancel"
      },
      buttonsStyling: false
    }).then(function (result) {
      if (result.isConfirmed && typeof onConfirm === "function") {
        onConfirm();
      }
    });
  } else {
    var bg = document.createElement("div");
    bg.className = "modal-bg";
    bg.innerHTML =
      '<div class="modal-card" style="text-align:center;max-width:400px;padding:2rem;">' +
      '<div style="width:68px;height:68px;border-radius:50%;border:3px solid #f6b26b;color:#f6b26b;display:grid;place-items:center;font-size:2rem;font-weight:700;margin:0 auto 1rem;">!</div>' +
      '<h3 style="margin-bottom:.5rem;">' + (title || "Confirmation") + '</h3>' +
      '<p style="color:var(--mu);margin-bottom:1.5rem;">' + (text || "") + '</p>' +
      '<div style="display:flex;justify-content:center;gap:.75rem;">' +
      '<button type="button" class="btn" id="_fbCancel">Annuler</button>' +
      '<button type="button" class="btn pri" id="_fbOk">' + (confirmBtnText || "Confirmer") + '</button>' +
      '</div></div>';
    document.body.appendChild(bg);
    bg.querySelector("#_fbCancel").onclick = function () { bg.remove(); };
    bg.querySelector("#_fbOk").onclick = function () { bg.remove(); onConfirm(); };
  }
}

function confirmSubmit(form, title, text, confirmText) {
  if (form.dataset.confirmed === "1") {
    return true;
  }
  medixConfirm(title || "Confirmation", text, confirmText || "Confirmer", function () {
    form.dataset.confirmed = "1";
    HTMLFormElement.prototype.submit.call(form);
  });
  return false;
}

function validateAndConfirm(form, validatorFn, title, text, confirmText) {
  if (form.dataset.confirmed === "1") {
    return true;
  }
  if (typeof validatorFn === "function" && !validatorFn(form)) {
    return false;
  }
  medixConfirm(title || "Confirmation", text, confirmText || "Confirmer", function () {
    form.dataset.confirmed = "1";
    HTMLFormElement.prototype.submit.call(form);
  });
  return false;
}

// Délégation globale pour tous les formulaires avec attribut data-confirm
document.addEventListener("submit", function (e) {
  var form = e.target;
  if (!form || !form.getAttribute) return;
  var msg = form.getAttribute("data-confirm");
  if (!msg || form.dataset.confirmed === "1") return;
  e.preventDefault();
  var title = form.getAttribute("data-confirm-title") || "Confirmation";
  var btn = form.getAttribute("data-confirm-btn") || "Confirmer";
  medixConfirm(title, msg, btn, function () {
    form.dataset.confirmed = "1";
    HTMLFormElement.prototype.submit.call(form);
  });
});

// =============================================================================
// Prévisualisation Image / Logo / Fichier (PC & Galerie mobile)
// =============================================================================
function previewUploadImage(input, previewId, fileNameLabelId) {
  var prev = document.getElementById(previewId);
  var lbl = fileNameLabelId ? document.getElementById(fileNameLabelId) : null;
  if (!input || !input.files || !input.files[0]) return;
  var file = input.files[0];
  var sizeKo = Math.max(1, Math.round(file.size / 1024));
  if (lbl) lbl.textContent = file.name + " (" + sizeKo + " Ko)";

  var isImg = (file.type && file.type.indexOf("image/") === 0) || /\.(jpe?g|png|gif|webp|bmp|svg)$/i.test(file.name);
  if (prev && isImg) {
    var reader = new FileReader();
    reader.onload = function (ev) {
      prev.innerHTML = '<img src="' + ev.target.result + '" alt="Aperçu" style="width:100%;height:100%;object-fit:cover;display:block;">';
    };
    reader.readAsDataURL(file);
  }
}

function previewFileName(input, labelId) {
  var lbl = document.getElementById(labelId);
  if (lbl && input && input.files && input.files[0]) {
    var file = input.files[0];
    var sizeKo = Math.max(1, Math.round(file.size / 1024));
    lbl.textContent = file.name + " (" + sizeKo + " Ko)";
  }
}

// =============================================================================
// Recherche instantanée au clavier (Front + Back Office)
// =============================================================================
function debounce(fn, delay) {
  var t;
  return function () {
    var ctx = this, args = arguments;
    clearTimeout(t);
    t = setTimeout(function () { fn.apply(ctx, args); }, delay);
  };
}

function bindLivePagination(pagContainer, callback) {
  if (!pagContainer) return;
  pagContainer.querySelectorAll("a.pg-btn[data-page]").forEach(function (a) {
    a.addEventListener("click", function (ev) {
      ev.preventDefault();
      var p = parseInt(this.getAttribute("data-page"), 10) || 1;
      callback(p);
    });
  });
}

function initLiveGroupSearch() {
  var qInput = document.getElementById("liveGroupQ");
  var stSelect = document.getElementById("liveGroupStatut");
  var ongletInput = document.getElementById("liveGroupOnglet");
  var container = document.getElementById("groupesListContainer");
  var pagContainer = document.getElementById("groupesPagContainer");
  var countBadge = document.getElementById("groupesTotalCount");
  if (!qInput || !container) return;

  var runSearch = function (pageNum) {
    var params = new URLSearchParams({
      page: "gabsi_community_and_forum",
      controller: "groupe",
      action: "liveSearch",
      onglet: ongletInput ? ongletInput.value : "tous",
      q: qInput.value.trim(),
      statut: stSelect ? stSelect.value : "",
      p: pageNum || 1
    });

    fetch("index.php?" + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        container.innerHTML = data.cardsHtml;
        if (pagContainer) pagContainer.innerHTML = data.paginationHtml;
        if (countBadge) countBadge.textContent = data.total + " groupe" + (data.total > 1 ? "s" : "");
        bindLivePagination(pagContainer, runSearch);
      })
      .catch(function () {});
  };

  qInput.addEventListener("input", debounce(function () { runSearch(1); }, 160));
  if (stSelect) stSelect.addEventListener("change", function () { runSearch(1); });
  bindLivePagination(pagContainer, runSearch);
}

function initLivePublicationSearch() {
  var qInput = document.getElementById("livePubQ");
  var catSel = document.getElementById("livePubCat");
  var typeSel = document.getElementById("livePubType");
  var triSel = document.getElementById("livePubTri");
  var gidInput = document.getElementById("livePubGroupId");
  var container = document.getElementById("pubsListContainer");
  var pagContainer = document.getElementById("pubsPagContainer");
  if (!qInput || !container || !gidInput) return;

  var runPubSearch = function (pageNum) {
    var params = new URLSearchParams({
      page: "gabsi_community_and_forum",
      controller: "groupe",
      action: "publicationsSearch",
      id: gidInput.value,
      q: qInput.value.trim(),
      cat: catSel ? catSel.value : "",
      type: typeSel ? typeSel.value : "",
      tri: triSel ? triSel.value : "recent",
      pp: pageNum || 1
    });

    fetch("index.php?" + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.html !== undefined) {
          container.innerHTML = data.html;
          if (pagContainer) pagContainer.innerHTML = data.paginationHtml;
          bindLivePagination(pagContainer, runPubSearch);
        }
      })
      .catch(function () {});
  };

  qInput.addEventListener("input", debounce(function () { runPubSearch(1); }, 160));
  [catSel, typeSel, triSel].forEach(function (el) {
    if (el) el.addEventListener("change", function () { runPubSearch(1); });
  });
  bindLivePagination(pagContainer, runPubSearch);
}

function initLiveMemberSearch() {
  var memInput = document.getElementById("liveMemberFilter");
  var memRows = document.querySelectorAll("#membersList .mem-row");
  if (memInput) {
    memInput.addEventListener("input", function () {
      var val = this.value.trim().toLowerCase();
      memRows.forEach(function (row) {
        var txt = (row.getAttribute("data-search") || row.textContent).toLowerCase();
        row.style.display = txt.indexOf(val) > -1 ? "" : "none";
      });
    });
  }

  var invInput = document.getElementById("liveInviteFilter");
  var invRows = document.querySelectorAll("#inviteUsersList .mem-row");
  if (invInput) {
    invInput.addEventListener("input", function () {
      var val = this.value.trim().toLowerCase();
      var visible = 0;
      invRows.forEach(function (row) {
        var txt = (row.getAttribute("data-search") || row.textContent).toLowerCase();
        var match = txt.indexOf(val) > -1;
        row.style.display = match ? "" : "none";
        if (match) visible++;
      });
      var emptyMsg = document.getElementById("inviteEmptyMsg");
      if (emptyMsg) emptyMsg.classList.toggle("hidden", visible > 0);
    });
  }
}

function initLiveAdminSearches() {
  // 1. Admin Groupes
  var agQ = document.getElementById("liveAdminGroupQ");
  var agSt = document.getElementById("liveAdminGroupStatut");
  var agBody = document.getElementById("adminGroupesBody");
  var agPag = document.getElementById("adminGroupesPag");
  var agTot = document.getElementById("adminGroupesTotal");
  if (agQ && agBody) {
    var runAG = function (p) {
      var params = new URLSearchParams({
        page: "gabsi_community_and_forum",
        controller: "admin",
        action: "groupesSearch",
        q: agQ.value.trim(),
        statut: agSt ? agSt.value : "",
        p: p || 1
      });
      fetch("index.php?" + params.toString())
        .then(function (r) { return r.json(); })
        .then(function (d) {
          agBody.innerHTML = d.html;
          if (agPag) agPag.innerHTML = d.paginationHtml;
          if (agTot) agTot.innerHTML = '<i></i>' + d.total + ' groupe' + (d.total > 1 ? 's' : '');
          bindLivePagination(agPag, runAG);
        });
    };
    agQ.addEventListener("input", debounce(function () { runAG(1); }, 160));
    if (agSt) agSt.addEventListener("change", function () { runAG(1); });
    bindLivePagination(agPag, runAG);
  }

  // 2. Admin Groupe Detail -> Publications du groupe (Niveau 2)
  var agpQ = document.getElementById("liveAdminGrpPubQ");
  var agpId = document.getElementById("liveAdminGrpId");
  var agpSt = document.getElementById("liveAdminGrpPubStatut");
  var agpAu = document.getElementById("liveAdminGrpPubAuteur");
  var agpTri = document.getElementById("liveAdminGrpPubTri");
  var agpBody = document.getElementById("adminGrpPubsBody");
  var agpPag = document.getElementById("adminGrpPubsPag");
  var agpTot = document.getElementById("adminGrpPubsTotal");
  if (agpQ && agpBody && agpId) {
    var runAGP = function (pp) {
      var params = new URLSearchParams({
        page: "gabsi_community_and_forum",
        controller: "admin",
        action: "groupePubsSearch",
        id: agpId.value,
        q: agpQ.value.trim(),
        statut: agpSt ? agpSt.value : "",
        auteur: agpAu ? agpAu.value : 0,
        tri: agpTri ? agpTri.value : "recent",
        pp: pp || 1
      });
      fetch("index.php?" + params.toString())
        .then(function (r) { return r.json(); })
        .then(function (d) {
          agpBody.innerHTML = d.html;
          if (agpPag) agpPag.innerHTML = d.paginationHtml;
          if (agpTot) agpTot.innerHTML = '<i></i>' + d.total + ' publication' + (d.total > 1 ? 's' : '');
          bindLivePagination(agpPag, runAGP);
        });
    };
    agpQ.addEventListener("input", debounce(function () { runAGP(1); }, 160));
    [agpSt, agpAu, agpTri].forEach(function (el) {
      if (el) el.addEventListener("change", function () { runAGP(1); });
    });
    bindLivePagination(agpPag, runAGP);
  }

  // 3. Admin Toutes les Publications
  var apQ = document.getElementById("liveAdminPubQ");
  var apGrp = document.getElementById("liveAdminPubGrp");
  var apSt = document.getElementById("liveAdminPubStatut");
  var apTri = document.getElementById("liveAdminPubTri");
  var apBody = document.getElementById("adminPubsBody");
  var apPag = document.getElementById("adminPubsPag");
  var apTot = document.getElementById("adminPubsTotal");
  if (apQ && apBody) {
    var runAP = function (p) {
      var params = new URLSearchParams({
        page: "gabsi_community_and_forum",
        controller: "admin",
        action: "publicationsSearch",
        q: apQ.value.trim(),
        groupe_id: apGrp ? apGrp.value : 0,
        statut: apSt ? apSt.value : "",
        tri: apTri ? apTri.value : "signalee",
        p: p || 1
      });
      fetch("index.php?" + params.toString())
        .then(function (r) { return r.json(); })
        .then(function (d) {
          apBody.innerHTML = d.html;
          if (apPag) apPag.innerHTML = d.paginationHtml;
          if (apTot) apTot.innerHTML = '<i></i>' + d.total + ' publication' + (d.total > 1 ? 's' : '');
          bindLivePagination(apPag, runAP);
        });
    };
    apQ.addEventListener("input", debounce(function () { runAP(1); }, 160));
    [apGrp, apSt, apTri].forEach(function (el) {
      if (el) el.addEventListener("change", function () { runAP(1); });
    });
    bindLivePagination(apPag, runAP);
  }
}

// =============================================================================
// Like / Dislike AJAX sur publication
// =============================================================================
function submitReactionAjax(form, event) {
  event.preventDefault();
  var fd = new FormData(form);
  fd.append("ajax", "1");

  fetch(form.action, { method: "POST", body: fd })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      var bar = form.closest(".react-bar");
      if (!bar) return;
      var likeBtn = bar.querySelector("[data-react='like']");
      var dislikeBtn = bar.querySelector("[data-react='dislike']");
      if (likeBtn) {
        likeBtn.classList.toggle("on-like", data.userReaction === "like");
        var lc = likeBtn.querySelector(".react-count");
        if (lc) lc.textContent = data.nbLikes;
      }
      if (dislikeBtn) {
        dislikeBtn.classList.toggle("on-dislike", data.userReaction === "dislike");
        var dc = dislikeBtn.querySelector(".react-count");
        if (dc) dc.textContent = data.nbDislikes;
      }
    })
    .catch(function () {
      HTMLFormElement.prototype.submit.call(form);
    });
  return false;
}

document.addEventListener("DOMContentLoaded", function () {
  initLiveGroupSearch();
  initLivePublicationSearch();
  initLiveMemberSearch();
  initLiveAdminSearches();
});
