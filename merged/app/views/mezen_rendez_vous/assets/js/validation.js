document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var message = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
            if (!window.confirm(message)) {
                ev.preventDefault();
            }
        });
    });

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var valid = true;
            form.querySelectorAll('.js-field-err').forEach(function (el) {
                el.remove();
            });

            var fields = form.querySelectorAll('input[required], select[required], textarea[required]');
            fields.forEach(function (field) {
                if (field.disabled || field.closest('.hidden')) {
                    return;
                }
                var val = field.value.trim();
                var errMsg = '';
                if (val === '') {
                    errMsg = 'Ce champ est obligatoire.';
                } else if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    errMsg = 'Adresse e-mail invalide.';
                } else if (field.getAttribute('minlength')) {
                    var minLen = parseInt(field.getAttribute('minlength'), 10);
                    if (val.length < minLen) {
                        errMsg = 'Minimum ' + minLen + ' caractères requis.';
                    }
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
