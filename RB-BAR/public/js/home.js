document.addEventListener('DOMContentLoaded', () => {
    const recommendation = document.querySelector('#plan-recommendation');
    const action = document.querySelector('#plan-action');

    document.querySelectorAll('[data-plan]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-plan]').forEach((option) => option.classList.remove('is-selected'));
            button.classList.add('is-selected');
            recommendation.textContent = button.dataset.message;
            action.href = button.dataset.href;
            action.textContent = button.dataset.href.startsWith('/eventos') ? 'Ver próximos eventos' : 'Ver opciones del menú';
            action.focus();
        });
    });
});
