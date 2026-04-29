<?php

declare(strict_types=1);

require_once __DIR__ . '/app/Session.php';
require_once __DIR__ . '/app/SecurityHeaders.php';
require_once __DIR__ . '/app/Csrf.php';

Session::start();
SecurityHeaders::apply();

$csrfToken = Csrf::token();
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>CRUD PHP + Ajax | QualityPost</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body>
    <main class="app-shell">
        <section class="hero" aria-labelledby="pageTitle">
            <div class="hero-content">
                <p class="eyebrow">Ejercicio técnico · PHP + Ajax</p>
                <h1 id="pageTitle">CRUD de personas</h1>
                <p class="hero-text">
                    Alta, consulta, edición y eliminación de datos básicos usando PHP puro,
                    Fetch API, PDO con consultas preparadas y validación del lado servidor.
                </p>
            </div>
            <div class="brand-card" aria-label="Estilo visual inspirado en QualityPost">
                <span class="brand-heart" aria-hidden="true">♥</span>
                <span class="brand-label">De Ari Gómez</span>
            </div>
        </section>

        <section class="grid-layout">
            <article class="card">
                <div class="card-header">
                    <div>
                        <h2 id="formTitle">Nuevo registro</h2>
                        <p>Captura los datos básicos de la persona.</p>
                    </div>
                    <button class="button button-muted" type="button" id="resetButton">Limpiar</button>
                </div>

                <form id="personForm" novalidate>
                    <input type="hidden" id="personId" name="id">

                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="120" autocomplete="name" required>
                    <small class="field-error" data-error-for="nombre"></small>

                    <label for="direccion">Dirección</label>
                    <input type="text" id="direccion" name="direccion" maxlength="180" autocomplete="street-address"
                        required>
                    <small class="field-error" data-error-for="direccion"></small>

                    <label for="edad">Edad</label>
                    <input type="number" id="edad" name="edad" min="1" max="120" inputmode="numeric" required>
                    <small class="field-error" data-error-for="edad"></small>

                    <label for="email">Correo electrónico <span>opcional</span></label>
                    <input type="email" id="email" name="email" maxlength="120" autocomplete="email">
                    <small class="field-error" data-error-for="email"></small>

                    <label for="telefono">Teléfono <span>opcional</span></label>
                    <input type="tel" id="telefono" name="telefono" maxlength="20" autocomplete="tel">
                    <small class="field-error" data-error-for="telefono"></small>

                    <button class="button button-primary" type="submit" id="submitButton">Guardar registro</button>
                </form>
            </article>

            <article class="card card-wide">
                <div class="card-header table-tools">
                    <div>
                        <h2>Registros</h2>
                        <p>Listado cargado por Ajax desde la base de datos.</p>
                    </div>
                    <label class="search-label" for="searchInput">
                        <span>Buscar</span>
                        <input type="search" id="searchInput" placeholder="Nombre, dirección, email..."
                            autocomplete="off">
                    </label>
                </div>

                <div id="alertBox" class="alert" role="status" aria-live="polite" hidden></div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Dirección</th>
                                <th>Edad</th>
                                <th>Email</th>
                                <th>Teléfono</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="peopleTableBody">
                            <tr>
                                <td colspan="7" class="empty-state">Cargando registros...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pagination-bar" aria-label="Controles de paginación">
                    <p class="pagination-info" id="paginationInfo">Cargando información...</p>

                    <label class="per-page-label" for="perPageSelect">
                        <span>Mostrar</span>
                        <select id="perPageSelect" aria-label="Registros por página">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </label>

                    <div class="pagination-actions">
                        <button class="button button-small button-muted" type="button"
                            id="firstPageButton">Primera</button>
                        <button class="button button-small button-muted" type="button"
                            id="prevPageButton">Anterior</button>
                        <span class="page-indicator" id="pageIndicator">Página 1 de 1</span>
                        <button class="button button-small button-muted" type="button"
                            id="nextPageButton">Siguiente</button>
                        <button class="button button-small button-muted" type="button"
                            id="lastPageButton">Última</button>
                    </div>
                </div>
            </article>
        </section>
    </main>

    <!-- Script para el dinamismo -->
    <script src="assets/js/app.js" defer></script>

</body>

</html>