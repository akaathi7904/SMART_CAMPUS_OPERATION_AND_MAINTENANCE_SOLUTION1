<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'designer') {
    header('Location: index.php');
    exit;
}

$mysqli = db();
$user_id = intval($_SESSION['user_id']);
$res = $mysqli->query("SELECT * FROM tickets WHERE assigned_role='designer' OR assigned_to={$user_id}");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    if ($posted_token === '' || !hash_equals($_SESSION['csrf_token'], $posted_token)) {
        $error_message = 'Invalid request token. Refresh and try again.';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));
        $posted_plan_id = blueprints_normalize_plan_id($_POST['plan_id'] ?? '');

        if ($action === 'upload_blueprint') {
            if (!isset($_FILES['blueprint_svg']) || !is_array($_FILES['blueprint_svg'])) {
                $error_message = 'Please choose an SVG file.';
            } else {
                $upload = $_FILES['blueprint_svg'];
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $error_message = 'Upload failed. Please try again.';
                } else {
                    $original_name = trim((string)($upload['name'] ?? ''));
                    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                    $tmp_name = (string)($upload['tmp_name'] ?? '');
                    $content = $tmp_name !== '' ? file_get_contents($tmp_name) : false;
                    if ($ext !== 'svg') {
                        $error_message = 'Only SVG files are supported.';
                    } elseif ($content === false || trim((string)$content) === '') {
                        $error_message = 'Could not read uploaded file.';
                    } elseif (stripos((string)$content, '<svg') === false) {
                        $error_message = 'Uploaded file is not a valid SVG.';
                    } else {
                        $content = blueprint_assign_ids_to_svg_components((string)$content);
                        $display_name = trim((string)($_POST['plan_name'] ?? ''));
                        $department_name = blueprints_normalize_department($_POST['plan_department'] ?? 'General');
                        if ($display_name === '') {
                            $display_name = $original_name !== '' ? $original_name : 'Classroom Plan';
                        }

                        $new_plan_id = blueprints_register_plan($display_name, $content, $_SESSION['name'] ?? 'designer', true, $department_name);
                        if ($new_plan_id === null) {
                            $error_message = 'Could not save blueprint file.';
                        } else {
                            header('Location: designer_dashboard.php?updated=svg&plan=' . urlencode($new_plan_id));
                            exit;
                        }
                    }
                }
            }
        } elseif ($action === 'set_active_plan') {
            if ($posted_plan_id === '' || !blueprints_set_active_plan($posted_plan_id)) {
                $error_message = 'Could not set active plan.';
            } else {
                header('Location: designer_dashboard.php?updated=active&plan=' . urlencode($posted_plan_id));
                exit;
            }
        } elseif ($action === 'delete_blueprint') {
            if ($posted_plan_id === '' || !blueprints_delete_plan($posted_plan_id)) {
                $error_message = 'Could not delete blueprint.';
            } else {
                header('Location: designer_dashboard.php?updated=deleted');
                exit;
            }
        } elseif ($action === 'save_components') {
            if ($posted_plan_id === '' || !blueprints_find_plan($posted_plan_id)) {
                $error_message = 'Selected plan was not found.';
            } else {
                $current_catalog = classroom_zone_catalog($posted_plan_id);
                $component_names = $_POST['component_name'] ?? [];
                $component_types = $_POST['component_type'] ?? [];
                $component_descriptions = $_POST['component_description'] ?? [];
                $component_custom_ids = $_POST['component_custom_id'] ?? [];
                $component_points = $_POST['component_main_point'] ?? [];
                $component_statuses = $_POST['component_status'] ?? [];
                $components = [];

                foreach ($current_catalog as $zone_id => $meta) {
                    $name = trim((string)($component_names[$zone_id] ?? ''));
                    $type = trim((string)($component_types[$zone_id] ?? ''));
                    $description = trim((string)($component_descriptions[$zone_id] ?? ''));
                    $component_custom_id = trim((string)($component_custom_ids[$zone_id] ?? ''));
                    $main_point = trim((string)($component_points[$zone_id] ?? ''));
                    $status = strtolower(trim((string)($component_statuses[$zone_id] ?? 'open')));
                    if (!classroom_is_valid_component_status($status)) {
                        $status = 'open';
                    }

                    $components[$zone_id] = [
                        'name' => $name !== '' ? $name : (string)$meta['name'],
                        'type' => $type !== '' ? $type : (string)$meta['type'],
                        'description' => $description,
                        'component_id' => $component_custom_id,
                        'main_point' => $main_point,
                        'status' => $status
                    ];
                }

                if (!blueprint_components_config_save($components, $_SESSION['name'] ?? 'designer', $posted_plan_id)) {
                    $error_message = 'Could not save component mappings.';
                } else {
                    header('Location: designer_dashboard.php?updated=components&plan=' . urlencode($posted_plan_id));
                    exit;
                }
            }
        }
    }
}

$plans = blueprints_list();
$plans_by_department = blueprints_group_by_department($plans);
$active_plan_id = blueprints_get_active_plan_id();
$selected_plan_id = blueprints_normalize_plan_id($_GET['plan'] ?? '');
if ($selected_plan_id === '' || !blueprints_find_plan($selected_plan_id)) {
    $selected_plan_id = $active_plan_id ?: (!empty($plans) ? $plans[0]['id'] : '');
}
$selected_plan = $selected_plan_id !== '' ? blueprints_find_plan($selected_plan_id) : null;

$plan_svg_markup = false;
$auto_fixed_ids = false;
if ($selected_plan) {
    $plan_svg_markup = blueprint_plan_markup($selected_plan_id);
    if (is_string($plan_svg_markup) && trim($plan_svg_markup) !== '') {
        if (empty(blueprint_extract_svg_ids_from_markup($plan_svg_markup))) {
            $patched = blueprint_assign_ids_to_svg_components($plan_svg_markup);
            if (is_string($patched) && $patched !== $plan_svg_markup && blueprint_plan_save_markup($selected_plan_id, $patched)) {
                $plan_svg_markup = $patched;
                $auto_fixed_ids = true;
            }
        }
    } else {
        $plan_svg_markup = false;
    }
}

$zone_catalog = $selected_plan ? classroom_zone_catalog($selected_plan_id) : [];
$zone_states = $selected_plan ? classroom_zone_states($mysqli, $selected_plan_id) : [];
$zone_latest_statuses = $selected_plan ? classroom_zone_latest_ticket_statuses($mysqli, $selected_plan_id) : [];
$zone_config = [];
foreach ($zone_catalog as $zone_id => $meta) {
    $state = $zone_states[$zone_id] ?? 'working';
    $ticket_status = $zone_latest_statuses[$zone_id] ?? null;
    $manual_status = strtolower(trim((string)($meta['status'] ?? 'open')));
    if (!classroom_is_valid_component_status($manual_status)) {
        $manual_status = 'open';
    }
    $effective_status = $ticket_status ?: $manual_status;
    $zone_config[$zone_id] = [
        'id' => $zone_id,
        'name' => (string)($meta['name'] ?? $zone_id),
        'type' => (string)($meta['type'] ?? 'Component'),
        'description' => (string)($meta['description'] ?? ''),
        'componentId' => (string)($meta['component_id'] ?? ''),
        'mainPoint' => (string)($meta['main_point'] ?? ''),
        'status' => $effective_status,
        'state' => $state,
        'statusLabel' => classroom_ticket_status_label($effective_status, $state),
        'trackStatus' => classroom_is_status_component($zone_id, $meta)
    ];
}

$zone_config_json = json_encode($zone_config, JSON_UNESCAPED_SLASHES);
$plans_json = json_encode($plans, JSON_UNESCAPED_SLASHES);
$designer_js_path = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'designer_dashboard.js';
$designer_js_version = is_readable($designer_js_path) ? (string)filemtime($designer_js_path) : (string)time();
$page_title = 'Blueprint Designer';
require 'partials/header.php';
?>

<!-- Action Messages -->
<?php if (isset($_GET['updated']) && $_GET['updated'] === 'svg'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4">Blueprint uploaded successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['updated']) && $_GET['updated'] === 'deleted'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4">Blueprint deleted successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['updated']) && $_GET['updated'] === 'active'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4">Active plan updated successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['updated']) && $_GET['updated'] === 'components'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4">Component details saved successfully.</div>
<?php endif; ?>
<?php if ($auto_fixed_ids): ?>
  <div class="alert alert-info shadow-sm border-0 mb-4">Missing component IDs were auto-generated for this blueprint to enable click assignment.</div>
<?php endif; ?>
<?php if ($error_message !== ''): ?>
  <div class="alert alert-danger shadow-sm border-0 mb-4"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<div class="row g-4">
  <!-- Left Column: Upload & Manage -->
  <div class="col-12 col-xxl-4">
    <div class="css-card mb-4 border-primary border-top border-3">
      <h5 class="mb-3 fw-bold"><i class="bi bi-cloud-arrow-up text-primary me-2"></i> Upload New Blueprint</h5>
      <form method="post" enctype="multipart/form-data" id="upload-blueprint-form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="action" value="upload_blueprint">
        
        <div class="mb-3">
          <label for="plan-name-input" class="form-label">Blueprint Name</label>
          <input type="text" id="plan-name-input" name="plan_name" class="form-control" placeholder="e.g. Lab 404 Layout">
        </div>
        <div class="mb-3">
          <label for="plan-department-input" class="form-label">Department</label>
          <input type="text" id="plan-department-input" name="plan_department" class="form-control" placeholder="e.g. Computer Science" value="General">
        </div>
        
        <div id="svg-drop-zone" class="p-4 mb-3 text-center border rounded bg-light" style="border: 2px dashed var(--border-color) !important;">
          <i class="bi bi-filetype-svg display-4 text-muted mb-2"></i>
          <div class="fw-semibold text-muted">Drag & drop SVG here</div>
          <div class="small text-muted mb-3">or click to browse</div>
          <input type="file" id="blueprint-svg-input" name="blueprint_svg" class="form-control" accept=".svg,image/svg+xml" required>
        </div>
        
        <button type="submit" class="btn btn-saas btn-saas-primary w-100">Upload Plan</button>
      </form>
    </div>

    <!-- Assigned Tasks (Moved Up for better UX) -->
    <div class="css-card mb-4">
        <h5 class="mb-3 fw-bold">My Assigned Tickets</h5>
        <?php if($res->num_rows > 0): ?>
          <div class="list-group list-group-flush border-top border-bottom">
            <?php while($t = $res->fetch_assoc()): ?>
              <a href="update_ticket.php?id=<?php echo $t['id']; ?>" class="list-group-item list-group-item-action py-3 px-0 border-0 border-bottom">
                <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                  <h6 class="mb-0 fw-bold text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($t['title']); ?></h6>
                  <span class="badge badge-<?php echo strtolower($t['status']) == 'open' ? 'open' : (strtolower($t['status'])=='in_progress'?'inprogress':'resolved'); ?> align-self-start">
                     <?php echo htmlspecialchars($t['status']); ?>
                  </span>
                </div>
                <small class="text-muted d-block">Ticket #<?php echo $t['id']; ?> <i class="bi bi-arrow-right ms-1"></i> Update Status</small>
              </a>
            <?php endwhile; ?>
          </div>
        <?php else: ?>
          <p class="text-muted small mb-0"><i class="bi bi-check-circle text-success me-2"></i> You have no assigned tickets right now.</p>
        <?php endif; ?>
    </div>
  </div>

  <!-- Right Column: Interactive Editor -->
  <div class="col-12 col-xxl-8">
    
    <!-- Blueprint Selector Ribbon -->
    <div class="css-card mb-4 py-3">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
         <h5 class="mb-0 fw-bold">Active Blueprint Editor</h5>
         
         <?php if (!empty($plans)): ?>
            <div class="dropdown">
              <button class="btn btn-saas btn-saas-outline dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-map me-2"></i> Switch Plan
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 280px; max-height: 400px; overflow-y: auto;">
                  <?php foreach ($plans_by_department as $department_name => $department_plans): ?>
                    <li><h6 class="dropdown-header text-uppercase text-primary fw-bold mt-2"><?php echo htmlspecialchars($department_name); ?></h6></li>
                    <?php foreach ($department_plans as $plan): ?>
                      <?php $p_id = $plan['id']; ?>
                      <li>
                        <a class="dropdown-item d-flex justify-content-between align-items-center py-2 rounded <?php echo ($selected_plan_id === $p_id) ? 'active bg-light text-primary fw-bold' : ''; ?>" 
                           href="designer_dashboard.php?plan=<?php echo urlencode($p_id); ?>">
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
    </div>

    <!-- The Interactive Editor -->
    <div class="css-card">
      <?php if (!$selected_plan): ?>
        <div class="text-center py-5 text-muted">
          <i class="bi bi-x-diamond display-4 text-light"></i>
          <p class="mt-3">No blueprint selected. Upload a new SVG plan to begin mapping.</p>
        </div>
      <?php elseif ($plan_svg_markup === false): ?>
        <div class="alert alert-warning mb-0">Could not load selected blueprint SVG. Ensure it is a valid SVG document.</div>
      <?php else: ?>
        
        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
           <div>
              <h5 class="mb-1 text-primary fw-bold"><?php echo htmlspecialchars($selected_plan['name']); ?></h5>
              <div class="d-flex align-items-center gap-2">
                 <span class="badge bg-light text-dark border"><i class="bi bi-building me-1"></i> <?php echo htmlspecialchars($selected_plan['department'] ?? 'General'); ?></span>
                 <?php if($active_plan_id === $selected_plan_id): ?>
                    <span class="badge badge-resolved"><i class="bi bi-broadcast me-1"></i> Live</span>
                 <?php else: ?>
                    <form method="post" class="d-inline m-0">
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                      <input type="hidden" name="action" value="set_active_plan">
                      <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($selected_plan_id); ?>">
                      <button type="submit" class="btn btn-sm btn-link text-decoration-none p-0">Make Live</button>
                    </form>
                 <?php endif; ?>
              </div>
           </div>
           
           <form method="post" class="d-inline" onsubmit="return confirm('Delete this blueprint and all mapped components entirely?');">
             <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
             <input type="hidden" name="action" value="delete_blueprint">
             <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($selected_plan_id); ?>">
             <button type="submit" class="btn btn-saas btn-saas-danger btn-sm"><i class="bi bi-trash me-1"></i> Delete</button>
           </form>
        </div>

        <form method="post" id="designer-component-form">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
          <input type="hidden" name="action" value="save_components">
          <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($selected_plan_id); ?>">
          
          <?php foreach ($zone_config as $zone_id => $meta): ?>
            <!-- Hidden inputs mapped by JS -->
            <input type="hidden" name="component_name[<?php echo htmlspecialchars($zone_id); ?>]" id="map-name-<?php echo htmlspecialchars($zone_id); ?>" value="<?php echo htmlspecialchars($meta['name']); ?>">
            <input type="hidden" name="component_type[<?php echo htmlspecialchars($zone_id); ?>]" id="map-type-<?php echo htmlspecialchars($zone_id); ?>" value="<?php echo htmlspecialchars($meta['type']); ?>">
            <input type="hidden" name="component_description[<?php echo htmlspecialchars($zone_id); ?>]" id="map-description-<?php echo htmlspecialchars($zone_id); ?>" value="<?php echo htmlspecialchars($meta['description']); ?>">
            <input type="hidden" name="component_custom_id[<?php echo htmlspecialchars($zone_id); ?>]" id="map-custom-id-<?php echo htmlspecialchars($zone_id); ?>" value="<?php echo htmlspecialchars($meta['componentId']); ?>">
            <input type="hidden" name="component_status[<?php echo htmlspecialchars($zone_id); ?>]" id="map-status-<?php echo htmlspecialchars($zone_id); ?>" value="<?php echo htmlspecialchars($meta['status']); ?>">
            <input type="hidden" name="component_main_point[<?php echo htmlspecialchars($zone_id); ?>]" id="map-point-<?php echo htmlspecialchars($zone_id); ?>" value="<?php echo htmlspecialchars($meta['mainPoint']); ?>">
          <?php endforeach; ?>

          <div class="row g-4 align-items-start">
            <div class="col-12 col-xl-7">
              <div id="designer-map-root" class="classroom-plan-root mb-2"><?php echo $plan_svg_markup; ?></div>
              <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i> Interactive SVG: Click any element in the blueprint to map and label its attributes.</p>
            </div>
            
            <div class="col-12 col-xl-5">
              <div class="p-3 bg-light rounded border border-light mb-3">
                <h6 class="fw-bold mb-3 text-uppercase text-muted" style="font-size: 0.75rem;"><i class="bi bi-pencil-square me-1"></i> Component Properties</h6>
                <div class="mb-2"><small class="text-muted d-block">SVG ID</small><span id="designer-selected-id" class="fw-medium">Select an element</span></div>
                
                <div class="row g-2 mb-2">
                  <div class="col-6">
                    <label class="form-label small text-muted mb-1">Display Name</label>
                    <input type="text" id="designer-edit-name" class="form-control form-control-sm" disabled>
                  </div>
                  <div class="col-6">
                    <label class="form-label small text-muted mb-1">Hardware Type</label>
                    <input type="text" id="designer-edit-type" class="form-control form-control-sm" disabled>
                  </div>
                </div>
                
                <div class="row g-2 mb-2">
                  <div class="col-6">
                    <label class="form-label small text-muted mb-1">Custom Asset ID</label>
                    <input type="text" id="designer-edit-component-id" class="form-control form-control-sm" disabled>
                  </div>
                  <div class="col-6">
                    <label class="form-label small text-muted mb-1">Main Point / Relay</label>
                    <input type="text" id="designer-edit-point" class="form-control form-control-sm" disabled>
                  </div>
                </div>

                <div class="mb-2">
                  <label class="form-label small text-muted mb-1">Description</label>
                  <textarea id="designer-edit-description" class="form-control form-control-sm" rows="2" disabled></textarea>
                </div>
                
                <div class="mb-3">
                  <label class="form-label small text-muted mb-1">Default Status</label>
                  <select id="designer-edit-status" class="form-select form-select-sm" disabled>
                    <option value="open">Open (Green)</option>
                    <option value="resolved">Resolved (Green)</option>
                    <option value="in_progress">In Progress (Yellow)</option>
                    <option value="closed">Closed (Red)</option>
                    <option value="fault">Fault (Red)</option>
                  </select>
                </div>

                <div class="d-flex gap-2">
                  <button type="button" id="designer-apply-btn" class="btn btn-saas btn-saas-outline btn-sm flex-grow-1" disabled><i class="bi bi-check2"></i> Apply locally</button>
                  <button type="submit" class="btn btn-saas btn-saas-primary btn-sm flex-grow-1"><i class="bi bi-cloud-arrow-up"></i> Save to DB</button>
                </div>
              </div>
              
              <!-- Component Data Table / List -->
              <div class="border rounded">
                 <div class="bg-light p-2 border-bottom fw-semibold small text-muted d-flex justify-content-between align-items-center">
                    <span>Mapped Elements</span>
                    <input type="text" id="designer-component-search" class="form-control form-control-sm bg-white" style="width: 150px; padding: 2px 8px; border-radius: 999px;" placeholder="Search..." autocomplete="off">
                 </div>
                 <div id="designer-component-list" class="list-group list-group-flush" style="max-height: 250px; overflow-y: auto;">
                    <!-- Populated by JS -->
                 </div>
              </div>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
window.designerDashboardConfig = {
  zoneCatalog: <?php echo $zone_config_json ?: '{}'; ?>,
  plans: <?php echo $plans_json ?: '[]'; ?>,
  selectedPlanId: <?php echo json_encode($selected_plan_id); ?>
};
</script>
<script src="assets/js/designer_dashboard.js?v=<?php echo htmlspecialchars($designer_js_version); ?>"></script>

<?php require 'partials/footer.php'; ?>
