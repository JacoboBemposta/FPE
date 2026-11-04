// public/js/academia-cursos.js
document.addEventListener('DOMContentLoaded', function() {

    // 1. Limpiar onclick residuales en botones de acordeón
    const accordionButtons = document.querySelectorAll('.family-header-modern .btn-link');
    accordionButtons.forEach(function(button) {
        button.removeAttribute('onclick');
    });

    // 2. Filtro rápido por texto y familia profesional
    const filtroTexto = document.getElementById('filtroCursoTexto');
    const filtroFamilia = document.getElementById('filtroFamiliaSelect');
    const limpiarBtn = document.getElementById('limpiarFiltroCursosBtn');
    const toggleAllBtn = document.getElementById('toggleAllFamiliasBtn');
    const familyCards = document.querySelectorAll('.family-card-modern');
    let allExpanded = false;

    function aplicarFiltroCursos() {
        const query = (filtroTexto ? filtroTexto.value : '').trim().toLowerCase();
        const familiaId = filtroFamilia ? filtroFamilia.value : '';

        familyCards.forEach(function(card) {
            const cardFamiliaId = card.getAttribute('data-familia-id');
            const matchesFamilia = !familiaId || cardFamiliaId === familiaId;
            const courseCols = card.querySelectorAll('.course-item-col');
            const collapseEl = card.querySelector('.accordion-collapse');
            const btnEl = card.querySelector('.family-header-modern .btn-link');

            if (!matchesFamilia) {
                card.style.display = 'none';
                return;
            }

            let visibleCourses = 0;
            courseCols.forEach(function(col) {
                const searchStr = col.getAttribute('data-course-search') || '';
                if (!query || searchStr.indexOf(query) !== -1) {
                    col.style.display = '';
                    visibleCourses++;
                } else {
                    col.style.display = 'none';
                }
            });

            if (visibleCourses > 0) {
                card.style.display = '';
                if ((query || familiaId) && collapseEl) {
                    collapseEl.classList.add('show');
                    if (btnEl) {
                        btnEl.classList.remove('collapsed');
                        btnEl.setAttribute('aria-expanded', 'true');
                    }
                }
            } else {
                card.style.display = 'none';
            }
        });
    }

    if (filtroTexto) {
        filtroTexto.addEventListener('input', aplicarFiltroCursos);
    }
    if (filtroFamilia) {
        filtroFamilia.addEventListener('change', aplicarFiltroCursos);
    }
    if (limpiarBtn) {
        limpiarBtn.addEventListener('click', function() {
            if (filtroTexto) filtroTexto.value = '';
            if (filtroFamilia) filtroFamilia.value = '';
            familyCards.forEach(function(card) {
                card.style.display = '';
                card.querySelectorAll('.course-item-col').forEach(function(col) {
                    col.style.display = '';
                });
                const collapseEl = card.querySelector('.accordion-collapse');
                const btnEl = card.querySelector('.family-header-modern .btn-link');
                if (collapseEl) collapseEl.classList.remove('show');
                if (btnEl) {
                    btnEl.classList.add('collapsed');
                    btnEl.setAttribute('aria-expanded', 'false');
                }
            });
            allExpanded = false;
            if (toggleAllBtn) {
                toggleAllBtn.innerHTML = '<i class="fas fa-expand-alt me-1"></i>Expandir todo';
            }
        });
    }
    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function() {
            allExpanded = !allExpanded;
            familyCards.forEach(function(card) {
                if (card.style.display === 'none') return;
                const collapseEl = card.querySelector('.accordion-collapse');
                const btnEl = card.querySelector('.family-header-modern .btn-link');
                if (collapseEl) {
                    if (allExpanded) {
                        collapseEl.classList.add('show');
                    } else {
                        collapseEl.classList.remove('show');
                    }
                }
                if (btnEl) {
                    if (allExpanded) {
                        btnEl.classList.remove('collapsed');
                        btnEl.setAttribute('aria-expanded', 'true');
                    } else {
                        btnEl.classList.add('collapsed');
                        btnEl.setAttribute('aria-expanded', 'false');
                    }
                }
            });
            this.innerHTML = allExpanded
                ? '<i class="fas fa-compress-alt me-1"></i>Contraer todo'
                : '<i class="fas fa-expand-alt me-1"></i>Expandir todo';
        });
    }
});
