'use strict';

const API_URL = 'api/people.php';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const form = document.getElementById('personForm');
const formTitle = document.getElementById('formTitle');
const submitButton = document.getElementById('submitButton');
const resetButton = document.getElementById('resetButton');
const searchInput = document.getElementById('searchInput');
const tableBody = document.getElementById('peopleTableBody');
const alertBox = document.getElementById('alertBox');
const paginationInfo = document.getElementById('paginationInfo');
const pageIndicator = document.getElementById('pageIndicator');
const perPageSelect = document.getElementById('perPageSelect');
const firstPageButton = document.getElementById('firstPageButton');
const prevPageButton = document.getElementById('prevPageButton');
const nextPageButton = document.getElementById('nextPageButton');
const lastPageButton = document.getElementById('lastPageButton');

const fields = {
    id: document.getElementById('personId'),
    nombre: document.getElementById('nombre'),
    direccion: document.getElementById('direccion'),
    edad: document.getElementById('edad'),
    email: document.getElementById('email'),
    telefono: document.getElementById('telefono'),
};

const paginationState = {
    page: 1,
    perPage: Number(perPageSelect?.value || 10),
    total: 0,
    totalPages: 1,
};

let searchTimer = null;
let isSubmitting = false;
let activeSearchController = null;

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function showAlert(message, type = 'success') {
    alertBox.textContent = message;
    alertBox.className = `alert alert-${type}`;
    alertBox.hidden = false;

    window.clearTimeout(showAlert.timer);
    showAlert.timer = window.setTimeout(() => {
        alertBox.hidden = true;
    }, 4200);
}

function clearFieldErrors() {
    document.querySelectorAll('.field-error').forEach((element) => {
        element.textContent = '';
    });
}

function showFieldErrors(errors = {}) {
    clearFieldErrors();

    Object.entries(errors).forEach(([field, message]) => {
        const errorElement = document.querySelector(`[data-error-for="${field}"]`);
        if (errorElement) {
            errorElement.textContent = message;
        }
    });
}

function getFriendlyHttpMessage(status, fallback) {
    const messages = {
        400: 'La petición no tiene un formato válido.',
        404: 'No se encontró el registro solicitado.',
        413: 'La información enviada es demasiado grande.',
        419: 'La sesión de seguridad expiró. Recarga la página e intenta de nuevo.',
        422: 'Hay campos inválidos. Revisa el formulario.',
        429: 'Demasiadas operaciones en poco tiempo. Intenta de nuevo en unos segundos.',
        500: 'Ocurrió un error en el servidor.',
    };

    return fallback || messages[status] || 'Ocurrió un error en la petición.';
}

async function request(url, options = {}) {
    const response = await fetch(url, {
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
            ...(options.headers ?? {}),
        },
        ...options,
    });

    const payload = await response.json().catch(() => ({
        success: false,
        message: 'Respuesta inválida del servidor.',
    }));

    if (!response.ok) {
        const error = new Error(getFriendlyHttpMessage(response.status, payload.message));
        error.payload = payload;
        throw error;
    }

    return payload;
}

function getFormData() {
    return {
        nombre: fields.nombre.value.trim(),
        direccion: fields.direccion.value.trim(),
        edad: Number(fields.edad.value),
        email: fields.email.value.trim(),
        telefono: fields.telefono.value.trim(),
    };
}

function resetForm() {
    form.reset();
    fields.id.value = '';
    formTitle.textContent = 'Nuevo registro';
    submitButton.textContent = 'Guardar registro';
    clearFieldErrors();
}

function updatePagination(meta = {}) {
    paginationState.page = Number(meta.page || 1);
    paginationState.perPage = Number(meta.per_page || paginationState.perPage || 10);
    paginationState.total = Number(meta.total || 0);
    paginationState.totalPages = Math.max(1, Number(meta.total_pages || 1));

    if (perPageSelect && Number(perPageSelect.value) !== paginationState.perPage) {
        perPageSelect.value = String(paginationState.perPage);
    }

    const hasRecords = paginationState.total > 0;
    const start = hasRecords ? ((paginationState.page - 1) * paginationState.perPage) + 1 : 0;
    const end = hasRecords ? Math.min(start + paginationState.perPage - 1, paginationState.total) : 0;

    paginationInfo.textContent = hasRecords
        ? `Mostrando ${start}–${end} de ${paginationState.total} registros.`
        : 'No hay registros para mostrar.';

    pageIndicator.textContent = `Página ${paginationState.page} de ${paginationState.totalPages}`;

    const isFirstPage = paginationState.page <= 1;
    const isLastPage = paginationState.page >= paginationState.totalPages;

    firstPageButton.disabled = isFirstPage;
    prevPageButton.disabled = isFirstPage;
    nextPageButton.disabled = isLastPage;
    lastPageButton.disabled = isLastPage;
}

function setPaginationLoading() {
    paginationInfo.textContent = 'Cargando información...';
    pageIndicator.textContent = `Página ${paginationState.page} de ${paginationState.totalPages}`;
    firstPageButton.disabled = true;
    prevPageButton.disabled = true;
    nextPageButton.disabled = true;
    lastPageButton.disabled = true;
}

function renderRows(people) {
    if (!people.length) {
        tableBody.innerHTML = '<tr><td colspan="7" class="empty-state">No hay registros para mostrar.</td></tr>';
        return;
    }

    tableBody.innerHTML = people.map((person) => `
        <tr>
            <td>${escapeHtml(person.id)}</td>
            <td>${escapeHtml(person.nombre)}</td>
            <td>${escapeHtml(person.direccion)}</td>
            <td>${escapeHtml(person.edad)}</td>
            <td>${escapeHtml(person.email || '-')}</td>
            <td>${escapeHtml(person.telefono || '-')}</td>
            <td>
                <div class="actions">
                    <button class="button button-small" type="button" data-action="edit" data-id="${escapeHtml(person.id)}">Editar</button>
                    <button class="button button-small button-danger" type="button" data-action="delete" data-id="${escapeHtml(person.id)}">Eliminar</button>
                </div>
            </td>
        </tr>
    `).join('');
}

async function loadPeople() {
    const search = searchInput.value.trim();
    const params = new URLSearchParams({
        search,
        page: String(paginationState.page),
        per_page: String(paginationState.perPage),
    });

    if (activeSearchController) {
        activeSearchController.abort();
    }

    const controller = new AbortController();
    activeSearchController = controller;
    tableBody.innerHTML = '<tr><td colspan="7" class="empty-state">Cargando registros...</td></tr>';
    setPaginationLoading();

    try {
        const payload = await request(`${API_URL}?${params.toString()}`, {
            signal: controller.signal,
        });
        renderRows(payload.data ?? []);
        updatePagination(payload.meta ?? {});
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        tableBody.innerHTML = '<tr><td colspan="7" class="empty-state">No fue posible cargar la información.</td></tr>';
        showAlert(error.message, 'error');
        updatePagination({ page: 1, per_page: paginationState.perPage, total: 0, total_pages: 1 });
    } finally {
        if (activeSearchController === controller) {
            activeSearchController = null;
        }
    }
}

async function savePerson(event) {
    event.preventDefault();

    if (isSubmitting) {
        return;
    }

    clearFieldErrors();

    const id = fields.id.value;
    const isUpdate = Boolean(id);
    const method = isUpdate ? 'PUT' : 'POST';
    const url = isUpdate ? `${API_URL}?id=${encodeURIComponent(id)}` : API_URL;

    isSubmitting = true;
    submitButton.disabled = true;
    submitButton.textContent = isUpdate ? 'Actualizando...' : 'Guardando...';

    try {
        const payload = await request(url, {
            method,
            body: JSON.stringify(getFormData()),
        });

        showAlert(payload.message || 'Operación realizada correctamente.');
        resetForm();
        paginationState.page = 1;
        await loadPeople();
    } catch (error) {
        if (error.payload?.errors) {
            showFieldErrors(error.payload.errors);
        }
        showAlert(error.message, 'error');
    } finally {
        isSubmitting = false;
        submitButton.disabled = false;
        submitButton.textContent = isUpdate ? 'Actualizar registro' : 'Guardar registro';
    }
}

async function editPerson(id) {
    try {
        const payload = await request(`${API_URL}?id=${encodeURIComponent(id)}`);
        const person = payload.data;

        fields.id.value = person.id;
        fields.nombre.value = person.nombre ?? '';
        fields.direccion.value = person.direccion ?? '';
        fields.edad.value = person.edad ?? '';
        fields.email.value = person.email ?? '';
        fields.telefono.value = person.telefono ?? '';

        formTitle.textContent = `Editar registro #${person.id}`;
        submitButton.textContent = 'Actualizar registro';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function deletePerson(id, button) {
    const confirmed = window.confirm('¿Seguro que deseas eliminar este registro?');

    if (!confirmed) {
        return;
    }

    button.disabled = true;
    button.textContent = 'Eliminando...';

    try {
        const payload = await request(`${API_URL}?id=${encodeURIComponent(id)}`, {
            method: 'DELETE',
        });

        showAlert(payload.message || 'Registro eliminado correctamente.');
        await loadPeople();
    } catch (error) {
        showAlert(error.message, 'error');
        button.disabled = false;
        button.textContent = 'Eliminar';
    }
}

function goToPage(page) {
    const nextPage = Math.max(1, Math.min(page, paginationState.totalPages));

    if (nextPage === paginationState.page) {
        return;
    }

    paginationState.page = nextPage;
    loadPeople();
}

form.addEventListener('submit', savePerson);
resetButton.addEventListener('click', resetForm);

searchInput.addEventListener('input', () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        paginationState.page = 1;
        loadPeople();
    }, 350);
});

perPageSelect.addEventListener('change', () => {
    paginationState.perPage = Number(perPageSelect.value || 10);
    paginationState.page = 1;
    loadPeople();
});

firstPageButton.addEventListener('click', () => goToPage(1));
prevPageButton.addEventListener('click', () => goToPage(paginationState.page - 1));
nextPageButton.addEventListener('click', () => goToPage(paginationState.page + 1));
lastPageButton.addEventListener('click', () => goToPage(paginationState.totalPages));

tableBody.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');

    if (!button) {
        return;
    }

    const action = button.dataset.action;
    const id = button.dataset.id;

    if (action === 'edit') {
        editPerson(id);
    }

    if (action === 'delete') {
        deletePerson(id, button);
    }
});

loadPeople();
