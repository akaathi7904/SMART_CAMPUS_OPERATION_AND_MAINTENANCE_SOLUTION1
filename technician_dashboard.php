<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role']!=='technician') { header('Location: index.php'); exit; }
$mysqli = db();
$user_id = intval($_SESSION['user_id']);
$plans = blueprints_list();
$plans_by_department = blueprints_group_by_department($plans);
$selected_plan_id = blueprints_normalize_plan_id($_GET['plan'] ?? ($_POST['current_plan_id'] ?? ''));
$active_plan = $selected_plan_id !== '' ? blueprints_find_plan($selected_plan_id) : null;
if (!$active_plan) {
    $active_plan = blueprints_get_active_plan();
}
if (!$active_plan && !empty($plans)) {
    $active_plan = $plans[0];
}
$active_plan_id = trim((string)($active_plan['id'] ?? ''));
$active_plan_name = trim((string)($active_plan['name'] ?? ''));
$active_plan_department = trim((string)($active_plan['department'] ?? 'General'));
$zone_catalog = classroom_zone_catalog($active_plan_id);
$status_update_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tech_component_id'])) {
    $component_id = trim($_POST['tech_component_id']);
    $new_status = trim($_POST['tech_component_status'] ?? '');
    $tech_note = trim($_POST['tech_status_note'] ?? '');
    $allowed_statuses = ['open', 'in_progress', 'resolved', 'closed'];

    if (!isset($zone_catalog[$component_id]) || !classroom_is_status_component($component_id, $zone_catalog[$component_id])) {
        $status_update_error = 'Select a valid component from the classroom plan.';
    } elseif (!in_array($new_status, $allowed_statuses, true)) {
        $status_update_error = 'Select a valid status.';
    } else {
        $component_name = $zone_catalog[$component_id]['name'];
        $component_type = $zone_catalog[$component_id]['type'];
        $component_like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $component_id);
        $plan_like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $active_plan_id);
        $like_pattern = '%Component ID: ' . $component_like . '%';
        if ($active_plan_id !== '') {
            $plan_pattern = '%Plan ID: ' . $plan_like . '%';
            $latest = $mysqli->prepare("SELECT id,description FROM tickets WHERE description LIKE ? ESCAPE '\\\\' AND (description LIKE ? ESCAPE '\\\\' OR description NOT LIKE '%Plan ID:%') ORDER BY id DESC LIMIT 1");
            $latest->bind_param('ss', $like_pattern, $plan_pattern);
        } else {
            $latest = $mysqli->prepare("SELECT id,description FROM tickets WHERE description LIKE ? ESCAPE '\\\\' ORDER BY id DESC LIMIT 1");
            $latest->bind_param('s', $like_pattern);
        }
        $latest->execute();
        $latest_result = $latest->get_result();
        $time_now = date('Y-m-d H:i:s');
        $note_line = $tech_note !== '' ? " Note: {$tech_note}" : '';

        if ($latest_row = $latest_result->fetch_assoc()) {
            $ticket_id = (int)$latest_row['id'];
            $description = (string)($latest_row['description'] ?? '');
            $description .= "\n\nTechnician Update ({$time_now}): Status changed to {$new_status}.{$note_line}";
            $upd = $mysqli->prepare('UPDATE tickets SET status=?, assigned_role="technician", assigned_to=?, description=? WHERE id=?');
            $upd->bind_param('sisi', $new_status, $user_id, $description, $ticket_id);
            $upd->execute();
        } else {
            $title = 'Technician Status Update: ' . $component_name;
            $plan_line = $active_plan_id !== '' ? "Plan ID: {$active_plan_id}\n" : '';
            $description = "{$plan_line}Component ID: {$component_id}\nComponent: {$component_name}\nType: {$component_type}\nReported via technician dashboard.\n\nTechnician Update ({$time_now}): Status set to {$new_status}.{$note_line}";
            $assigned_role = 'technician';
            $ins = $mysqli->prepare('INSERT INTO tickets (student_id,title,description,assigned_to,assigned_role,status) VALUES (NULL,?,?,?,?,?)');
            $ins->bind_param('ssiss', $title, $description, $user_id, $assigned_role, $new_status);
            $ins->execute();
        }

        $redirect_url = 'technician_dashboard.php?component_updated=1';
        if ($active_plan_id !== '') {
            $redirect_url .= '&plan=' . urlencode($active_plan_id);
        }
        header('Location: ' . $redirect_url);
        exit;
    }
}

$res = $mysqli->query("SELECT * FROM tickets WHERE assigned_role='technician' OR assigned_to={$user_id}");
$plan_svg_markup = blueprint_plan_markup($active_plan_id);
if (!is_string($plan_svg_markup) || trim($plan_svg_markup) === '') {
    $plan_svg_markup = false;
}
$blueprint_meta = blueprint_metadata($active_plan_id);
$blueprint_updated_by = trim((string)($blueprint_meta['updated_by'] ?? ''));
$blueprint_updated_at_raw = trim((string)($blueprint_meta['updated_at'] ?? ''));
$blueprint_updated_at = '';
if ($blueprint_updated_at_raw !== '') {
    $ts = strtotime($blueprint_updated_at_raw);
    $blueprint_updated_at = $ts ? date('Y-m-d H:i', $ts) : $blueprint_updated_at_raw;
}
$zone_states = classroom_zone_states($mysqli, $active_plan_id);
$zone_latest_statuses = classroom_zone_latest_ticket_statuses($mysqli, $active_plan_id);
$zone_config = [];
foreach ($zone_catalog as $zone_id => $meta) {
    $state = $zone_states[$zone_id] ?? 'working';
    $ticket_status_value = $zone_latest_statuses[$zone_id] ?? '';
    $manual_status = strtolower(trim((string)($meta['status'] ?? '')));
    if (!in_array($ticket_status_value, ['open', 'in_progress', 'resolved', 'closed', 'fault'], true)) {
        $ticket_status_value = in_array($manual_status, ['open', 'in_progress', 'resolved', 'closed', 'fault'], true) ? $manual_status : '';
    }
    $track_status = classroom_is_status_component($zone_id, $meta);
    $zone_config[$zone_id] = [
        'name' => $meta['name'],
        'type' => $meta['type'],
        'description' => $meta['description'] ?? '',
        'componentId' => $meta['component_id'] ?? '',
        'mainPoint' => $meta['main_point'] ?? '',
        'status' => classroom_ticket_status_label($ticket_status_value, $state),
        'state' => $state,
        'ticketStatus' => $ticket_status_value,
        'trackStatus' => $track_status
    ];
}
$zone_config_json = json_encode($zone_config, JSON_UNESCAPED_SLASHES);
$page_title = 'Technician Dashboard';
require 'partials/header.php';
?>

<!-- Action Messages -->
<?php if (isset($_GET['component_updated']) && $_GET['component_updated'] === '1'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4"><i class="bi bi-check-circle me-1"></i> Component status updated successfully.</div>
<?php endif; ?>
<?php if ($status_update_error !== ''): ?>
  <div class="alert alert-danger shadow-sm border-0 mb-4"><i class="bi bi-exclamation-triangle me-1"></i> <?php echo htmlspecialchars($status_update_error); ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-xl-8">
    <div class="css-card mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Classroom Blueprint Monitor</h5>
        <?php if (!empty($plans_by_department)): ?>
           <div class="dropdown">
             <button class="btn btn-saas btn-saas-outline dropdown-toggle btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
               <i class="bi bi-map me-1"></i> Select Blueprint
             </button>
             <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 280px; max-height: 400px; overflow-y: auto;">
                 <?php foreach ($plans_by_department as $department_name => $department_plans): ?>
                   <li><h6 class="dropdown-header text-uppercase text-primary fw-bold mt-2"><?php echo htmlspecialchars($department_name); ?></h6></li>
                   <?php foreach ($department_plans as $plan): ?>
                     <?php $p_id = $plan['id']; ?>
                     <li>
                       <a class="dropdown-item d-flex justify-content-between align-items-center py-2 rounded <?php echo ($selected_plan_id === $p_id) ? 'active bg-light text-primary fw-bold' : ''; ?>" 
                          href="technician_dashboard.php?plan=<?php echo urlencode($p_id); ?>">
                          <?php echo htmlspecialchars($plan['name']); ?>
                          <?php if($active_plan_id === $p_id): ?><i class="bi bi-check-circle-fill text-success"></i><?php endif; ?>
                       </a>
                     </li>
                   <?php endforeach; ?>
                 <?php endforeach; ?>
             </ul>
           </div>
        <?php endif; ?>
      </div>

      <?php if ($active_plan_name !== ''): ?>
        <div class="mb-3">
           <h6 class="text-primary fw-bold mb-1"><?php echo htmlspecialchars($active_plan_name); ?></h6>
           <span class="badge border bg-light text-dark"><i class="bi bi-building me-1"></i> <?php echo htmlspecialchars($active_plan_department !== '' ? $active_plan_department : 'General'); ?></span>
           <?php if ($blueprint_updated_by !== '' || $blueprint_updated_at !== ''): ?>
             <span class="text-muted small ms-2"><i class="bi bi-clock-history mx-1"></i> Updated <?php echo $blueprint_updated_at !== '' ? ' on ' . htmlspecialchars($blueprint_updated_at) : ''; ?></span>
           <?php endif; ?>
        </div>
      <?php endif; ?>
      
      <?php if ($plan_svg_markup === false): ?>
        <div class="text-center py-5 text-muted">
           <i class="bi bi-map display-4 text-light"></i>
           <p class="mt-3">Blueprint unavailable. Please select a valid classroom plan.</p>
        </div>
      <?php else: ?>
        <div id="tech-classroom-plan-root" class="classroom-plan-root mb-3">
          <?php echo $plan_svg_markup; ?>
        </div>
        
        <div class="d-flex flex-wrap gap-2 text-sm mt-2">
           <span class="badge badge-resolved px-3 border border-success"><i class="bi bi-circle-fill text-success me-1"></i> Operational</span>
           <span class="badge badge-inprogress px-3 border border-warning"><i class="bi bi-circle-fill text-warning me-1"></i> In Progress</span>
           <span class="badge badge-open px-3 border border-danger"><i class="bi bi-circle-fill text-danger me-1"></i> Fault / Closed</span>
        </div>
      <?php endif; ?>
    </div>
  </div>
  
  <div class="col-12 col-xl-4">
    <div class="css-card mb-4 bg-light border-0">
      <h6 class="fw-bold mb-3 text-uppercase text-muted" style="font-size: 0.75rem;"><i class="bi bi-sliders me-1"></i> Component Status Updater</h6>

      <div class="bg-white p-3 rounded border mb-3">
         <div class="mb-2"><small class="text-muted d-block">Component</small><span id="tech-zone-details-name" class="fw-medium">Select an element on the map</span></div>
         <div class="mb-2"><small class="text-muted d-block">Type</small><span id="tech-zone-details-type" class="text-muted">-</span></div>
         <div class="mb-2"><small class="text-muted d-block">Point</small><span id="tech-zone-details-main-point" class="text-muted">-</span></div>
         <div class="mt-2 text-center pt-2 border-top">
            <span id="tech-zone-details-status" class="fw-bold fs-6">-</span>
         </div>
      </div>
      
      <form method="post" id="tech-zone-status-form">
        <input type="hidden" name="current_plan_id" value="<?php echo htmlspecialchars($active_plan_id); ?>">
        <input type="hidden" name="tech_component_id" id="tech-component-id" value="">
        <input type="hidden" id="tech-component-name" value="">
        
        <div class="mb-3">
          <label for="tech-component-status" class="form-label text-muted fw-bold">Update Hardware Status</label>
          <select id="tech-component-status" name="tech_component_status" class="form-select" required disabled>
            <option value="">-- Choose New Status --</option>
            <option value="open">Fault / Open Ticket (Red)</option>
            <option value="in_progress">In Progress / Under Repair (Yellow)</option>
            <option value="resolved">Resolved / Working (Green)</option>
            <option value="closed">Closed Accounted (Green)</option>
          </select>
        </div>
        <div class="mb-3">
          <label for="tech-status-note" class="form-label text-muted fw-bold">Technician Service Note</label>
          <textarea id="tech-status-note" name="tech_status_note" class="form-control" rows="3" placeholder="Log parts replaced, repairs done, or why it failed..."></textarea>
        </div>
        <button type="submit" id="tech-status-submit-btn" class="btn btn-saas btn-saas-primary w-100 fw-bold" disabled>
           <i class="bi bi-database-up me-1"></i> Save Component Status
        </button>
      </form>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12">
    <div class="css-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
         <h5 class="fw-bold mb-0">My Assigned Tasks & Tickets</h5>
      </div>
      
      <?php if($res->num_rows > 0): ?>
        <div class="table-wrapper">
          <table class="modern-table">
            <thead>
               <tr>
                  <th>Ticket ID</th>
                  <th>Task Title</th>
                  <th>Current Status</th>
                  <th>Quick Action</th>
               </tr>
            </thead>
            <tbody>
              <?php while($t = $res->fetch_assoc()): 
                $badge_class = 'badge-primary';
                if($t['status'] === 'open') $badge_class = 'badge-open';
                if($t['status'] === 'in_progress') $badge_class = 'badge-inprogress';
                if($t['status'] === 'resolved' || $t['status'] === 'closed') $badge_class = 'badge-resolved';
              ?>
              <tr>
                <td class="text-muted fw-medium">#<?php echo $t['id']; ?></td>
                <td class="fw-semibold text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($t['title']); ?></td>
                <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $t['status']))); ?></span></td>
                <td>
                  <a class="btn btn-sm btn-saas btn-saas-outline py-1" href="update_ticket.php?id=<?php echo $t['id']; ?>">
                     Edit Ticket <i class="bi bi-pencil ms-1"></i>
                  </a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
         <div class="text-center py-5 text-muted">
            <i class="bi bi-check-circle display-4 text-success opacity-50"></i>
            <p class="mt-3 fs-5">You're all caught up!</p>
            <p class="small">No tasks currently assigned to you.</p>
         </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($plan_svg_markup !== false): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const root = document.getElementById('tech-classroom-plan-root');
  if (!root) {
    return;
  }

  const detailsName = document.getElementById('tech-zone-details-name');
  const detailsType = document.getElementById('tech-zone-details-type');
  const detailsMainPoint = document.getElementById('tech-zone-details-main-point');
  const detailsStatus = document.getElementById('tech-zone-details-status');
  const componentIdInput = document.getElementById('tech-component-id');
  const componentNameInput = document.getElementById('tech-component-name');
  const componentStatusSelect = document.getElementById('tech-component-status');
  const submitBtn = document.getElementById('tech-status-submit-btn');

  const zoneConfig = <?php echo $zone_config_json ?: '{}'; ?>;
  const shapeSelector = 'rect,path,polygon,polyline,circle,ellipse,line';
  const fillableTags = {
    rect: true,
    path: true,
    polygon: true,
    polyline: true,
    circle: true,
    ellipse: true
  };
  const zoneTargets = {};

  let selectedZone = null;

  function getZoneTargets(zoneElement) {
    if (!zoneElement) { return []; }
    const tag = (zoneElement.tagName || '').toLowerCase();
    if (fillableTags[tag] || tag === 'line') { return [zoneElement]; }
    const descendants = zoneElement.querySelectorAll(shapeSelector);
    return Array.prototype.filter.call(descendants, function (node) {
      const nearestWithId = node.closest('[id]');
      return nearestWithId === zoneElement;
    });
  }

  function getZoneNodes(zoneElement) {
    const baseTargets = zoneTargets[zoneElement.id] || [zoneElement];
    if (baseTargets.indexOf(zoneElement) !== -1) { return baseTargets; }
    return [zoneElement].concat(baseTargets);
  }

  function prepareZone(zoneElement) {
    zoneElement.classList.add('interactive-zone');
    zoneElement.style.pointerEvents = 'all';

    const targets = getZoneTargets(zoneElement);
    targets.forEach(function (target) {
      target.classList.add('interactive-zone', 'zone-visual-target');
      target.style.pointerEvents = 'all';

      const tag = (target.tagName || '').toLowerCase();
      if (fillableTags[tag]) {
        target.setAttribute('fill', '#000');
        target.setAttribute('fill-opacity', '0.001');
      }
    });

    return targets.length ? targets : [zoneElement];
  }

  function setZoneSelected(zoneElement, isSelected) {
    const method = isSelected ? 'add' : 'remove';
    getZoneNodes(zoneElement).forEach(function (node) {
      node.classList[method]('zone-selected');
    });
  }

  function applyStateClass(zoneElement, state) {
    const nodes = getZoneNodes(zoneElement);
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

  function selectZone(zoneElement, zoneId, zoneMeta) {
    if (selectedZone) { setZoneSelected(selectedZone, false); }
    setZoneSelected(zoneElement, true);
    selectedZone = zoneElement;

    if (detailsName) detailsName.textContent = zoneMeta.name;
    if (detailsType) detailsType.textContent = zoneMeta.type;
    if (detailsMainPoint) detailsMainPoint.textContent = zoneMeta.mainPoint || '-';
    
    if (detailsStatus) {
       detailsStatus.textContent = zoneMeta.status;
       let stateMap = { 'working': 'text-success', 'in_progress': 'text-warning', 'fault': 'text-danger' };
       detailsStatus.className = 'fw-bold fs-6 ' + (stateMap[zoneMeta.state] || 'text-primary');
    }

    if (componentIdInput) componentIdInput.value = zoneId;
    if (componentNameInput) componentNameInput.value = zoneMeta.name;
    
    if (componentStatusSelect) {
      componentStatusSelect.value = zoneMeta.ticketStatus || '';
      componentStatusSelect.disabled = !zoneMeta.trackStatus;
    }
    
    if (submitBtn) { submitBtn.disabled = !zoneMeta.trackStatus; }
  }

  Object.keys(zoneConfig).forEach(function (zoneId) {
    const zoneElement = document.getElementById(zoneId);
    if (!zoneElement || !root.contains(zoneElement)) { return; }

    zoneTargets[zoneId] = prepareZone(zoneElement);
    if (zoneConfig[zoneId].trackStatus) { applyStateClass(zoneElement, zoneConfig[zoneId].state); }
    zoneElement.setAttribute('tabindex', '0');
    zoneElement.setAttribute('role', 'button');
    zoneElement.setAttribute('aria-label', zoneConfig[zoneId].name);

    zoneElement.addEventListener('click', function () { selectZone(zoneElement, zoneId, zoneConfig[zoneId]); });
    zoneElement.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        selectZone(zoneElement, zoneId, zoneConfig[zoneId]);
      }
    });
  });
});
</script>
<?php endif; ?>

<?php require 'partials/footer.php'; ?>
