<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin') {
    header('Location: index.php'); exit;
}

$mysqli = db();
$tickets_count = (int)($mysqli->query('SELECT COUNT(*) AS c FROM tickets')->fetch_assoc()['c'] ?? 0);
$open_count = (int)($mysqli->query("SELECT COUNT(*) AS c FROM tickets WHERE status='open'")->fetch_assoc()['c'] ?? 0);
$inprogress_count = (int)($mysqli->query("SELECT COUNT(*) AS c FROM tickets WHERE status='in_progress'")->fetch_assoc()['c'] ?? 0);
$role_counts = ['student' => 0, 'technician' => 0, 'designer' => 0];
$role_res = $mysqli->query('SELECT role, COUNT(*) AS c FROM users GROUP BY role');
if ($role_res) {
    while ($rr = $role_res->fetch_assoc()) {
        $role = $rr['role'] ?? '';
        if (array_key_exists($role, $role_counts)) {
            $role_counts[$role] = (int)$rr['c'];
        }
    }
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$recent = $mysqli->query("SELECT t.id,t.title,t.status,t.created_at, u.name AS student, a.name AS assigned_name
    FROM tickets t
    LEFT JOIN users u ON t.student_id = u.id
    LEFT JOIN users a ON t.assigned_to = a.id
    ORDER BY t.created_at DESC LIMIT 8");
$plans = blueprints_list();
$plans_by_department = blueprints_group_by_department($plans);
$selected_plan_id = blueprints_normalize_plan_id($_GET['plan'] ?? '');
$active_plan = $selected_plan_id !== '' ? blueprints_find_plan($selected_plan_id) : null;
if (!$active_plan) {
    $selected_plan_id = '';
}
$active_plan_id = trim((string)($active_plan['id'] ?? ''));
$active_plan_name = trim((string)($active_plan['name'] ?? ''));
$active_plan_department = trim((string)($active_plan['department'] ?? 'General'));
$plan_svg_markup = false;
$blueprint_meta = ['updated_by' => '', 'updated_at' => ''];
if ($active_plan_id !== '') {
$plan_svg_markup = blueprint_plan_markup($active_plan_id);
if (!is_string($plan_svg_markup) || trim($plan_svg_markup) === '') {
    $plan_svg_markup = false;
}
    $blueprint_meta = blueprint_metadata($active_plan_id);
}
$blueprint_updated_by = trim((string)($blueprint_meta['updated_by'] ?? ''));
$blueprint_updated_at_raw = trim((string)($blueprint_meta['updated_at'] ?? ''));
$blueprint_updated_at = '';
if ($blueprint_updated_at_raw !== '') {
    $ts = strtotime($blueprint_updated_at_raw);
    $blueprint_updated_at = $ts ? date('Y-m-d H:i', $ts) : $blueprint_updated_at_raw;
}
$zone_catalog = [];
$zone_states = [];
$zone_latest_statuses = [];
if ($active_plan_id !== '') {
    $zone_catalog = classroom_zone_catalog($active_plan_id);
    $zone_states = classroom_zone_states($mysqli, $active_plan_id);
    $zone_latest_statuses = classroom_zone_latest_ticket_statuses($mysqli, $active_plan_id);
}
$zone_config = [];
foreach ($zone_catalog as $zone_id => $meta) {
    $state = $zone_states[$zone_id] ?? 'working';
    $ticket_status = $zone_latest_statuses[$zone_id] ?? null;
    $effective_status = $ticket_status ?: (trim((string)($meta['status'] ?? '')) ?: null);
    $track_status = classroom_is_status_component($zone_id, $meta);
    $zone_config[$zone_id] = [
        'name' => $meta['name'],
        'type' => $meta['type'],
        'description' => $meta['description'] ?? '',
        'componentId' => $meta['component_id'] ?? '',
        'mainPoint' => $meta['main_point'] ?? '',
        'status' => classroom_ticket_status_label($effective_status, $state),
        'state' => $state,
        'trackStatus' => $track_status
    ];
}
$zone_config_json = json_encode($zone_config, JSON_UNESCAPED_SLASHES);

$page_title = 'Welcome back, ' . htmlspecialchars($_SESSION['name']);
require 'partials/header.php';
?>

<!-- Action Messages -->
<?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4">Ticket deleted successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['delete_error'])): ?>
  <div class="alert alert-danger shadow-sm border-0 mb-4">Delete failed (<?php echo htmlspecialchars($_GET['delete_error']); ?>).</div>
<?php endif; ?>

<!-- Top Metrics Row -->
<div class="row g-4 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="css-card stat-card">
      <div class="stat-icon info"><i class="bi bi-ticket-perforated"></i></div>
      <div class="stat-details">
        <div class="stat-label">Total Tickets</div>
        <div class="stat-value"><?php echo $tickets_count; ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="css-card stat-card">
      <div class="stat-icon danger"><i class="bi bi-exclamation-circle"></i></div>
      <div class="stat-details">
        <div class="stat-label">Open Tickets</div>
        <div class="stat-value"><?php echo $open_count; ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="css-card stat-card">
      <div class="stat-icon warning"><i class="bi bi-gear-wide-connected"></i></div>
      <div class="stat-details">
        <div class="stat-label">In Progress</div>
        <div class="stat-value"><?php echo $inprogress_count; ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="css-card stat-card">
      <div class="stat-icon success"><i class="bi bi-people"></i></div>
      <div class="stat-details">
        <div class="stat-label">Total Users</div>
        <div class="stat-value"><?php echo array_sum($role_counts); ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Plan Monitor & Tickets Row -->
<div class="row g-4 mb-4">
  <div class="col-12 col-xxl-8">
    <div class="css-card h-100">
      <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h5 class="mb-0 fw-bold">Live Blueprint Monitor</h5>
        <div class="d-flex gap-2">
           <span class="badge badge-resolved">Working</span>
           <span class="badge badge-inprogress">Progress</span>
           <span class="badge badge-open">Fault</span>
        </div>
      </div>

       <?php if (!empty($plans_by_department)): ?>
          <div class="mb-4">
            <label class="form-label text-muted small text-uppercase fw-bold">Select Active Blueprint</label>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($plans_by_department as $dept_name => $dept_plans): ?>
                 <?php foreach ($dept_plans as $plan): ?>
                    <a href="admin_dashboard.php?plan=<?php echo urlencode($plan['id']); ?>" 
                       class="btn btn-sm py-2 <?php echo ($active_plan_id === $plan['id']) ? 'btn-saas-primary shadow-lg' : 'btn-saas-outline'; ?>"
                       style="border-radius: 999px;">
                      <?php echo htmlspecialchars($plan['name']); ?>
                    </a>
                 <?php endforeach; ?>
              <?php endforeach; ?>
            </div>
          </div>
       <?php endif; ?>

       <?php if ($active_plan_id === ''): ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-map display-4 text-light"></i>
            <p class="mt-3">Select a blueprint from above to monitor its live status.</p>
          </div>
       <?php elseif ($plan_svg_markup === false): ?>
          <div class="alert alert-warning mb-0" role="alert">Classroom plan unavailable or corrupt.</div>
       <?php else: ?>
          <div class="row g-4 align-items-start">
            <div class="col-lg-8">
              <div id="classroom-plan-root" class="classroom-plan-root">
                <?php echo $plan_svg_markup; ?>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="p-3 bg-light rounded border border-light">
                <h6 class="fw-bold mb-3 text-uppercase text-muted" style="font-size: 0.75rem;">Selected Component</h6>
                <div class="mb-2">
                  <small class="text-muted d-block">Name</small>
                  <span id="zone-details-name" class="fw-medium">Select a zone</span>
                </div>
                <div class="mb-2">
                  <small class="text-muted d-block">Type</small>
                  <span id="zone-details-type" class="fw-medium">-</span>
                </div>
                <div class="mb-2">
                  <small class="text-muted d-block">Main Point</small>
                  <span id="zone-details-main-point" class="fw-medium">-</span>
                </div>
                <div class="mb-0">
                  <small class="text-muted d-block">Live Status</small>
                  <span id="zone-details-status" class="fw-bold badge badge-primary">-</span>
                </div>
              </div>
            </div>
          </div>
       <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-xxl-4">
    <div class="css-card h-100">
      <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h5 class="mb-0 fw-bold">Recent Tickets</h5>
        <a href="tickets.php" class="small text-decoration-none">View All <i class="bi bi-arrow-right"></i></a>
      </div>

      <?php if ($recent && $recent->num_rows): ?>
        <div class="table-wrapper">
          <table class="modern-table">
            <thead>
              <tr>
                <th>Title & Status</th>
                <th>Assigned To</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while($r = $recent->fetch_assoc()): 
                $badge_class = 'badge-primary';
                if($r['status'] === 'open') $badge_class = 'badge-open';
                if($r['status'] === 'in_progress') $badge_class = 'badge-inprogress';
                if($r['status'] === 'resolved' || $r['status'] === 'closed') $badge_class = 'badge-resolved';
              ?>
              <tr>
                <td>
                  <div class="fw-semibold text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($r['title']); ?>">
                    <?php echo htmlspecialchars($r['title']); ?>
                  </div>
                  <span class="badge <?php echo $badge_class; ?> mt-1"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $r['status']))); ?></span>
                </td>
                <td class="text-muted small">
                  <?php echo htmlspecialchars($r['assigned_name'] ?? 'Unassigned'); ?>
                </td>
                <td>
                   <form method="post" action="delete_ticket.php" class="d-inline" onsubmit="return confirm('Delete ticket #<?php echo $r['id']; ?>? This cannot be undone.');">
                     <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                     <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                     <input type="hidden" name="return_to" value="admin_dashboard.php">
                     <button type="submit" class="btn btn-saas btn-saas-danger btn-sm px-2 py-1"><i class="bi bi-trash"></i></button>
                   </form>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="text-center py-5 text-muted">
           <i class="bi bi-inbox fs-1"></i>
           <p class="mt-2 text-sm">No recent activity found.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($plan_svg_markup !== false): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const root = document.getElementById('classroom-plan-root');
  if (!root) {
    return;
  }

  const detailsName = document.getElementById('zone-details-name');
  const detailsType = document.getElementById('zone-details-type');
  const detailsMainPoint = document.getElementById('zone-details-main-point');
  const detailsStatus = document.getElementById('zone-details-status');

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
    if (!zoneElement) {
      return [];
    }

    const tag = (zoneElement.tagName || '').toLowerCase();
    if (fillableTags[tag] || tag === 'line') {
      return [zoneElement];
    }

    const descendants = zoneElement.querySelectorAll(shapeSelector);
    return Array.prototype.filter.call(descendants, function (node) {
      const nearestWithId = node.closest('[id]');
      return nearestWithId === zoneElement;
    });
  }

  function getZoneNodes(zoneElement) {
    const baseTargets = zoneTargets[zoneElement.id] || [zoneElement];
    if (baseTargets.indexOf(zoneElement) !== -1) {
      return baseTargets;
    }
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

  function selectZone(zoneElement, zoneMeta) {
    if (selectedZone) {
      setZoneSelected(selectedZone, false);
    }

    setZoneSelected(zoneElement, true);
    selectedZone = zoneElement;

    if (detailsName) detailsName.textContent = zoneMeta.name;
    if (detailsType) detailsType.textContent = zoneMeta.type;
    if (detailsMainPoint) detailsMainPoint.textContent = zoneMeta.mainPoint || '-';
    
    if (detailsStatus) {
       detailsStatus.textContent = zoneMeta.status;
       
       let stateMap = {
          'working': 'badge-resolved',
          'in_progress': 'badge-inprogress',
          'fault': 'badge-open'
       };
       detailsStatus.className = 'fw-bold badge ' + (stateMap[zoneMeta.state] || 'badge-primary');
    }
  }

  Object.keys(zoneConfig).forEach(function (zoneId) {
    const zoneElement = document.getElementById(zoneId);
    if (!zoneElement || !root.contains(zoneElement)) {
      return;
    }

    zoneTargets[zoneId] = prepareZone(zoneElement);
    if (zoneConfig[zoneId].trackStatus) {
      applyStateClass(zoneElement, zoneConfig[zoneId].state);
    }
    zoneElement.setAttribute('tabindex', '0');
    zoneElement.setAttribute('role', 'button');
    zoneElement.setAttribute('aria-label', zoneConfig[zoneId].name);

    zoneElement.addEventListener('click', function () {
      selectZone(zoneElement, zoneConfig[zoneId]);
    });

    zoneElement.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        selectZone(zoneElement, zoneConfig[zoneId]);
      }
    });
  });
});
</script>
<?php endif; ?>

<?php require 'partials/footer.php'; ?>
