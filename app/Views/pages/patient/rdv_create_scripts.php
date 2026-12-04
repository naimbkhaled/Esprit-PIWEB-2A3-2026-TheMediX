<script>
document.addEventListener('DOMContentLoaded', function () {
    var specSelect = document.getElementById('filter-spec');
    if (specSelect) {
        specSelect.addEventListener('change', function () {
            specSelect.form.submit();
        });
    }
});
</script>
