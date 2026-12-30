<script>
document.addEventListener('DOMContentLoaded', function () {
    var roleSelect = document.getElementById('cu-role');
    var patientFields = document.querySelectorAll('.patient-fields');
    var doctorFields = document.querySelectorAll('.doctor-fields');
    var docReq = ['cu-spec', 'cu-ordre', 'cu-cab'];

    function syncFields() {
        var role = roleSelect ? roleSelect.value : 'patient';
        patientFields.forEach(function (el) {
            el.classList.toggle('hidden', role !== 'patient');
        });
        doctorFields.forEach(function (el) {
            el.classList.toggle('hidden', role !== 'medecin');
        });
        docReq.forEach(function (id) {
            var input = document.getElementById(id);
            if (input) {
                if (role === 'medecin') {
                    input.setAttribute('data-required', '1');
                } else {
                    input.removeAttribute('data-required');
                    input.removeAttribute('required');
                }
            }
        });
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', syncFields);
        syncFields();
    }
});
</script>
