document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('select[data-meet-mode]').forEach(function (modeSel) {
        var form = modeSel.closest('form');
        if (!form) return;
        var wrap = form.querySelector('[data-meet-email-wrap]');
        var lbl = form.querySelector('[data-meet-email-label]');
        function syncMeetField() {
            if (!wrap) return;
            var val = modeSel.value;
            var isRemote = val === 'teams_outlook' || val === 'google_meet_gmail';
            wrap.classList.toggle('hidden', !isRemote);
            if (lbl) {
                lbl.textContent = val === 'teams_outlook'
                    ? 'Adresse e-mail Outlook / Teams'
                    : 'Adresse Gmail / Google Meet';
            }
        }
        modeSel.addEventListener('change', syncMeetField);
        syncMeetField();
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (form.dataset.confirmed === '1') {
                delete form.dataset.confirmed;
                return;
            }

            var message = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
            ev.preventDefault();

            function submitConfirmedForm() {
                form.dataset.confirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    if (ev.submitter && ev.submitter.form === form) {
                        form.requestSubmit(ev.submitter);
                    } else {
                        form.requestSubmit();
                    }
                } else {
                    form.submit();
                }
            }

            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    title: form.getAttribute('data-confirm-title') || 'Confirmer cette action',
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmer',
                    cancelButtonText: 'Annuler',
                    reverseButtons: true,
                    focusCancel: true
                }).then(function (result) {
                    if (result.isConfirmed) {
                        submitConfirmedForm();
                    }
                });
            } else if (window.confirm(message)) {
                submitConfirmedForm();
            }
        });
    });

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var valid = true;
            form.querySelectorAll('.js-field-err').forEach(function (el) {
                el.remove();
            });

            var fields = form.querySelectorAll('input[required], select[required], textarea[required], input[data-required="1"], select[data-required="1"], textarea[data-required="1"], input[data-vtype="url"]');
            fields.forEach(function (field) {
                if (field.disabled || field.closest('.hidden')) {
                    return;
                }
                var val = field.value.trim();
                var isReq = field.hasAttribute('required') || field.getAttribute('data-required') === '1';
                var errMsg = '';
                var minLenAttr = field.getAttribute('data-minlen') || field.getAttribute('minlength');
                var maxLenAttr = field.getAttribute('data-maxlen') || field.getAttribute('maxlength');
                var minDateAttr = field.getAttribute('data-min-date');
                var maxDateAttr = field.getAttribute('data-max-date');
                if (val === '' && isReq) {
                    errMsg = 'Ce champ est obligatoire.';
                } else if (val !== '' && (field.type === 'email' || field.dataset.vtype === 'email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    errMsg = 'Adresse e-mail invalide.';
                } else if (val !== '' && field.dataset.vtype === 'url' && !/^https?:\/\/[^\s/$.?#].[^\s]*$/i.test(val)) {
                    errMsg = 'Le lien doit être une URL valide commençant par https:// ou http://.';
                } else if (val !== '' && minLenAttr) {
                    var minLen = parseInt(minLenAttr, 10);
                    if (val.length < minLen) {
                        errMsg = 'Minimum ' + minLen + ' caractères requis.';
                    }
                } else if (maxLenAttr) {
                    var maxLen = parseInt(maxLenAttr, 10);
                    if (val.length > maxLen) {
                        errMsg = 'Maximum ' + maxLen + ' caractères autorisés.';
                    }
                }
                if (errMsg === '' && val !== '' && minDateAttr && val < minDateAttr) {
                    errMsg = 'La date ne peut pas être antérieure au ' + minDateAttr + '.';
                }
                if (errMsg === '' && val !== '' && maxDateAttr && val > maxDateAttr) {
                    errMsg = 'La date ne peut pas dépasser le ' + maxDateAttr + '.';
                }

                if (errMsg !== '') {
                    valid = false;
                    var span = document.createElement('span');
                    span.className = 'field-err js-field-err';
                    span.textContent = errMsg;
                    field.parentElement.appendChild(span);
                }
            });

            var pass = form.querySelector('input[name="mot_de_passe"], input[name="nouveau_mot_de_passe"]');
            var conf = form.querySelector('input[name="confirmation"]');
            if (pass && conf && !conf.closest('.hidden') && pass.value !== '' && conf.value !== pass.value) {
                valid = false;
                var spanConf = document.createElement('span');
                spanConf.className = 'field-err js-field-err';
                spanConf.textContent = 'Les mots de passe ne correspondent pas.';
                conf.parentElement.appendChild(spanConf);
            }

            if (!valid) {
                ev.preventDefault();
            }
        });
    });
});
