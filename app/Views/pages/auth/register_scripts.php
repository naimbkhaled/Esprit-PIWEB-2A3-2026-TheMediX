<script>
document.addEventListener('DOMContentLoaded', function () {
    var roleInput = document.getElementById('reg-role');
    var buttons = document.querySelectorAll('[data-role-choice]');
    var patientFields = document.querySelectorAll('.patient-fields');
    var doctorFields = document.querySelectorAll('.doctor-fields');
    var doctorRequired = ['reg-specialite', 'reg-ordre', 'reg-cabinet'];

    function setRole(role) {
        if (roleInput) {
            roleInput.value = role;
        }
        buttons.forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-role-choice') === role);
        });
        patientFields.forEach(function (el) {
            el.classList.toggle('hidden', role !== 'patient');
        });
        doctorFields.forEach(function (el) {
            el.classList.toggle('hidden', role !== 'medecin');
        });
        doctorRequired.forEach(function (id) {
            var input = document.getElementById(id);
            if (input) {
                if (role === 'medecin') {
                    input.setAttribute('required', 'required');
                } else {
                    input.removeAttribute('required');
                }
            }
        });
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setRole(btn.getAttribute('data-role-choice'));
        });
    });
});
</script>
