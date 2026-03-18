<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') { header('Location: index.php'); exit; }

$user_id = intval($_SESSION['user_id']);
$mysqli = db();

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
$plan_svg_markup = blueprint_plan_markup($active_plan_id);
if (!is_string($plan_svg_markup) || trim($plan_svg_markup) === '') {
    $plan_svg_markup = false;
}

$zone_map = classroom_zone_catalog($active_plan_id);
$zone_states = classroom_zone_states($mysqli, $active_plan_id);
$zone_latest_statuses = classroom_zone_latest_ticket_statuses($mysqli, $active_plan_id);
$zone_config = [];
foreach ($zone_map as $zone_id => $meta) {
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

$report_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_component_id'])) {
    $component_id = trim($_POST['report_component_id']);
    $fault_description = trim($_POST['report_description'] ?? '');

    if (!isset($zone_map[$component_id]) || !classroom_is_status_component($component_id, $zone_map[$component_id])) {
        $report_error = 'Please select a valid classroom component from the plan.';
    } elseif ($fault_description === '') {
        $report_error = 'Please enter a fault description.';
    } else {
        $component_name = $zone_map[$component_id]['name'];
        $component_type = $zone_map[$component_id]['type'];
        $title = 'Fault Report: ' . $component_name;
        $plan_line = $active_plan_id !== '' ? "Plan ID: {$active_plan_id}\n" : '';
        $description = "{$plan_line}Component ID: {$component_id}\nComponent: {$component_name}\nType: {$component_type}\nReported via classroom plan.\n\nFault Description:\n{$fault_description}";
        $assigned_role = 'technician';

        $status = 'open';
        $ins = $mysqli->prepare('INSERT INTO tickets (student_id,title,description,assigned_role,status) VALUES (?,?,?,?,?)');
        $ins->bind_param('issss', $user_id, $title, $description, $assigned_role, $status);
        $ins->execute();

        $redirect_url = 'student_dashboard.php?reported=1';
        if ($active_plan_id !== '') {
            $redirect_url .= '&plan=' . urlencode($active_plan_id);
        }
        header('Location: ' . $redirect_url);
        exit;
    }
}

$res = $mysqli->prepare('SELECT id,title,status,created_at FROM tickets WHERE student_id=? ORDER BY created_at DESC');
$res->bind_param('i', $user_id); $res->execute(); $tickets = $res->get_result();
$page_title = 'Student Dashboard';
require 'partials/header.php';
?>

<!-- Action Messages -->
<?php if (isset($_GET['reported']) && $_GET['reported'] === '1'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4"><i class="bi bi-check-circle me-1"></i> Fault report submitted successfully. An Admin or Technician will review it shortly.</div>
<?php endif; ?>
<?php if ($report_error !== ''): ?>
  <div class="alert alert-danger shadow-sm border-0 mb-4"><i class="bi bi-exclamation-triangle me-1"></i> <?php echo htmlspecialchars($report_error); ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-xl-8">
    <div class="css-card mb-4 border-top border-primary border-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Report Infrastructural Issue</h5>
        <?php if (!empty($plans_by_department)): ?>
           <div class="dropdown">
             <button class="btn btn-saas btn-saas-outline dropdown-toggle btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
               <i class="bi bi-geo-alt me-1"></i> Change Location
             </button>
             <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 250px; max-height: 400px; overflow-y: auto;">
                 <?php foreach ($plans_by_department as $department_name => $department_plans): ?>
                   <li><h6 class="dropdown-header text-uppercase text-primary fw-bold mt-2"><?php echo htmlspecialchars($department_name); ?></h6></li>
                   <?php foreach ($department_plans as $plan): ?>
                     <?php $p_id = $plan['id']; ?>
                     <li>
                       <a class="dropdown-item d-flex justify-content-between align-items-center py-2 rounded <?php echo ($selected_plan_id === $p_id) ? 'active bg-light text-primary fw-bold' : ''; ?>" 
                          href="student_dashboard.php?plan=<?php echo urlencode($p_id); ?>">
                          <?php echo htmlspecialchars($plan['name']); ?>
                       </a>
                     </li>
                   <?php endforeach; ?>
                 <?php endforeach; ?>
             </ul>
           </div>
        <?php endif; ?>
      </div>

      <?php if ($active_plan_name !== ''): ?>
        <p class="text-muted small mb-3">
          Click on any equipment inside the <strong><?php echo htmlspecialchars($active_plan_name); ?></strong> (<?php echo htmlspecialchars($active_plan_department !== '' ? $active_plan_department : 'General'); ?>) blueprint to report a fault.
        </p>
      <?php endif; ?>
      
      <?php if ($plan_svg_markup === false): ?>
        <div class="text-center py-5 bg-light rounded border">
           <i class="bi bi-map display-4 text-muted"></i>
           <p class="mt-3 text-muted">Classroom blueprint map unavailable.</p>
        </div>
      <?php else: ?>
        <div id="student-classroom-plan-root" class="classroom-plan-root mb-2">
          <?php echo $plan_svg_markup; ?>
        </div>
        
        <div class="d-flex flex-wrap gap-2 text-sm mt-3">
           <span class="badge badge-resolved px-3 border border-success"><i class="bi bi-circle-fill text-success me-1"></i> Working</span>
           <span class="badge badge-inprogress px-3 border border-warning"><i class="bi bi-circle-fill text-warning me-1"></i> Under Repair</span>
           <span class="badge badge-open px-3 border border-danger"><i class="bi bi-circle-fill text-danger me-1"></i> Faulty</span>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-xl-4">
    <div class="css-card mb-4 bg-light border-0">
      <h6 class="fw-bold mb-3 text-uppercase text-muted" style="font-size: 0.75rem;"><i class="bi bi-exclamation-square me-1"></i> Submit Report</h6>

      <div class="bg-white p-3 rounded border mb-3">
         <div class="mb-2"><small class="text-muted d-block">Selected Hardware</small><span id="student-zone-details-name" class="fw-medium text-primary">Click on map</span></div>
         <div class="mb-2"><small class="text-muted d-block">Equipment Type</small><span id="student-zone-details-type" class="text-muted">-</span></div>
         <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
            <small class="text-muted">Current System Status:</small>
            <span id="student-zone-details-status" class="fw-bold fs-6">-</span>
         </div>
      </div>
      
      <form method="post" id="plan-fault-form">
        <input type="hidden" name="current_plan_id" value="<?php echo htmlspecialchars($active_plan_id); ?>">
        <input type="hidden" name="report_component_id" id="report-component-id" value="">
        <input type="hidden" id="report-component-name" value="">
        
        <div class="mb-3">
          <label for="report-description" class="form-label text-muted fw-bold">Describe the issue</label>
          <textarea id="report-description" name="report_description" class="form-control" rows="4" placeholder="What exactly is wrong with this equipment?" required></textarea>
        </div>
        <button type="submit" id="report-submit-btn" class="btn btn-saas btn-saas-danger w-100 fw-bold" disabled>
           <i class="bi bi-send me-1"></i> Send Fault Report
        </button>
      </form>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12">
    <div class="css-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
         <h5 class="fw-bold mb-0">My Past Reports</h5>
         <a href="create_ticket.php" class="btn btn-sm btn-saas btn-saas-outline"><i class="bi bi-plus-lg"></i> Manual Ticket</a>
      </div>
      
      <?php if($tickets->num_rows > 0): ?>
        <div class="table-wrapper">
          <table class="modern-table">
            <thead>
               <tr>
                  <th>Report Title</th>
                  <th>Current Status</th>
                  <th>Submitted Date</th>
               </tr>
            </thead>
            <tbody>
              <?php while($t = $tickets->fetch_assoc()): 
                $badge_class = 'badge-primary';
                if($t['status'] === 'open') $badge_class = 'badge-open';
                if($t['status'] === 'in_progress') $badge_class = 'badge-inprogress';
                if($t['status'] === 'resolved' || $t['status'] === 'closed') $badge_class = 'badge-resolved';
              ?>
              <tr>
                <td class="fw-semibold text-truncate" style="max-width: 300px;"><?php echo htmlspecialchars($t['title']); ?></td>
                <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $t['status']))); ?></span></td>
                <td class="text-muted small"><?php echo date('M d, Y h:i A', strtotime($t['created_at'])); ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
         <div class="text-center py-5 text-muted">
            <i class="bi bi-clipboard-x display-4 text-light"></i>
            <p class="mt-3">You haven't submitted any fault reports yet.</p>
         </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($plan_svg_markup !== false): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const root = document.getElementById('student-classroom-plan-root');
  if (!root) { return; }

  const detailsName = document.getElementById('student-zone-details-name');
  const detailsType = document.getElementById('student-zone-details-type');
  const detailsStatus = document.getElementById('student-zone-details-status');
  const reportComponentId = document.getElementById('report-component-id');
  const reportSubmitBtn = document.getElementById('report-submit-btn');

  const zoneConfig = <?php echo $zone_config_json ?: '{}'; ?>;
  const shapeSelector = 'rect,path,polygon,polyline,circle,ellipse,line';
  const fillableTags = {
    rect: true, path: true, polygon: true, polyline: true, circle: true, ellipse: true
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
    
    if (detailsStatus) {
       detailsStatus.textContent = zoneMeta.status;
       let stateMap = { 'working': 'text-success', 'in_progress': 'text-warning', 'fault': 'text-danger' };
       detailsStatus.className = 'fw-bold fs-6 ' + (stateMap[zoneMeta.state] || 'text-primary');
    }

    if (reportComponentId) reportComponentId.value = zoneMeta.trackStatus ? zoneId : '';
    if (reportSubmitBtn) reportSubmitBtn.disabled = !zoneMeta.trackStatus;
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
