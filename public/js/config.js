// public/js/config.js
// Activar hojas de estilo cargadas de forma asíncrona (al ser un script defer, el DOM ya está parseado)
(function () {
    function activateAsyncStylesheets() {
        document.querySelectorAll('link[data-async-css]').forEach(function (link) {
            if (link.media !== 'all') {
                link.media = 'all';
            }
        });
    }

    activateAsyncStylesheets();

    document.addEventListener('DOMContentLoaded', function () {
        activateAsyncStylesheets();

        window.REDFPE = {
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
            routes: {
                updateRole: document.querySelector('meta[name="update-role-route"]')?.content || ''
            },
            user: {
                rol: document.querySelector('meta[name="user-rol"]')?.content || ''
            }
        };
    });

    window.addEventListener('load', activateAsyncStylesheets);
})();
