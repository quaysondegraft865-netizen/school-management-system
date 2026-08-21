<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$tab = $_GET['tab'] ?? 'transports';
$transports = [];
$routes = [];
$vehicles = [];
$assignments = [];

$stmt = $pdo->query('SELECT * FROM transport ORDER BY name ASC');
$transports = $stmt->fetchAll();

$stmt = $pdo->query('SELECT * FROM transport_route ORDER BY name ASC');
$routes = $stmt->fetchAll();

$stmt = $pdo->query('SELECT * FROM vehicle ORDER BY name ASC');
$vehicles = $stmt->fetchAll();

$stmt = $pdo->query('SELECT st.*, s.name AS student_name, s.admission_no, t.name AS transport_name, tr.name AS route_name FROM student_transport st JOIN students s ON s.id = st.student_id LEFT JOIN transport t ON t.transport_id = st.transport_id LEFT JOIN transport_route tr ON tr.transport_route_id = st.route_id ORDER BY st.created_at DESC');
$assignments = $stmt->fetchAll();

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_transport' || $action === 'edit_transport') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $routeId = (int) ($_POST['transport_route_id'] ?? 0);
        $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
        $fare = trim((string) ($_POST['route_fare'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || $routeId <= 0 || $vehicleId <= 0) {
            $error = 'Name, route, and vehicle are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE transport SET name = :name, transport_route_id = :route_id, vehicle_id = :vehicle_id, route_fare = :fare, description = :description WHERE transport_id = :id');
                $stmt->execute([
                    'name' => $name,
                    'route_id' => $routeId,
                    'vehicle_id' => $vehicleId,
                    'fare' => $fare,
                    'description' => $description,
                    'id' => $id,
                ]);
                flash('success', 'Transport updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO transport (name, transport_route_id, vehicle_id, route_fare, description) VALUES (:name, :route_id, :vehicle_id, :fare, :description)');
                $stmt->execute([
                    'name' => $name,
                    'route_id' => $routeId,
                    'vehicle_id' => $vehicleId,
                    'fare' => $fare,
                    'description' => $description,
                ]);
                flash('success', 'Transport created.');
            }
            redirect('transport.php?tab=' . $tab);
        }
    }

    if ($action === 'add_route' || $action === 'edit_route') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '') {
            $error = 'Route name is required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE transport_route SET name = :name, description = :description WHERE transport_route_id = :id');
                $stmt->execute(['name' => $name, 'description' => $description, 'id' => $id]);
                flash('success', 'Route updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO transport_route (name, description) VALUES (:name, :description)');
                $stmt->execute(['name' => $name, 'description' => $description]);
                flash('success', 'Route created.');
            }
            redirect('transport.php?tab=' . $tab);
        }
    }

    if ($action === 'add_vehicle' || $action === 'edit_vehicle') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $vehicleNumber = trim((string) ($_POST['vehicle_number'] ?? ''));
        $vehicleModel = trim((string) ($_POST['vehicle_model'] ?? ''));
        $driverName = trim((string) ($_POST['driver_name'] ?? ''));
        $driverContact = trim((string) ($_POST['driver_contact'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'active'));

        if ($name === '' || $vehicleNumber === '') {
            $error = 'Vehicle name and number are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE vehicle SET name = :name, vehicle_number = :vehicle_number, vehicle_model = :vehicle_model, driver_name = :driver_name, driver_contact = :driver_contact, status = :status WHERE vehicle_id = :id');
                $stmt->execute([
                    'name' => $name,
                    'vehicle_number' => $vehicleNumber,
                    'vehicle_model' => $vehicleModel,
                    'driver_name' => $driverName,
                    'driver_contact' => $driverContact,
                    'status' => $status,
                    'id' => $id,
                ]);
                flash('success', 'Vehicle updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO vehicle (name, vehicle_number, vehicle_model, driver_name, driver_contact, status) VALUES (:name, :vehicle_number, :vehicle_model, :driver_name, :driver_contact, :status)');
                $stmt->execute([
                    'name' => $name,
                    'vehicle_number' => $vehicleNumber,
                    'vehicle_model' => $vehicleModel,
                    'driver_name' => $driverName,
                    'driver_contact' => $driverContact,
                    'status' => $status,
                ]);
                flash('success', 'Vehicle created.');
            }
            redirect('transport.php?tab=' . $tab);
        }
    }

    if ($action === 'assign_transport') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $transportId = (int) ($_POST['transport_id'] ?? 0);
        $routeId = !empty($_POST['route_id']) ? (int) $_POST['route_id'] : null;
        $pickup = trim((string) ($_POST['pickup_point'] ?? ''));
        $dropoff = trim((string) ($_POST['dropoff_point'] ?? ''));
        $fee = (float) ($_POST['fee_amount'] ?? 0);
        $year = trim((string) ($_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1)));

        if ($studentId <= 0 || $transportId <= 0) {
            $error = 'Student and transport are required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO student_transport (student_id, transport_id, route_id, pickup_point, dropoff_point, fee_amount, academic_year) VALUES (:student_id, :transport_id, :route_id, :pickup, :dropoff, :fee, :year)');
            $stmt->execute([
                'student_id' => $studentId,
                'transport_id' => $transportId,
                'route_id' => $routeId,
                'pickup' => $pickup,
                'dropoff' => $dropoff,
                'fee' => $fee,
                'year' => $year,
            ]);
            flash('success', 'Transport assigned.');
            redirect('transport.php?tab=' . $tab);
        }
    }

    if ($action === 'delete') {
        $type = (string) ($_POST['type'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if ($type === 'transport') {
            $stmt = $pdo->prepare('DELETE FROM transport WHERE transport_id = :id');
            $stmt->execute(['id' => $id]);
            flash('success', 'Transport deleted.');
        } elseif ($type === 'route') {
            $stmt = $pdo->prepare('DELETE FROM transport_route WHERE transport_route_id = :id');
            $stmt->execute(['id' => $id]);
            flash('success', 'Route deleted.');
        } elseif ($type === 'vehicle') {
            $stmt = $pdo->prepare('DELETE FROM vehicle WHERE vehicle_id = :id');
            $stmt->execute(['id' => $id]);
            flash('success', 'Vehicle deleted.');
        } elseif ($type === 'assignment') {
            $stmt = $pdo->prepare('DELETE FROM student_transport WHERE id = :id');
            $stmt->execute(['id' => $id]);
            flash('success', 'Assignment removed.');
        }
        redirect('transport.php?tab=' . $tab);
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-bus"></i> Fees & Transport</h1>
</div>

<div class="card">
    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px;">
        <a href="?tab=transports" class="button <?= $tab === 'transports' ? '' : 'secondary' ?>">Transports</a>
        <a href="?tab=routes" class="button <?= $tab === 'routes' ? '' : 'secondary' ?>">Routes</a>
        <a href="?tab=vehicles" class="button <?= $tab === 'vehicles' ? '' : 'secondary' ?>">Vehicles</a>
        <a href="?tab=assignments" class="button <?= $tab === 'assignments' ? '' : 'secondary' ?>">Assignments</a>
    </div>

    <?php if ($tab === 'transports'): ?>
        <button type="button" class="button secondary" onclick="document.getElementById('transportModal').style.display='flex';" style="margin-bottom: 16px;"><i class="fa-solid fa-plus"></i> Add Transport</button>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Route</th>
                        <th>Vehicle</th>
                        <th>Fare</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transports as $t):
                        $route = $pdo->prepare('SELECT name FROM transport_route WHERE transport_route_id = :id');
                        $route->execute(['id' => $t['transport_route_id']]);
                        $routeName = $route->fetchColumn() ?: '-';
                        $vehicle = $pdo->prepare('SELECT name FROM vehicle WHERE vehicle_id = :id');
                        $vehicle->execute(['id' => $t['vehicle_id']]);
                        $vehicleName = $vehicle->fetchColumn() ?: '-';
                    ?>
                        <tr>
                            <td><strong><?= e($t['name']) ?></strong></td>
                            <td><?= e($routeName) ?></td>
                            <td><?= e($vehicleName) ?></td>
                            <td><?= e($t['route_fare']) ?></td>
                            <td><?= e($t['description']) ?></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="type" value="transport">
                                    <input type="hidden" name="id" value="<?= e($t['transport_id']) ?>">
                                    <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete?');"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($tab === 'routes'): ?>
        <button type="button" class="button secondary" onclick="document.getElementById('routeModal').style.display='flex';" style="margin-bottom: 16px;"><i class="fa-solid fa-plus"></i> Add Route</button>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($routes as $r): ?>
                        <tr>
                            <td><strong><?= e($r['name']) ?></strong></td>
                            <td><?= e($r['description']) ?></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="type" value="route">
                                    <input type="hidden" name="id" value="<?= e($r['transport_route_id']) ?>">
                                    <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete?');"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($tab === 'vehicles'): ?>
        <button type="button" class="button secondary" onclick="document.getElementById('vehicleModal').style.display='flex';" style="margin-bottom: 16px;"><i class="fa-solid fa-plus"></i> Add Vehicle</button>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Vehicle Number</th>
                        <th>Model</th>
                        <th>Driver</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicles as $v): ?>
                        <tr>
                            <td><strong><?= e($v['name']) ?></strong></td>
                            <td><?= e($v['vehicle_number']) ?></td>
                            <td><?= e($v['vehicle_model']) ?></td>
                            <td><?= e($v['driver_name']) ?></td>
                            <td><?= e($v['driver_contact']) ?></td>
                            <td><span class="badge badge-<?= $v['status'] === 'active' ? 'success' : 'warning' ?>"><?= e(ucfirst($v['status'])) ?></span></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="type" value="vehicle">
                                    <input type="hidden" name="id" value="<?= e($v['vehicle_id']) ?>">
                                    <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete?');"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <button type="button" class="button secondary" onclick="document.getElementById('assignModal').style.display='flex';" style="margin-bottom: 16px;"><i class="fa-solid fa-plus"></i> Assign Transport</button>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Admission No</th>
                        <th>Transport</th>
                        <th>Route</th>
                        <th>Pickup</th>
                        <th>Dropoff</th>
                        <th>Fee</th>
                        <th>Year</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignments)): ?>
                        <tr><td colspan="9" class="muted">No transport assignments yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assignments as $a): ?>
                            <tr>
                                <td><?= e($a['student_name']) ?></td>
                                <td><?= e($a['admission_no']) ?></td>
                                <td><?= e($a['transport_name'] ?? '-') ?></td>
                                <td><?= e($a['route_name'] ?? '-') ?></td>
                                <td><?= e($a['pickup_point'] ?? '-') ?></td>
                                <td><?= e($a['dropoff_point'] ?? '-') ?></td>
                                <td><?= e($a['fee_amount'] ?? '-') ?></td>
                                <td><?= e($a['academic_year']) ?></td>
                                <td>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="type" value="assignment">
                                        <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                                        <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Remove assignment?');"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($tab === 'transports'): ?>
<div id="transportModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; position: relative;">
        <button type="button" onclick="this.closest('#transportModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Add Transport</h2>
        <form method="post">
            <input type="hidden" name="action" value="add_transport">
            <div class="form-grid">
                <label>
                    Name
                    <input type="text" name="name" required>
                </label>
                <label>
                    Route
                    <select name="transport_route_id" required>
                        <option value="">Select Route</option>
                        <?php foreach ($routes as $r): ?>
                            <option value="<?= e($r['transport_route_id']) ?>"><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Vehicle
                    <select name="vehicle_id" required>
                        <option value="">Select Vehicle</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= e($v['vehicle_id']) ?>"><?= e($v['name']) ?> (<?= e($v['vehicle_number']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Route Fare
                    <input type="text" name="route_fare" placeholder="e.g. GHS 50/month">
                </label>
                <label style="grid-column: 1 / -1;">
                    Description
                    <textarea name="description" rows="2"></textarea>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save</button>
        </form>
    </div>
</div>
<?php elseif ($tab === 'routes'): ?>
<div id="routeModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; position: relative;">
        <button type="button" onclick="this.closest('#routeModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Add Route</h2>
        <form method="post">
            <input type="hidden" name="action" value="add_route">
            <div class="form-grid">
                <label>
                    Route Name
                    <input type="text" name="name" required>
                </label>
                <label style="grid-column: 1 / -1;">
                    Description
                    <textarea name="description" rows="2"></textarea>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save</button>
        </form>
    </div>
</div>
<?php elseif ($tab === 'vehicles'): ?>
<div id="vehicleModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; position: relative;">
        <button type="button" onclick="this.closest('#vehicleModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Add Vehicle</h2>
        <form method="post">
            <input type="hidden" name="action" value="add_vehicle">
            <div class="form-grid">
                <label>
                    Vehicle Name
                    <input type="text" name="name" required>
                </label>
                <label>
                    Vehicle Number
                    <input type="text" name="vehicle_number" required>
                </label>
                <label>
                    Model
                    <input type="text" name="vehicle_model">
                </label>
                <label>
                    Driver Name
                    <input type="text" name="driver_name">
                </label>
                <label>
                    Driver Contact
                    <input type="text" name="driver_contact">
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save</button>
        </form>
    </div>
</div>
<?php else: ?>
<div id="assignModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; position: relative;">
        <button type="button" onclick="this.closest('#assignModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Assign Transport to Student</h2>
        <form method="post">
            <input type="hidden" name="action" value="assign_transport">
            <div class="form-grid">
                <label>
                    Student
                    <select name="student_id" required>
                        <option value="">Select Student</option>
                        <?php
                        $stmt = $pdo->query('SELECT id, name, admission_no FROM students ORDER BY name ASC');
                        foreach ($stmt->fetchAll() as $s):
                        ?>
                            <option value="<?= e($s['id']) ?>"><?= e($s['name']) ?> (<?= e($s['admission_no']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Transport
                    <select name="transport_id" required>
                        <option value="">Select Transport</option>
                        <?php foreach ($transports as $t): ?>
                            <option value="<?= e($t['transport_id']) ?>"><?= e($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Route
                    <select name="route_id">
                        <option value="">None</option>
                        <?php foreach ($routes as $r): ?>
                            <option value="<?= e($r['transport_route_id']) ?>"><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Pickup Point
                    <input type="text" name="pickup_point">
                </label>
                <label>
                    Dropoff Point
                    <input type="text" name="dropoff_point">
                </label>
                <label>
                    Fee Amount
                    <input type="number" name="fee_amount" min="0" step="0.01">
                </label>
                <label>
                    Academic Year
                    <input type="text" name="academic_year" value="<?= e(date('Y') . '-' . (date('Y') + 1)) ?>">
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Assign</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
