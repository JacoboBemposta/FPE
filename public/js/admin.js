// =====================================================
// admin.js - Carga asíncrona de cursos, módulos y unidades
// (sin inline event handlers para cumplir con CSP)
// =====================================================

// 1. Registrar listeners de acordeón y switch de suscripciones
document.querySelectorAll('.accordion-collapse').forEach(collapse => {
    collapse.addEventListener('shown.bs.collapse', function () {
        const familiaId = this.id.replace('familiaCollapse', '');
        loadCursos(familiaId);
    });
});

const switchSuscripciones = document.getElementById('sistemaSuscripciones');
if (switchSuscripciones) {
    switchSuscripciones.removeAttribute('onchange');
    switchSuscripciones.addEventListener('change', function () {
        toggleSistemaSuscripciones(this);
    });
}

// 2. Listeners para modales genéricos
const editModal = document.getElementById('editarCursoModal');
if (editModal) {
    editModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;
        const cursoId = button.getAttribute('data-curso-id');
        document.getElementById('editCursoId').value = cursoId;
        document.getElementById('editCursoCodigo').value = button.getAttribute('data-codigo') || '';
        document.getElementById('editCursoNombre').value = button.getAttribute('data-nombre') || '';
        document.getElementById('editCursoCualificacion').value = button.getAttribute('data-cualificacion') || '';
        document.getElementById('editCursoHoras').value = button.getAttribute('data-horas') || '';
        document.getElementById('editCursoFamilia').value = button.getAttribute('data-familia-id') || '';
        document.getElementById('editarCursoForm').action = `/admin/cursos/${cursoId}`;
    });
}

const addModuloModal = document.getElementById('agregarModuloModal');
if (addModuloModal) {
    addModuloModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;
        const cursoId = button.getAttribute('data-curso-id');
        document.getElementById('addModuloCursoId').value = cursoId;
        document.getElementById('addModuloCodigo').value = '';
        document.getElementById('addModuloNombre').value = '';
        document.getElementById('addModuloHoras').value = '';
        document.getElementById('agregarModuloForm').action = `/admin/cursos/${cursoId}/modulos`;
    });
}

const addUnidadModal = document.getElementById('agregarUnidadModal');
if (addUnidadModal) {
    addUnidadModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;
        const moduloId = button.getAttribute('data-modulo-id');
        document.getElementById('addUnidadModuloId').value = moduloId;
        document.getElementById('addUnidadCodigo').value = '';
        document.getElementById('addUnidadNombre').value = '';
        document.getElementById('addUnidadHoras').value = '';
    });
}

// =============================================
// 3. Función principal: cargar cursos
// =============================================
window.loadCursos = function(familiaId) {
    const container = document.getElementById(`cursos-container-${familiaId}`);
    if (!container || container.dataset.loaded === 'true') {
        return;
    }

    const url = container.dataset.url;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    container.innerHTML = `
        <div class="d-flex justify-content-center py-3">
            <div class="spinner-border spinner-border-sm text-secondary" role="status">
                <span class="visually-hidden">Cargando cursos...</span>
            </div>
        </div>
    `;

    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => {
                throw new Error(`HTTP ${response.status}: ${text.substring(0, 200)}`);
            });
        }
        return response.json();
    })
    .then(cursos => {
        if (!Array.isArray(cursos)) throw new Error('Respuesta no es array');
        if (cursos.length === 0) {
            container.innerHTML = `<div class="p-3 text-center text-muted small">No hay cursos registrados en esta familia profesional.</div>`;
        } else {
            container.innerHTML = cursos.map(curso => `
                <div class="curso-item card mb-2" data-curso-id="${curso.id}">
                    <div class="card-header py-2 px-3 curso-header" data-curso-id="${curso.id}" style="cursor:pointer;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="rf-code">${curso.codigo}</span>
                                <span class="fw-semibold small text-dark">${curso.nombre}</span>
                                <span class="rf-status-badge rf-status-neutral">${curso.horas || 0} h</span>
                                <span class="rf-status-badge rf-status-neutral">${curso.modulos_count || 0} módulos</span>
                                <i class="fas fa-chevron-down text-muted small ms-1 toggle-icon" id="toggle-icon-${curso.id}"></i>
                            </div>
                            <div class="rf-row-actions">
                                <button type="button"
                                        class="btn rf-icon-btn"
                                        title="Editar curso"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editarCursoModal"
                                        data-curso-id="${curso.id}"
                                        data-codigo="${curso.codigo}"
                                        data-nombre="${curso.nombre}"
                                        data-cualificacion="${curso.cualificacion || ''}"
                                        data-horas="${curso.horas || ''}"
                                        data-familia-id="${curso.familia_profesional_id}">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <form action="/admin/cursos/${curso.id}" method="POST" class="d-inline delete-curso-form">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn rf-icon-btn rf-icon-btn-danger" title="Eliminar curso">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="card-body modulos-body p-3 border-top" id="modulos-body-${curso.id}" style="display: none; background-color: var(--rf-bg-canvas);">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                            <span class="small fw-semibold text-muted text-uppercase">Módulos formativos (${curso.modulos_count || 0})</span>
                            <button type="button"
                                    class="btn btn-primary btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#agregarModuloModal"
                                    data-curso-id="${curso.id}">
                                <i class="fas fa-plus"></i>Añadir módulo
                            </button>
                        </div>
                        <div id="modulos-container-${curso.id}" class="modulos-container">
                            <div class="d-flex justify-content-center py-2">
                                <div class="spinner-border spinner-border-sm text-secondary"></div>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');

            container.querySelectorAll('.curso-header').forEach(header => {
                header.addEventListener('click', function(e) {
                    if (e.target.closest('button, form, a')) return;
                    const cursoId = this.dataset.cursoId;
                    if (cursoId) toggleModulos(cursoId);
                });
            });

            container.querySelectorAll('.delete-curso-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm('¿Estás seguro de eliminar este curso?')) {
                        e.preventDefault();
                    }
                });
            });
        }
        container.dataset.loaded = 'true';
    })
    .catch(error => {
        console.error('Error en loadCursos:', error);
        container.innerHTML = `
            <div class="alert alert-danger text-center mb-0">
                Error al cargar los cursos: <small>${error.message}</small>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-secondary retry-load-cursos-btn" data-familia-id="${familiaId}">
                        <i class="fas fa-rotate"></i>Reintentar
                    </button>
                </div>
            </div>
        `;
        const retryBtn = container.querySelector('.retry-load-cursos-btn');
        if (retryBtn) {
            retryBtn.addEventListener('click', function() {
                loadCursos(this.dataset.familiaId);
            });
        }
    });
};

// =============================================
// 4. Toggle de módulos y carga de módulos
// =============================================
window.toggleModulos = function(cursoId) {
    const body = document.getElementById(`modulos-body-${cursoId}`);
    const icon = document.getElementById(`toggle-icon-${cursoId}`);
    if (!body) return;
    if (body.style.display === 'none' || body.style.display === '') {
        body.style.display = 'block';
        if (icon) { icon.classList.remove('fa-chevron-down'); icon.classList.add('fa-chevron-up'); }
        const container = document.getElementById(`modulos-container-${cursoId}`);
        if (container && container.dataset.loaded !== 'true') {
            loadModulos(cursoId);
        }
    } else {
        body.style.display = 'none';
        if (icon) { icon.classList.remove('fa-chevron-up'); icon.classList.add('fa-chevron-down'); }
    }
};

window.loadModulos = function(cursoId) {
    const container = document.getElementById(`modulos-container-${cursoId}`);
    if (!container || container.dataset.loaded === 'true') return;
    const url = `/admin/cursos/${cursoId}/modulos`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    container.innerHTML = `<div class="d-flex justify-content-center py-2"><div class="spinner-border spinner-border-sm text-secondary"></div></div>`;

    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        }
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    })
    .then(modulos => {
        if (!Array.isArray(modulos)) throw new Error('Respuesta no es array');
        if (modulos.length === 0) {
            container.innerHTML = `<p class="text-muted small mb-0">Este curso no tiene módulos asignados todavía.</p>`;
        } else {
            container.innerHTML = modulos.map(modulo => {
                const deleteUrl = `/admin/cursos/${cursoId}/modulos/${modulo.id}`;
                return `
                    <div class="modulo-item bg-white border rounded p-3 mb-2" data-modulo-id="${modulo.id}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="rf-code">${modulo.codigo}</span>
                                <span class="fw-medium small text-dark">${modulo.nombre}</span>
                                <span class="rf-status-badge rf-status-neutral">${modulo.horas || 0} h</span>
                                <span class="rf-status-badge rf-status-neutral">${modulo.unidades_count || 0} unidades</span>
                            </div>
                            <div class="rf-row-actions">
                                <button type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#agregarUnidadModal"
                                        data-modulo-id="${modulo.id}">
                                    <i class="fas fa-plus"></i>Unidad
                                </button>
                                <form action="${deleteUrl}" method="POST" class="d-inline delete-modulo-form">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn rf-icon-btn rf-icon-btn-danger" title="Eliminar módulo">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div id="unidades-container-${modulo.id}" class="unidades-container mt-2">
                            <button type="button" class="btn btn-secondary btn-sm load-unidades-btn" data-modulo-id="${modulo.id}">
                                <i class="fas fa-list-ul"></i>Ver unidades formativas
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            container.querySelectorAll('.delete-modulo-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm('¿Estás seguro de eliminar este módulo?')) {
                        e.preventDefault();
                    }
                });
            });

            container.querySelectorAll('.load-unidades-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const moduloId = this.dataset.moduloId;
                    if (moduloId) loadUnidades(moduloId);
                });
            });
        }
        container.dataset.loaded = 'true';
    })
    .catch(error => {
        console.error('Error cargando módulos:', error);
        container.innerHTML = `<div class="alert alert-danger mb-0">Error: ${error.message}</div>`;
    });
};

// =============================================
// 5. Carga de unidades
// =============================================
window.loadUnidades = function(moduloId) {
    const container = document.getElementById(`unidades-container-${moduloId}`);
    if (!container || container.dataset.loaded === 'true') return;
    const url = `/admin/modulos/${moduloId}/unidades`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    container.innerHTML = `<div class="py-1"><div class="spinner-border spinner-border-sm text-secondary"></div></div>`;

    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        }
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    })
    .then(unidades => {
        if (!Array.isArray(unidades)) throw new Error('Respuesta no es array');
        if (unidades.length === 0) {
            container.innerHTML = `<p class="text-muted small mb-0">Sin unidades formativas.</p>`;
        } else {
            const sorted = unidades.sort((a,b) => (a.codigo||'').localeCompare(b.codigo||''));
            container.innerHTML = `
                <div class="pt-2 border-top">
                    <ul class="list-group list-group-flush">
                        ${sorted.map(u => `
                            <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-0 bg-transparent">
                                <span class="small">
                                    <span class="rf-code me-1">${u.codigo}</span>
                                    ${u.nombre}
                                    <span class="text-muted ms-1">(${u.horas || 0} h)</span>
                                </span>
                                <form action="/admin/unidades/${u.id}" method="POST" class="d-inline delete-unidad-form">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn rf-icon-btn rf-icon-btn-danger" title="Eliminar unidad">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </li>
                        `).join('')}
                    </ul>
                </div>
            `;

            container.querySelectorAll('.delete-unidad-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm('¿Estás seguro de eliminar esta unidad?')) {
                        e.preventDefault();
                    }
                });
            });
        }
        container.dataset.loaded = 'true';
    })
    .catch(error => {
        console.error('Error cargando unidades:', error);
        container.innerHTML = `<div class="alert alert-danger mb-0">Error: ${error.message}</div>`;
    });
};

// =============================================
// 6. Función para el switch de suscripciones
// =============================================
window.toggleSistemaSuscripciones = function(checkbox) {
    const estado = document.getElementById('estadoActual');
    if (estado) {
        estado.textContent = 'ACTUALIZANDO...';
        estado.className = 'rf-status-badge rf-status-warning';
    }
    checkbox.disabled = true;

    fetch('/admin/toggle-suscripciones', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ activo: checkbox.checked })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (estado) {
                estado.textContent = checkbox.checked ? 'ACTIVO' : 'INACTIVO';
                estado.className = `rf-status-badge ${checkbox.checked ? 'rf-status-success' : 'rf-status-neutral'}`;
            }
            mostrarNotificacion('Sistema de suscripciones ' + (checkbox.checked ? 'activado' : 'desactivado'), 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            throw new Error(data.message || 'Error');
        }
    })
    .catch(error => {
        checkbox.checked = !checkbox.checked;
        if (estado) {
            estado.textContent = checkbox.checked ? 'ACTIVO' : 'INACTIVO';
            estado.className = `rf-status-badge ${checkbox.checked ? 'rf-status-success' : 'rf-status-neutral'}`;
        }
        mostrarNotificacion('Error: ' + error.message, 'danger');
    })
    .finally(() => checkbox.disabled = false);
};

window.mostrarNotificacion = function(mensaje, tipo) {
    const alertType = tipo === 'error' ? 'danger' : tipo;
    const div = document.createElement('div');
    div.className = `alert alert-${alertType} alert-dismissible fade show position-fixed`;
    div.style.top = '80px';
    div.style.right = '20px';
    div.style.zIndex = '9999';
    div.innerHTML = `${mensaje} <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>`;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 3000);
};
