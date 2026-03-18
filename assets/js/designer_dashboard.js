(function () {
  'use strict';

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function normalizeStatus(status) {
    var v = String(status || '').toLowerCase().trim();
    if (v === 'open' || v === 'resolved' || v === 'in_progress' || v === 'closed' || v === 'fault') {
      return v;
    }
    return 'open';
  }

  function statusToState(status) {
    var s = normalizeStatus(status);
    if (s === 'in_progress') return 'in_progress';
    if (s === 'closed' || s === 'fault') return 'fault';
    return 'working';
  }

  function statusLabel(status) {
    var s = normalizeStatus(status);
    if (s === 'in_progress') return 'In Progress';
    if (s === 'closed') return 'Closed';
    if (s === 'fault') return 'Fault';
    if (s === 'resolved') return 'Resolved';
    return 'Open';
  }

  function statusBadgeClass(status) {
    var s = normalizeStatus(status);
    if (s === 'in_progress') return 'text-bg-warning';
    if (s === 'closed' || s === 'fault') return 'text-bg-danger';
    return 'text-bg-success';
  }

  function setupUploadDropZone() {
    var uploadInput = document.getElementById('blueprint-svg-input');
    var dropZone = document.getElementById('svg-drop-zone');
    if (!uploadInput || !dropZone) return;

    ['dragenter', 'dragover'].forEach(function (evtName) {
      dropZone.addEventListener(evtName, function (evt) {
        evt.preventDefault();
        dropZone.classList.add('drag-active');
      });
    });

    ['dragleave', 'drop'].forEach(function (evtName) {
      dropZone.addEventListener(evtName, function (evt) {
        evt.preventDefault();
        dropZone.classList.remove('drag-active');
      });
    });

    dropZone.addEventListener('drop', function (evt) {
      if (!evt.dataTransfer || !evt.dataTransfer.files || !evt.dataTransfer.files.length) return;
      uploadInput.files = evt.dataTransfer.files;
    });

    dropZone.addEventListener('click', function () {
      uploadInput.click();
    });
  }

  function setupDesignerMap() {
    var cfg = window.designerDashboardConfig || {};
    var zoneCatalog = cfg.zoneCatalog || {};
    var mapRoot = document.getElementById('designer-map-root');
    var selectedIdText = document.getElementById('designer-selected-id');
    var editComponentId = document.getElementById('designer-edit-component-id');
    var editName = document.getElementById('designer-edit-name');
    var editType = document.getElementById('designer-edit-type');
    var editDescription = document.getElementById('designer-edit-description');
    var editPoint = document.getElementById('designer-edit-point');
    var editStatus = document.getElementById('designer-edit-status');
    var applyBtn = document.getElementById('designer-apply-btn');
    var searchInput = document.getElementById('designer-component-search');
    var statusFilter = document.getElementById('designer-status-filter');
    var componentList = document.getElementById('designer-component-list');
    var shapeSelector = 'rect,path,polygon,polyline,circle,ellipse,line';
    var fillableTags = { rect: true, path: true, polygon: true, polyline: true, circle: true, ellipse: true };
    var zoneTargets = {};
    var componentButtons = {};
    var selectedZoneId = '';
    var selectedMapElement = null;

    function getHiddenInput(prefix, zoneId) {
      return document.getElementById(prefix + zoneId);
    }

    function getZoneTargets(zoneElement) {
      if (!zoneElement) return [];
      var tag = (zoneElement.tagName || '').toLowerCase();
      if (fillableTags[tag] || tag === 'line') return [zoneElement];
      var descendants = zoneElement.querySelectorAll(shapeSelector);
      return Array.prototype.filter.call(descendants, function (node) {
        var nearestWithId = node.closest('[id]');
        return nearestWithId === zoneElement;
      });
    }

    function getZoneNodes(zoneElement) {
      var baseTargets = zoneTargets[zoneElement.id] || [zoneElement];
      if (baseTargets.indexOf(zoneElement) !== -1) return baseTargets;
      return [zoneElement].concat(baseTargets);
    }

    function prepareZone(zoneElement) {
      zoneElement.classList.add('interactive-zone');
      zoneElement.style.pointerEvents = 'all';

      var targets = getZoneTargets(zoneElement);
      targets.forEach(function (target) {
        target.classList.add('interactive-zone', 'zone-visual-target');
        target.style.pointerEvents = 'all';
        var tag = (target.tagName || '').toLowerCase();
        if (fillableTags[tag]) {
          target.setAttribute('fill', '#000');
          target.setAttribute('fill-opacity', '0.001');
        }
      });
      return targets.length ? targets : [zoneElement];
    }

    function setZoneSelected(zoneElement, isSelected) {
      var method = isSelected ? 'add' : 'remove';
      getZoneNodes(zoneElement).forEach(function (node) {
        node.classList[method]('zone-selected');
      });
    }

    function applyStateClass(zoneElement, state) {
      var nodes = getZoneNodes(zoneElement);
      nodes.forEach(function (node) {
        node.classList.remove('zone-state-working', 'zone-state-fault', 'zone-state-inprogress');
      });
      if (state === 'fault') {
        nodes.forEach(function (node) { node.classList.add('zone-state-fault'); });
      } else if (state === 'in_progress') {
        nodes.forEach(function (node) { node.classList.add('zone-state-inprogress'); });
      } else {
        nodes.forEach(function (node) { node.classList.add('zone-state-working'); });
      }
    }

    function setEditorEnabled(enabled) {
      [editComponentId, editName, editType, editDescription, editPoint, editStatus, applyBtn].forEach(function (el) {
        if (el) el.disabled = !enabled;
      });
    }

    function refreshComponentButton(zoneId) {
      var btn = componentButtons[zoneId];
      var meta = zoneCatalog[zoneId];
      if (!btn || !meta) return;
      var badgeClass = statusBadgeClass(meta.status);
      var badgeText = statusLabel(meta.status);
      btn.innerHTML =
        '<div class="d-flex justify-content-between align-items-center">' +
        '<div><div class="fw-semibold small">' + escapeHtml(meta.name || zoneId) + '</div><div class="text-muted small">' +
        escapeHtml(meta.type || 'Component') + ' • ' + escapeHtml(zoneId) + '</div></div>' +
        '<span class="badge ' + badgeClass + '">' + escapeHtml(badgeText) + '</span></div>';
    }

    function createComponentButton(zoneId) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'list-group-item list-group-item-action';
      btn.dataset.zoneId = zoneId;
      btn.addEventListener('click', function () {
        var element = document.getElementById(zoneId);
        if (element) selectComponent(element, zoneId);
      });
      componentButtons[zoneId] = btn;
      componentList.appendChild(btn);
      refreshComponentButton(zoneId);
    }

    function loadEditor(zoneId) {
      var meta = zoneCatalog[zoneId];
      if (!meta) return;
      selectedIdText.textContent = zoneId;
      editComponentId.value = meta.componentId || '';
      editName.value = meta.name || '';
      editType.value = meta.type || '';
      editDescription.value = meta.description || '';
      editPoint.value = meta.mainPoint || '';
      editStatus.value = normalizeStatus(meta.status);
    }

    function applyEditorToHidden(zoneId) {
      var meta = zoneCatalog[zoneId];
      if (!meta) return;

      meta.componentId = (editComponentId.value || '').trim();
      meta.name = (editName.value || '').trim() || zoneId;
      meta.type = (editType.value || '').trim() || 'Component';
      meta.description = (editDescription.value || '').trim();
      meta.mainPoint = (editPoint.value || '').trim();
      meta.status = normalizeStatus(editStatus.value);
      meta.state = statusToState(meta.status);

      var hiddenName = getHiddenInput('map-name-', zoneId);
      var hiddenType = getHiddenInput('map-type-', zoneId);
      var hiddenDescription = getHiddenInput('map-description-', zoneId);
      var hiddenCustomId = getHiddenInput('map-custom-id-', zoneId);
      var hiddenStatus = getHiddenInput('map-status-', zoneId);
      var hiddenPoint = getHiddenInput('map-point-', zoneId);
      if (hiddenName) hiddenName.value = meta.name;
      if (hiddenType) hiddenType.value = meta.type;
      if (hiddenDescription) hiddenDescription.value = meta.description;
      if (hiddenCustomId) hiddenCustomId.value = meta.componentId;
      if (hiddenStatus) hiddenStatus.value = meta.status;
      if (hiddenPoint) hiddenPoint.value = meta.mainPoint;

      var mapElement = document.getElementById(zoneId);
      if (mapElement && meta.trackStatus) {
        applyStateClass(mapElement, meta.state);
      }
      refreshComponentButton(zoneId);
      applyFilters();
    }

    function selectComponent(element, zoneId) {
      if (selectedMapElement) setZoneSelected(selectedMapElement, false);
      if (componentButtons[selectedZoneId]) componentButtons[selectedZoneId].classList.remove('active');
      selectedMapElement = element;
      selectedZoneId = zoneId;
      setZoneSelected(element, true);
      if (componentButtons[zoneId]) componentButtons[zoneId].classList.add('active');
      setEditorEnabled(true);
      loadEditor(zoneId);
      editName.focus();
    }

    function matchesStatusFilter(componentStatus, filterValue) {
      var s = normalizeStatus(componentStatus);
      if (filterValue === 'all') return true;
      if (filterValue === 'fault') return s === 'fault' || s === 'closed';
      return s === filterValue;
    }

    function applyFilters() {
      var q = String((searchInput && searchInput.value) || '').toLowerCase().trim();
      var filter = String((statusFilter && statusFilter.value) || 'all').toLowerCase().trim();
      Object.keys(zoneCatalog).forEach(function (zoneId) {
        var meta = zoneCatalog[zoneId];
        var searchable = (meta.name + ' ' + meta.type + ' ' + meta.id + ' ' + (meta.componentId || '')).toLowerCase();
        var matchesText = q === '' || searchable.indexOf(q) !== -1;
        var matchesStatus = matchesStatusFilter(meta.status, filter);
        var visible = matchesText && matchesStatus;

        var btn = componentButtons[zoneId];
        if (btn) btn.classList.toggle('d-none', !visible);

        var zoneElement = document.getElementById(zoneId);
        if (zoneElement) {
          getZoneNodes(zoneElement).forEach(function (node) {
            node.classList.toggle('zone-filter-hidden', !visible);
          });
        }
      });
    }

    if (!mapRoot || !componentList || !selectedIdText || !applyBtn) return;

    setEditorEnabled(false);
    Object.keys(zoneCatalog).forEach(function (zoneId) {
      var element = document.getElementById(zoneId);
      if (!element || !mapRoot.contains(element)) return;
      zoneTargets[zoneId] = prepareZone(element);
      element.setAttribute('tabindex', '0');
      element.setAttribute('role', 'button');
      element.setAttribute('aria-label', zoneCatalog[zoneId].name || zoneId);
      if (zoneCatalog[zoneId].trackStatus) {
        applyStateClass(element, statusToState(zoneCatalog[zoneId].status));
      }
      createComponentButton(zoneId);
    });

    mapRoot.addEventListener('click', function (event) {
      var target = event.target;
      if (!target || !(target instanceof Element)) return;
      var hit = target.closest('[id]');
      if (!hit || !mapRoot.contains(hit)) return;
      var zoneId = hit.getAttribute('id') || '';
      if (!zoneCatalog[zoneId]) return;
      selectComponent(hit, zoneId);
    });

    mapRoot.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      var target = event.target;
      if (!target || !(target instanceof Element)) return;
      var hit = target.closest('[id]');
      if (!hit || !mapRoot.contains(hit)) return;
      var zoneId = hit.getAttribute('id') || '';
      if (!zoneCatalog[zoneId]) return;
      event.preventDefault();
      selectComponent(hit, zoneId);
    });

    applyBtn.addEventListener('click', function () {
      if (!selectedZoneId) return;
      applyEditorToHidden(selectedZoneId);
    });

    [editComponentId, editName, editType, editDescription, editPoint, editStatus].forEach(function (input) {
      if (!input) return;
      input.addEventListener('input', function () {
        if (!selectedZoneId) return;
        applyEditorToHidden(selectedZoneId);
      });
      input.addEventListener('change', function () {
        if (!selectedZoneId) return;
        applyEditorToHidden(selectedZoneId);
      });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);
    applyFilters();
  }

  document.addEventListener('DOMContentLoaded', function () {
    setupUploadDropZone();
    setupDesignerMap();
  });
})();

