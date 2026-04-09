document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.role-btn');
    const hiddenInput = document.getElementById('selected_role');

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            buttons.forEach((btn) => btn.classList.remove('active'));
            button.classList.add('active');
            hiddenInput.value = button.dataset.role;
        });
    });
});
