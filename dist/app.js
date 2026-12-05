"use strict";
const $ = (selector) => document.querySelector(selector);
const showToast = (message) => {
    const toast = $("#toast");
    if (!toast)
        return;
    toast.textContent = message;
    toast.classList.add("visible");
    window.setTimeout(() => toast.classList.remove("visible"), 2800);
};
const setModal = (id, open) => {
    const modal = document.getElementById(id);
    if (!modal)
        return;
    modal.hidden = !open;
    if (open)
        modal.querySelector("input, select, textarea")?.focus();
};
let backendIncidents = [];
let currentUser = null;
const defaultCoordinates = [40.4168, -3.7038];
let map = null;
let pickerMap = null;
let pickerMarker = null;
let pickerUserMarker = null;
let userMarker = null;
let userCoordinates = defaultCoordinates;
let hasUserLocation = false;
let selectedCoordinates = null;
let incidentMarkers = [];
let currentFilter = "Todos";
let currentPage = "home";
let editingIncidentId = null;
const getStoredIncidents = () => backendIncidents;
const getUserIncidents = () => backendIncidents.filter((incident) => incident.author === currentUser?.name);
const mapBackendIncident = (item) => {
    const elapsedMinutes = Math.max(0, Math.round((Date.now() - Date.parse(item.fechaCreacion)) / 60000));
    const age = elapsedMinutes < 60 ? `${elapsedMinutes} minutos` : `${Math.round(elapsedMinutes / 60)} horas`;
    return {
        id: String(item.idAvisos),
        title: item.titolAvis,
        type: item.type,
        coordinates: [item.latitude, item.longitude],
        age,
        certified: item.verificado,
        severity: item.severity,
        place: item.ubicacion + (item.descripcion ? ` · ${item.descripcion}` : ""),
        author: item.userName,
        delinquent: item.delincuentName ?? undefined,
    };
};
const initialData = window.NGMO_INITIAL_DATA;
backendIncidents = initialData.incidents.map(mapBackendIncident);
currentUser = initialData.user;
const submitWebForm = (action, values, method = "POST") => {
    const form = document.createElement("form");
    form.method = "POST";
    form.action = action;
    const fields = {
        _token: document.querySelector('meta[name="csrf-token"]')?.content ?? "",
        ...values,
    };
    if (method !== "POST")
        fields._method = method;
    Object.entries(fields).forEach(([name, value]) => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = name;
        input.value = String(value);
        form.append(input);
    });
    document.body.append(form);
    form.submit();
};
const distanceInKilometers = (first, second) => {
    const radians = (degrees) => degrees * Math.PI / 180;
    const latitudeDifference = radians(second[0] - first[0]);
    const longitudeDifference = radians(second[1] - first[1]);
    const arc = Math.sin(latitudeDifference / 2) ** 2
        + Math.cos(radians(first[0])) * Math.cos(radians(second[0])) * Math.sin(longitudeDifference / 2) ** 2;
    const boundedArc = Math.min(1, Math.max(0, arc));
    return 6371 * 2 * Math.atan2(Math.sqrt(boundedArc), Math.sqrt(1 - boundedArc));
};
const sortByProximity = (items) => items.slice().sort((first, second) => distanceInKilometers(userCoordinates, first.coordinates) - distanceInKilometers(userCoordinates, second.coordinates));
const updateIncidentCounts = () => {
    const activeCount = $("#activeIncidentCount");
    if (activeCount)
        activeCount.textContent = String(backendIncidents.length);
    filters.forEach((filter) => {
        const count = filter.querySelector("span");
        const type = filter.dataset.filter;
        if (!count || !type)
            return;
        const matchingIncidents = Array.from(document.querySelectorAll("#alertList .alert-card"))
            .filter((card) => type === "Todos" || card.dataset.type === type);
        count.textContent = String(matchingIncidents.length);
    });
};
const createIncidentCard = (incident, applyFilter = true, enablePoliceCertification = true) => {
    const iconClasses = { Robo: "robbery", Hurto: "theft", Agresión: "assault", Vandalismo: "assault" };
    const iconSymbols = { Robo: "↗", Hurto: "◌", Agresión: "!", Vandalismo: "!" };
    const icon = document.createElement("div");
    icon.className = `alert-icon ${iconClasses[incident.type] ?? "assault"}`;
    const symbol = document.createElement("span");
    symbol.textContent = iconSymbols[incident.type] ?? "!";
    icon.append(symbol);
    const details = document.createElement("div");
    details.className = "alert-details";
    const titleRow = document.createElement("div");
    titleRow.className = "alert-title-row";
    const title = document.createElement("h3");
    title.textContent = incident.title;
    titleRow.append(title);
    if (incident.certified) {
        const certifiedBadge = document.createElement("span");
        certifiedBadge.className = "verified-badge";
        certifiedBadge.textContent = "✓ Certificado";
        titleRow.append(certifiedBadge);
    }
    const place = document.createElement("p");
    place.textContent = incident.place;
    const meta = document.createElement("div");
    meta.className = "alert-meta";
    const age = document.createElement("span");
    age.textContent = incident.age === "ahora mismo" ? "Ahora mismo" : `Hace ${incident.age}`;
    const severity = document.createElement("span");
    const severityClass = incident.severity === "Pendiente"
        ? "pending-text"
        : incident.severity === "Muy grave"
            ? "high-text"
            : incident.severity === "Leve"
                ? "light-text"
                : "medium-text";
    severity.className = `severity ${severityClass}`;
    severity.textContent = incident.severity;
    meta.append(age, severity);
    details.append(titleRow, place, meta);
    const more = document.createElement("button");
    more.className = "more-button";
    more.type = "button";
    more.setAttribute("aria-label", "Más opciones");
    more.textContent = "•••";
    const card = document.createElement("article");
    card.className = "alert-card";
    card.dataset.type = incident.type;
    if (incident.id)
        card.dataset.incidentId = incident.id;
    card.hidden = applyFilter && currentFilter !== "Todos" && incident.type !== currentFilter;
    card.append(icon, details, more);
    card.addEventListener("click", (event) => {
        if (!enablePoliceCertification || getSignedInRole() !== "policia" || incident.certified)
            return;
        if (event.target instanceof HTMLElement && event.target.closest(".more-button, .certification-control"))
            return;
        if (card.querySelector(".certification-control"))
            return;
        const certificationControl = document.createElement("label");
        certificationControl.className = "certification-control";
        const checkbox = document.createElement("input");
        checkbox.type = "checkbox";
        checkbox.setAttribute("aria-label", "Certificar este aviso");
        checkbox.addEventListener("change", () => {
            if (checkbox.checked)
                certifyIncident(incident);
        });
        certificationControl.append(checkbox, document.createTextNode("Certificar aviso"));
        details.append(certificationControl);
    });
    return card;
};
const renderIncidentInList = () => {
    if (!$("#alertList"))
        return;
    renderMainIncidentList();
};
const renderMainIncidentList = () => {
    const list = $("#alertList");
    if (!list)
        return;
    list.textContent = "";
    const sortedIncidents = sortByProximity(getStoredIncidents());
    sortedIncidents.forEach((incident) => list.append(createIncidentCard(incident)));
    updateIncidentCounts();
};
const getSignedInUser = () => {
    return currentUser?.name ?? null;
};
const getSignedInRole = () => {
    return currentUser?.rol?.toLowerCase() ?? null;
};
const isSignedIn = () => Boolean(getSignedInUser());
const updateSessionButton = () => {
    const button = $("#loginButton");
    const logoutButton = $("#logoutButton");
    const policePageButton = $("#policePageButton");
    const adminPageButton = $("#adminPageButton");
    const username = getSignedInUser();
    const role = getSignedInRole();
    if (logoutButton)
        logoutButton.hidden = !username;
    if (policePageButton)
        policePageButton.hidden = role !== "policia";
    if (adminPageButton)
        adminPageButton.hidden = role !== "admin";
    if (!button)
        return;
    if (!username) {
        button.textContent = "LM";
        button.setAttribute("aria-label", "Abrir sesión");
        button.title = "Iniciar sesión";
        return;
    }
    button.textContent = role === "admin"
        ? "AD"
        : role === "policia"
            ? "PL"
            : username.slice(0, 2).toUpperCase();
    button.setAttribute("aria-label", `Cerrar sesión de ${username}`);
    button.title = "Cerrar sesión";
};
const closeSession = () => submitWebForm("/logout", {});
const renderMyIncidents = () => {
    const panel = $("#myAlertsPanel");
    const list = $("#myAlertList");
    if (!panel || !list)
        return;
    const username = getSignedInUser();
    panel.hidden = !username;
    list.textContent = "";
    if (!username)
        return;
    const userIncidents = sortByProximity(getUserIncidents().filter((incident) => incident.author === username));
    if (userIncidents.length === 0) {
        const emptyMessage = document.createElement("p");
        emptyMessage.className = "empty-alerts";
        emptyMessage.textContent = "Todavía no has publicado avisos.";
        list.append(emptyMessage);
        return;
    }
    userIncidents.forEach((incident) => list.append(createIncidentCard(incident)));
};
const renderReportRanking = () => {
    const list = $("#reportRankingList");
    if (!list)
        return;
    list.textContent = "";
    const reportCounts = new Map();
    getStoredIncidents().forEach((incident) => {
        const author = incident.author?.trim();
        if (!author || author.toLowerCase() === "policia")
            return;
        reportCounts.set(author, (reportCounts.get(author) ?? 0) + 1);
    });
    const rankedUsers = Array.from(reportCounts.entries())
        .sort(([userA, countA], [userB, countB]) => countB - countA || userA.localeCompare(userB))
        .slice(0, 5);
    if (rankedUsers.length === 0) {
        const emptyMessage = document.createElement("p");
        emptyMessage.className = "empty-alerts";
        emptyMessage.textContent = "Todavía no hay avisos publicados por usuarios.";
        list.append(emptyMessage);
        return;
    }
    rankedUsers.forEach(([username, count], index) => {
        const row = document.createElement("div");
        row.className = "person-row";
        const rank = document.createElement("span");
        rank.className = `rank${index === 0 ? " rank-first" : ""}`;
        rank.textContent = String(index + 1).padStart(2, "0");
        const avatar = document.createElement("div");
        avatar.className = `person-avatar avatar-${["one", "two", "three"][index % 3]}`;
        avatar.textContent = username.charAt(0).toUpperCase();
        const info = document.createElement("div");
        info.className = "person-info";
        const name = document.createElement("strong");
        name.textContent = username;
        const total = document.createElement("span");
        total.textContent = `${count} ${count === 1 ? "aviso publicado" : "avisos publicados"}`;
        info.append(name, total);
        row.append(rank, avatar, info);
        list.append(row);
    });
};
const renderRiskRanking = () => {
    const lists = document.querySelectorAll(".risk-ranking-list");
    if (lists.length === 0)
        return;
    const counts = new Map();
    getStoredIncidents().filter((incident) => incident.certified).forEach((incident) => {
        const delinquent = incident.delinquent?.trim();
        if (delinquent)
            counts.set(delinquent, (counts.get(delinquent) ?? 0) + 1);
    });
    const ranked = Array.from(counts.entries())
        .sort(([nameA, countA], [nameB, countB]) => countB - countA || nameA.localeCompare(nameB))
        .slice(0, 10);
    lists.forEach((list) => {
        list.textContent = "";
        if (ranked.length === 0) {
            const emptyMessage = document.createElement("p");
            emptyMessage.className = "empty-alerts";
            emptyMessage.textContent = "Todavía no hay avisos certificados.";
            list.append(emptyMessage);
            return;
        }
        ranked.forEach(([name, count], index) => {
            const row = document.createElement("div");
            row.className = "person-row";
            const rank = document.createElement("span");
            rank.className = `rank${index === 0 ? " rank-first" : ""}`;
            rank.textContent = String(index + 1).padStart(2, "0");
            const avatar = document.createElement("div");
            avatar.className = `person-avatar avatar-${["one", "two", "three"][index % 3]}`;
            avatar.textContent = name.charAt(0).toUpperCase();
            const info = document.createElement("div");
            info.className = "person-info";
            const personName = document.createElement("strong");
            personName.textContent = name;
            const total = document.createElement("span");
            total.textContent = `${count} ${count === 1 ? "aviso certificado" : "avisos certificados"}`;
            info.append(personName, total);
            const risk = document.createElement("span");
            risk.className = `risk ${count >= 5 ? "high-risk" : "medium-risk"}`;
            risk.textContent = count >= 5 ? "Alto" : "Medio";
            row.append(rank, avatar, info, risk);
            list.append(row);
        });
    });
};
const renderPoliceIncidents = () => {
    const list = $("#policeIncidentList");
    if (!list)
        return;
    list.textContent = "";
    const locationStatus = $("#policeLocationStatus");
    if (locationStatus) {
        locationStatus.textContent = hasUserLocation
            ? "Avisos ordenados desde tu ubicación, del más cercano al más lejano."
            : "No se pudo obtener tu ubicación; los avisos se ordenan desde Madrid.";
    }
    const pendingIncidents = sortByProximity(getStoredIncidents().filter((incident) => !incident.certified));
    if (pendingIncidents.length === 0) {
        const emptyMessage = document.createElement("p");
        emptyMessage.className = "empty-alerts";
        emptyMessage.textContent = "No hay avisos pendientes de certificación.";
        list.append(emptyMessage);
        return;
    }
    pendingIncidents.forEach((incident) => {
        const card = createIncidentCard(incident, false, false);
        if (incident.delinquent) {
            const delinquent = document.createElement("span");
            delinquent.className = "reported-delinquent";
            delinquent.textContent = `Nombre indicado: ${incident.delinquent}`;
            card.append(delinquent);
        }
        const distance = document.createElement("span");
        distance.className = "proximity-label";
        distance.textContent = `${distanceInKilometers(userCoordinates, incident.coordinates).toFixed(1)} km`;
        const certifyButton = document.createElement("button");
        certifyButton.className = "primary-button police-certify-button";
        certifyButton.type = "button";
        certifyButton.textContent = "Certificar";
        certifyButton.addEventListener("click", () => {
            certifyIncident(incident);
            renderPoliceIncidents();
        });
        card.append(distance, certifyButton);
        list.append(card);
    });
};
const renderAdminIncidents = () => {
    const list = $("#adminIncidentList");
    if (!list)
        return;
    list.textContent = "";
    const allIncidents = getStoredIncidents();
    if (allIncidents.length === 0) {
        const emptyMessage = document.createElement("p");
        emptyMessage.className = "empty-alerts";
        emptyMessage.textContent = "No hay avisos en la aplicación.";
        list.append(emptyMessage);
        return;
    }
    allIncidents.forEach((incident) => {
        const card = createIncidentCard(incident, false, false);
        card.querySelector(".more-button")?.remove();
        const actions = document.createElement("details");
        actions.className = "admin-actions";
        const summary = document.createElement("summary");
        summary.setAttribute("aria-label", "Opciones del aviso");
        summary.textContent = "•••";
        const editButton = document.createElement("button");
        editButton.type = "button";
        editButton.textContent = "Modificar";
        editButton.addEventListener("click", () => openEditIncident(incident));
        const deleteButton = document.createElement("button");
        deleteButton.type = "button";
        deleteButton.className = "delete-incident-button";
        deleteButton.textContent = "Eliminar";
        deleteButton.addEventListener("click", () => deleteIncident(incident));
        actions.append(summary, editButton, deleteButton);
        card.append(actions);
        list.append(card);
    });
};
const setPage = (page) => {
    const role = getSignedInRole();
    if (page === "police" && role !== "policia") {
        showToast("El panel policial requiere una sesión de policía");
        return;
    }
    if (page === "admin" && role !== "admin") {
        showToast("El panel de administración requiere una sesión de administrador");
        return;
    }
    currentPage = page;
    const homePage = $("main");
    const policePage = $("#policePage");
    const adminPage = $("#adminPage");
    const footer = $("footer");
    if (homePage)
        homePage.hidden = page !== "home";
    if (policePage)
        policePage.hidden = page !== "police";
    if (adminPage)
        adminPage.hidden = page !== "admin";
    if (footer)
        footer.hidden = page !== "home";
    if (page === "police")
        renderPoliceIncidents();
    if (page === "admin")
        renderAdminIncidents();
};
const navigateToSection = (sectionId, afterNavigate) => {
    setPage("home");
    window.requestAnimationFrame(() => {
        document.getElementById(sectionId)?.scrollIntoView({ behavior: "smooth", block: "start" });
        afterNavigate?.();
        window.setTimeout(() => map?.invalidateSize(), 100);
    });
};
const refreshMapMarkers = () => {
    if (!map || !window.L)
        return;
    incidentMarkers.forEach(({ marker }) => map?.removeLayer(marker));
    incidentMarkers = [];
    getStoredIncidents().forEach((incident) => {
        const marker = addIncidentMarker(incident, map);
        if (currentFilter !== "Todos" && incident.type !== currentFilter)
            map?.removeLayer(marker);
        incidentMarkers.push({ incident, marker });
    });
};
const renderAllIncidents = () => {
    const list = $("#allIncidentsList");
    if (!list)
        return;
    list.textContent = "";
    getStoredIncidents().slice().reverse().forEach((incident) => {
        list.append(createIncidentCard(incident, false));
    });
};
const refreshStoredViews = () => {
    renderMainIncidentList();
    renderMyIncidents();
    renderReportRanking();
    renderRiskRanking();
    refreshMapMarkers();
    if (currentPage === "police")
        renderPoliceIncidents();
    if (currentPage === "admin")
        renderAdminIncidents();
    if (!$("#allIncidentsModal")?.hidden)
        renderAllIncidents();
};
const addMapTiles = (targetMap) => {
    window.L?.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap",
        maxZoom: 19,
    }).addTo(targetMap);
};
const addIncidentMarker = (incident, targetMap) => {
    const leaflet = window.L;
    if (!leaflet)
        throw new Error("Leaflet no está disponible para mostrar el aviso");
    const marker = incident.certified
        ? leaflet.circleMarker(incident.coordinates, {
            radius: 9,
            color: "#b93838",
            fillColor: "#e25b55",
            fillOpacity: 0.95,
            weight: 2,
        }).addTo(targetMap)
        : leaflet.marker(incident.coordinates).addTo(targetMap);
    const popup = document.createElement("div");
    popup.className = "map-popup";
    const heading = document.createElement("h3");
    heading.textContent = incident.title;
    popup.append(heading);
    const popupFields = [
        ["Tipo:", incident.type],
        ["Publicado:", incident.age === "ahora mismo" ? "ahora mismo" : `hace ${incident.age}`],
        ["Ubicación:", incident.place],
        ["Estado:", incident.certified ? "✓ Certificado por la policía" : "Pendiente de certificación"],
        ["Gravedad:", incident.severity],
    ];
    popupFields.forEach(([label, value]) => {
        const field = document.createElement("p");
        const fieldLabel = document.createElement("strong");
        fieldLabel.textContent = label;
        field.append(fieldLabel, document.createTextNode(` ${value}`));
        popup.append(field);
    });
    marker.bindPopup(popup);
    return marker;
};
const certifyIncident = (incident) => {
    if (getSignedInRole() !== "policia" || incident.certified)
        return;
    if (!incident.id) {
        showToast("No se pudo identificar el aviso para certificarlo");
        return;
    }
    submitWebForm(`/avisos/${incident.id}/verify`, {}, "PATCH");
};
const centerOnUser = (targetMap, announce = true) => {
    if (!navigator.geolocation) {
        targetMap?.setView(userCoordinates, 13);
        if (announce)
            showToast("Geolocalización no disponible; mostrando la última ubicación conocida.");
        return;
    }
    navigator.geolocation.getCurrentPosition((position) => {
        userCoordinates = [position.coords.latitude, position.coords.longitude];
        hasUserLocation = true;
        map?.setView(userCoordinates, 13);
        if (pickerMap && !selectedCoordinates)
            pickerMap.setView(userCoordinates, 15);
        if (map && window.L) {
            if (userMarker)
                map.removeLayer(userMarker);
            userMarker = window.L.circleMarker(userCoordinates, { radius: 8, color: "#0b8d7f", fillColor: "#50c4a4", fillOpacity: 0.9 })
                .addTo(map)
                .bindPopup("<strong>Estás aquí</strong>");
        }
        if (pickerMap && window.L) {
            if (pickerUserMarker)
                pickerMap.removeLayer(pickerUserMarker);
            pickerUserMarker = window.L.circleMarker(userCoordinates, { radius: 8, color: "#0b8d7f", fillColor: "#50c4a4", fillOpacity: 0.9 })
                .addTo(pickerMap)
                .bindPopup("<strong>Tu ubicación actual</strong>");
        }
        const location = $("#currentLocation");
        if (location)
            location.textContent = "Tu ubicación actual";
        renderMainIncidentList();
        renderMyIncidents();
        if (currentPage === "police")
            renderPoliceIncidents();
        if (announce)
            showToast("Mapa centrado en tu ubicación");
    }, () => {
        targetMap?.setView(userCoordinates, 13);
        if (announce)
            showToast("No se pudo detectar tu ubicación; mostrando la última ubicación conocida.");
    }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 300000 });
};
const initializeMap = () => {
    const leaflet = window.L;
    if (!leaflet || !$("#realMap")) {
        showToast("No se pudo cargar el mapa. Comprueba tu conexión.");
        return;
    }
    map = leaflet.map("realMap").setView(defaultCoordinates, 11);
    addMapTiles(map);
    getStoredIncidents().forEach((incident) => {
        const marker = addIncidentMarker(incident, map);
        incidentMarkers.push({ incident, marker });
    });
    centerOnUser(map, false);
};
window.setTimeout(initializeMap, 0);
const refreshFilter = () => {
    document.querySelectorAll(".alert-card").forEach((alert) => {
        alert.hidden = currentFilter !== "Todos" && alert.dataset.type !== currentFilter;
    });
    renderMainIncidentList();
    renderMyIncidents();
    incidentMarkers.forEach(({ incident, marker }) => {
        if (currentFilter !== "Todos" && incident.type !== currentFilter)
            map?.removeLayer(marker);
        else if (map)
            marker.addTo(map);
    });
};
const openEditIncident = (incident) => {
    if (getSignedInRole() !== "admin" || !incident.id) {
        showToast("Solo administración puede modificar avisos");
        return;
    }
    editingIncidentId = incident.id;
    $("#editIncidentName").value = incident.title;
    $("#editIncidentType").value = incident.type;
    $("#editIncidentPlace").value = incident.place;
    $("#editIncidentSeverity").value = incident.severity;
    $("#editIncidentLatitude").value = String(incident.coordinates[0]);
    $("#editIncidentLongitude").value = String(incident.coordinates[1]);
    setModal("editIncidentModal", true);
};
const deleteIncident = (incident) => {
    if (getSignedInRole() !== "admin" || !incident.id) {
        showToast("Solo administración puede eliminar avisos");
        return;
    }
    if (!window.confirm(`¿Eliminar el aviso "${incident.title}"?`))
        return;
    submitWebForm(`/avisos/${incident.id}`, {}, "DELETE");
};
document.querySelectorAll(".report-button").forEach((button) => {
    button.addEventListener("click", () => {
        if (!isSignedIn()) {
            showToast("Inicia sesión o regístrate para publicar avisos");
            setModal("loginModal", true);
            return;
        }
        selectedCoordinates = null;
        const selectionStatus = $("#locationSelectionStatus");
        if (selectionStatus)
            selectionStatus.textContent = "Selecciona en el mapa el lugar donde ocurrió.";
        if (pickerMarker && pickerMap)
            pickerMap.removeLayer(pickerMarker);
        pickerMarker = null;
        setModal("reportModal", true);
        const leaflet = window.L;
        if (leaflet && !pickerMap) {
            pickerMap = leaflet.map("reportMap").setView(userCoordinates, 15);
            addMapTiles(pickerMap);
            if (hasUserLocation) {
                pickerUserMarker = leaflet.circleMarker(userCoordinates, { radius: 8, color: "#0b8d7f", fillColor: "#50c4a4", fillOpacity: 0.9 })
                    .addTo(pickerMap)
                    .bindPopup("<strong>Tu ubicación actual</strong>");
            }
            pickerMap.on("click", (event) => {
                const activePickerMap = pickerMap;
                if (!activePickerMap)
                    return;
                selectedCoordinates = [event.latlng.lat, event.latlng.lng];
                if (pickerMarker)
                    activePickerMap.removeLayer(pickerMarker);
                pickerMarker = leaflet.marker(selectedCoordinates).addTo(activePickerMap).bindPopup("Ubicación del aviso").openPopup();
                const status = $("#locationSelectionStatus");
                if (status)
                    status.textContent = `Ubicación seleccionada: ${selectedCoordinates[0].toFixed(5)}, ${selectedCoordinates[1].toFixed(5)}`;
            });
        }
        window.setTimeout(() => pickerMap?.invalidateSize(), 100);
    });
});
$("#loginButton")?.addEventListener("click", () => {
    const username = getSignedInUser();
    if (username) {
        showToast(`Sesión iniciada como ${username}; cierra sesión para cambiar de usuario`);
        return;
    }
    setModal("loginModal", true);
});
$("#logoutButton")?.addEventListener("click", closeSession);
document.querySelectorAll("[data-close]").forEach((button) => {
    button.addEventListener("click", () => {
        const modalId = button.dataset.close;
        if (modalId)
            setModal(modalId, false);
    });
});
document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
    backdrop.addEventListener("click", (event) => {
        if (event.target === backdrop)
            setModal(backdrop.id, false);
    });
});
document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape")
        return;
    document.querySelectorAll(".modal-backdrop:not([hidden])").forEach((modal) => {
        setModal(modal.id, false);
    });
});
const filters = document.querySelectorAll(".filter");
filters.forEach((filter) => {
    filter.addEventListener("click", () => {
        filters.forEach((item) => item.classList.remove("active"));
        filter.classList.add("active");
        currentFilter = filter.dataset.filter ?? "Todos";
        refreshFilter();
    });
});
$("#policePageButton")?.addEventListener("click", () => setPage(currentPage === "police" ? "home" : "police"));
$("#adminPageButton")?.addEventListener("click", () => setPage(currentPage === "admin" ? "home" : "admin"));
$("#backFromPolice")?.addEventListener("click", () => setPage("home"));
$("#backFromAdmin")?.addEventListener("click", () => setPage("home"));
$(".brand")?.addEventListener("click", (event) => {
    event.preventDefault();
    navigateToSection("mapa");
});
document.querySelectorAll(".main-nav a").forEach((link) => {
    link.addEventListener("click", (event) => {
        event.preventDefault();
        navigateToSection(link.hash.slice(1));
    });
});
renderMainIncidentList();
updateSessionButton();
renderMyIncidents();
renderReportRanking();
renderRiskRanking();
const initialRole = getSignedInRole();
if (initialRole === "policia")
    setPage("police");
else if (initialRole === "admin")
    setPage("admin");
if (initialData.errorMessage)
    showToast(initialData.errorMessage);
else if (initialData.flashMessage)
    showToast(initialData.flashMessage);
$("#locationButton")?.addEventListener("click", () => navigateToSection("mapa", () => centerOnUser(map)));
$("#mapLocateButton")?.addEventListener("click", () => navigateToSection("mapa", () => centerOnUser(map)));
const mapCard = $(".map-card");
$("#mapExpandButton")?.addEventListener("click", () => {
    if (!mapCard)
        return;
    const expanded = mapCard.classList.toggle("is-expanded");
    document.body.classList.toggle("map-expanded", expanded);
    const expandButton = $("#mapExpandButton");
    if (expandButton) {
        expandButton.setAttribute("aria-label", expanded ? "Reducir mapa" : "Ampliar mapa");
        expandButton.textContent = expanded ? "×" : "↗";
    }
    window.setTimeout(() => map?.invalidateSize(), 100);
});
$("#showMore")?.addEventListener("click", () => {
    if (!$("#allIncidentsList")) {
        showToast("No se pudo cargar el listado de avisos");
        return;
    }
    renderAllIncidents();
    setModal("allIncidentsModal", true);
});
$("#registerButton")?.addEventListener("click", () => {
    setModal("loginModal", false);
    setModal("registerModal", true);
});
$("#reportForm")?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!isSignedIn()) {
        setModal("reportModal", false);
        showToast("Tu sesión ha caducado; vuelve a iniciar sesión");
        return;
    }
    const type = $("#reportType").value;
    const delinquent = $("#reportDelinquent").value.trim();
    const description = $("#reportDescription").value;
    if (!selectedCoordinates) {
        showToast("Selecciona en el mapa dónde ocurrió el aviso");
        return;
    }
    submitWebForm("/avisos", {
        type,
        delinquent,
        description,
        latitude: selectedCoordinates[0],
        longitude: selectedCoordinates[1],
    });
});
$("#editIncidentForm")?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (getSignedInRole() !== "admin" || !editingIncidentId) {
        showToast("Solo administración puede modificar avisos");
        return;
    }
    if (!getStoredIncidents().some((incident) => incident.id === editingIncidentId)) {
        setModal("editIncidentModal", false);
        showToast("El aviso ya no está disponible");
        return;
    }
    const title = $("#editIncidentName").value.trim();
    const type = $("#editIncidentType").value;
    const place = $("#editIncidentPlace").value.trim();
    const severity = $("#editIncidentSeverity").value;
    const latitude = Number($("#editIncidentLatitude").value);
    const longitude = Number($("#editIncidentLongitude").value);
    if (!title || !place || !Number.isFinite(latitude) || !Number.isFinite(longitude)
        || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
        showToast("Comprueba el título, la ubicación y las coordenadas");
        return;
    }
    submitWebForm(`/avisos/${editingIncidentId}`, {
        title,
        type,
        place,
        severity,
        latitude,
        longitude,
    }, "PUT");
});
$("#registerForm")?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (getSignedInUser()) {
        showToast("Cierra la sesión actual antes de registrar otro usuario");
        return;
    }
    const username = $("#registerUser").value.trim().toLowerCase();
    const password = $("#registerPassword").value;
    submitWebForm("/register", { name: username, password });
});
const openRanking = () => setModal("rankingModal", true);
$("#openRankingButton")?.addEventListener("click", openRanking);
$("#openRankingLink")?.addEventListener("click", openRanking);
$("#loginForm")?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (getSignedInUser()) {
        setModal("loginModal", false);
        showToast("Cierra la sesión actual antes de cambiar de usuario");
        return;
    }
    const username = $("#loginUser")?.value.trim().toLowerCase();
    const password = $("#loginPassword")?.value;
    if (!username || !password) {
        showToast("Introduce usuario y contraseña");
        return;
    }
    submitWebForm("/login", { name: username, password });
});
