/**
 * Mostrar/ocultar contraseña en el login y en los formularios de usuarios.
 *
 * El botón declara el id del input con [data-password-toggle] y contiene dos
 * iconos: [data-password-icon="show"] y [data-password-icon="hide"]. No hay
 * lógica inline en Blade; este módulo se carga con @vite en la vista.
 */
const init = () => {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);

        if (!input) return;

        const showIcon = button.querySelector('[data-password-icon="show"]');
        const hideIcon = button.querySelector('[data-password-icon="hide"]');

        button.addEventListener('click', () => {
            const visible = input.type === 'text';

            input.type = visible ? 'password' : 'text';

            button.setAttribute('aria-pressed', visible ? 'false' : 'true');
            button.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');

            showIcon?.classList.toggle('hidden', !visible);
            hideIcon?.classList.toggle('hidden', visible);

            input.focus({ preventScroll: true });
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
