<script>
document.addEventListener('DOMContentLoaded', function () {
    var emailInput = document.getElementById('login-email');
    if (emailInput && emailInput.value === '') {
        emailInput.focus();
    }
});
</script>
