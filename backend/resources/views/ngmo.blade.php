<!doctype html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="NGMo: mapa ciudadano de avisos de seguridad en España." />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>NGMo · Seguridad ciudadana</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <link rel="stylesheet" href="{{ route('ngmo.styles') }}" />
  </head>
  <body>
    <div class="app-shell">
      <header class="topbar">
        <a class="brand" href="#mapa" aria-label="NGMo inicio">
          <span class="brand-mark"><span></span><span></span><span></span></span>
          <span>NG<span class="brand-accent">Mo</span></span>
        </a>
        <nav class="main-nav" aria-label="Navegación principal">
          <a class="active" href="#mapa">Mapa en directo</a>
          <a href="#ranking">Personas de riesgo</a>
          <a href="#como-funciona">Cómo funciona</a>
        </nav>
        <div class="header-actions">
          <button class="location-button" id="locationButton" type="button" aria-label="Usar mi ubicación">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v3M12 19v3M4.93 4.93l2.12 2.12M16.95 16.95l2.12 2.12M2 12h3M19 12h3M4.93 19.07l2.12-2.12M16.95 7.05l2.12-2.12"/><circle cx="12" cy="12" r="4"/></svg>
            <span>Mi ubicación</span>
          </button>
          <button class="role-nav-button" id="policePageButton" type="button" hidden>Panel policía</button>
          <button class="role-nav-button" id="adminPageButton" type="button" hidden>Panel admin</button>
          <button class="avatar-button" id="loginButton" type="button" aria-label="Abrir sesión">LM</button>
          <button class="logout-button" id="logoutButton" type="button" hidden>Cerrar sesión</button>
        </div>
      </header>

      <main>
        <section class="hero" id="mapa">
          <div class="hero-copy">
            <div class="eyebrow"><span class="live-dot"></span> Red ciudadana activa</div>
            <h1>Tu ciudad,<br /><em>más informada.</em></h1>
            <p class="hero-lead">Consulta avisos de seguridad cerca de ti y ayuda a tu comunidad a estar alerta.</p>
            <button class="primary-button report-button" type="button">
              <span class="plus">+</span> Crear un aviso
            </button>
            <div class="hero-note"><span class="shield-icon">✓</span> Los avisos verificados destacan en el mapa</div>
          </div>

          <div class="map-card">
            <div class="map-toolbar">
              <div class="map-location">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <strong id="currentLocation">Madrid, España</strong>
                <span class="location-status">• Ahora</span>
              </div>
              <button class="map-expand" id="mapExpandButton" type="button" aria-label="Ampliar mapa">↗</button>
            </div>
            <div class="map-canvas" aria-label="Mapa navegable de avisos">
              <div id="realMap"></div>
              <div class="you-are-here" id="locationMarker"><span></span><small>Estás aquí</small></div>
              <button class="map-locate" id="mapLocateButton" type="button" aria-label="Volver a mi ubicación" title="Volver a mi ubicación"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg></button>
            </div>
            <div class="map-legend">
              <span><i class="legend-dot light"></i>Leve</span>
              <span><i class="legend-dot medium"></i>Medio</span>
              <span><i class="legend-dot high"></i>Muy grave</span>
              <span class="legend-verified"><i>✓</i> Certificado</span>
            </div>
          </div>
        </section>

        <section class="content-grid">
          <div class="alerts-panel">
            <div class="section-heading">
              <div><p class="section-kicker">Cerca de ti</p><h2>Avisos recientes</h2></div>
              <span class="live-label"><span class="live-dot"></span> En directo</span>
            </div>
            <div class="filters" role="group" aria-label="Filtrar avisos">
              <button class="filter active" data-filter="Todos" type="button">Todos <span>12</span></button>
              <button class="filter" data-filter="Robo" type="button">Robo <span>4</span></button>
              <button class="filter" data-filter="Agresión" type="button">Agresión <span>2</span></button>
              <button class="filter" data-filter="Vandalismo" type="button">Vandalismo <span>3</span></button>
              <button class="filter" data-filter="Hurto" type="button">Hurto <span>3</span></button>
            </div>
            <div class="alert-list" id="alertList"></div>
            <button class="text-button" id="showMore" type="button">Ver todos los avisos <span>→</span></button>
            <section class="my-alerts-panel" id="myAlertsPanel" hidden>
              <div class="section-heading my-alerts-heading">
                <div><p class="section-kicker">Tu actividad</p><h2>Mis avisos</h2></div>
              </div>
              <div class="alert-list" id="myAlertList"></div>
            </section>
          </div>

          <aside class="side-column">
            <section class="stat-card">
              <div class="stat-top"><span class="stat-icon">◒</span><span class="trend">En directo</span></div>
              <p>Avisos registrados</p><strong id="activeIncidentCount">0</strong><small>En toda España</small>
              <div class="sparkline"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
            </section>
            <section class="ranking-card" id="ranking">
              <div class="section-heading compact"><div><p class="section-kicker">Datos certificados</p><h2>Personas de riesgo</h2></div><button class="circle-arrow" id="openRankingButton" aria-label="Ver listado completo">→</button></div>
              <p class="ranking-description">Información basada en avisos certificados por las autoridades.</p>
              <div class="ranking-list risk-ranking-list"></div>
              <button class="text-button" id="openRankingLink" type="button">Consultar listado completo <span>→</span></button>
            </section>
            <section class="ranking-card report-ranking-card">
              <div class="section-heading compact"><div><p class="section-kicker">Actividad de la comunidad</p><h2>Usuarios más activos</h2></div></div>
              <p class="ranking-description">Usuarios con más avisos publicados. No se cuenta a la policía.</p>
              <div class="ranking-list" id="reportRankingList"></div>
            </section>
          </aside>
        </section>

        <section class="how-section" id="como-funciona">
          <div><p class="section-kicker">Participa</p><h2>La seguridad la hacemos<br /><em>entre todos.</em></h2></div>
          <div class="steps"><div class="step"><span>01</span><h3>Detecta</h3><p>Comparte lo que ocurre cerca de ti.</p></div><div class="step"><span>02</span><h3>Consulta</h3><p>Infórmate con datos de tu comunidad.</p></div><div class="step"><span>03</span><h3>Colabora</h3><p>Las autoridades verifican y actúan.</p></div></div>
        </section>
      </main>
      <section class="role-page" id="policePage" hidden>
        <div class="role-page-heading">
          <div><p class="section-kicker">Gestión policial</p><h1>Avisos pendientes de certificación</h1></div>
          <button class="secondary-button" id="backFromPolice" type="button">Volver a la página principal</button>
        </div>
        <p class="role-page-intro" id="policeLocationStatus">Avisos ordenados desde tu ubicación, del más cercano al más lejano.</p>
        <div class="role-incident-list" id="policeIncidentList"></div>
      </section>
      <section class="role-page" id="adminPage" hidden>
        <div class="role-page-heading">
          <div><p class="section-kicker">Administración</p><h1>Todos los avisos</h1></div>
          <button class="secondary-button" id="backFromAdmin" type="button">Volver a la página principal</button>
        </div>
        <p class="role-page-intro">Desde aquí puedes modificar o eliminar cualquier aviso de la aplicación.</p>
        <div class="role-incident-list" id="adminIncidentList"></div>
      </section>
      <footer><span>© 2026 NGMo</span><span>Una herramienta de información ciudadana · Datos de demostración</span><a href="#como-funciona">Privacidad y seguridad</a></footer>
    </div>

    <div class="modal-backdrop" id="reportModal" hidden>
      <div class="modal report-modal" role="dialog" aria-modal="true" aria-labelledby="reportTitle">
        <button class="modal-close" data-close="reportModal" aria-label="Cerrar">×</button>
        <p class="section-kicker">Nuevo aviso</p><h2 id="reportTitle">Ayuda a tu comunidad</h2><p class="modal-intro">No compartas datos personales. Los avisos se guardan en la base de datos.</p>
        <form id="reportForm"><label>Tipo de incidente<select id="reportType" required><option value="">Selecciona un tipo</option><option>Robo</option><option>Agresión</option><option>Vandalismo</option><option>Hurto</option></select></label><label>Nombre de la persona señalada<input id="reportDelinquent" required type="text" maxlength="100" autocomplete="off" /></label><p class="location-selection-status">Este nombre solo aparecerá en el listado público cuando la policía certifique el aviso.</p><label>Ubicación del incidente</label><div id="reportMap" class="report-map" aria-label="Selecciona en el mapa dónde ocurrió el incidente"></div><p id="locationSelectionStatus" class="location-selection-status" role="status">Selecciona en el mapa el lugar donde ocurrió.</p><label>Cuéntanos qué ha ocurrido<textarea id="reportDescription" required rows="3" placeholder="Describe los hechos de forma objetiva"></textarea></label><button class="primary-button" type="submit">Enviar aviso</button></form>
      </div>
    </div>
    <div class="modal-backdrop" id="loginModal" hidden>
      <div class="modal small-modal" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
        <button class="modal-close" data-close="loginModal" aria-label="Cerrar">×</button><p class="section-kicker">Tu cuenta</p><h2 id="loginTitle">Bienvenido a NGMo</h2><p class="modal-intro">Accede para crear avisos y participar en tu comunidad.</p>
        <form id="loginForm"><label>Usuario<input id="loginUser" required type="text" autocomplete="username" /></label><label>Contraseña<input id="loginPassword" required type="password" autocomplete="current-password" /></label><button class="primary-button" type="submit">Iniciar sesión</button><button class="secondary-button" type="button" id="registerButton">Crear una cuenta</button></form>
      </div>
    </div>
    <div class="modal-backdrop" id="registerModal" hidden>
      <div class="modal small-modal" role="dialog" aria-modal="true" aria-labelledby="registerTitle">
        <button class="modal-close" data-close="registerModal" aria-label="Cerrar">×</button><p class="section-kicker">Registro</p><h2 id="registerTitle">Crea tu cuenta</h2><p class="modal-intro">Tu cuenta se guardará en la base de datos. Los avisos requieren una sesión iniciada.</p>
        <form id="registerForm"><label>Usuario<input id="registerUser" required type="text" minlength="3" autocomplete="username" /></label><label>Contraseña<input id="registerPassword" required type="password" minlength="4" autocomplete="new-password" /></label><button class="primary-button" type="submit">Registrarme</button></form>
      </div>
    </div>
    <div class="modal-backdrop" id="rankingModal" hidden>
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="rankingTitle">
        <button class="modal-close" data-close="rankingModal" aria-label="Cerrar">×</button><p class="section-kicker">Listado completo</p><h2 id="rankingTitle">Personas de riesgo</h2><p class="modal-intro">Listado basado en avisos certificados por la policía.</p>
        <div class="ranking-list full-ranking risk-ranking-list"></div>
      </div>
    </div>
    <div class="modal-backdrop" id="allIncidentsModal" hidden>
      <div class="modal all-incidents-modal" role="dialog" aria-modal="true" aria-labelledby="allIncidentsTitle">
        <button class="modal-close" data-close="allIncidentsModal" aria-label="Cerrar">×</button>
        <p class="section-kicker">Avisos disponibles</p><h2 id="allIncidentsTitle">Todos los avisos</h2>
        <div class="all-incidents-list" id="allIncidentsList"></div>
      </div>
    </div>
    <div class="modal-backdrop" id="editIncidentModal" hidden>
      <div class="modal edit-incident-modal" role="dialog" aria-modal="true" aria-labelledby="editIncidentTitle">
        <button class="modal-close" data-close="editIncidentModal" aria-label="Cerrar">×</button>
        <p class="section-kicker">Administración</p><h2 id="editIncidentTitle">Modificar aviso</h2>
        <form id="editIncidentForm">
          <label>Título<input id="editIncidentName" required type="text" /></label>
          <label>Tipo de incidente<select id="editIncidentType" required><option>Robo</option><option>Agresión</option><option>Vandalismo</option><option>Hurto</option></select></label>
          <label>Ubicación o descripción<input id="editIncidentPlace" required type="text" /></label>
          <label>Gravedad<select id="editIncidentSeverity" required><option>Leve</option><option>Medio</option><option>Muy grave</option><option>Pendiente</option></select></label>
          <div class="edit-coordinates">
            <label>Latitud<input id="editIncidentLatitude" required type="number" step="any" min="-90" max="90" /></label>
            <label>Longitud<input id="editIncidentLongitude" required type="number" step="any" min="-180" max="180" /></label>
          </div>
          <button class="primary-button" type="submit">Guardar cambios</button>
        </form>
      </div>
    </div>
    <div class="toast" id="toast" role="status"></div>
    <script>window.NGMO_INITIAL_DATA = @js($bootstrap);</script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="{{ route('ngmo.script') }}" defer></script>
  </body>
</html>
