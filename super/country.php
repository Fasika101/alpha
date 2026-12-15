<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';

    // Ensure tables exist
    $sql_file = __DIR__ . '/include/create_settings_tables.sql';
    if (file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);
        // Execute each statement
        $statements = explode(';', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                @mysqli_query($connection, $statement);
            }
        }
    }

    // Handle Country Insertion
    if (isset($_POST['add_country'])) {
        $name = trim($_POST['country_name']);
        $code = trim($_POST['country_code']);
        
        if (!empty($name)) {
            // Check if country already exists
            $checkStmt = $connection->prepare("SELECT id FROM countries WHERE name = ?");
            $checkStmt->bind_param("s", $name);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $_SESSION['error'] = "Country '{$name}' already exists!";
                $checkStmt->close();
            } else {
                $checkStmt->close();
                $stmt = $connection->prepare("INSERT INTO countries (name, code) VALUES (?, ?)");
                $stmt->bind_param("ss", $name, $code);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Country added successfully!";
                } else {
                    $_SESSION['error'] = "Error adding country: " . mysqli_error($connection);
                }
                $stmt->close();
            }
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Handle Branch Insertion
    if (isset($_POST['add_branch'])) {
        $country_id = intval($_POST['branch_country_id']);
        $name = trim($_POST['branch_name']);
        $code = trim($_POST['branch_code']);
        $address = trim($_POST['branch_address']);
        
        if (!empty($name) && $country_id > 0) {
            // Check if branch already exists for this country
            $checkStmt = $connection->prepare("SELECT id FROM branches WHERE country_id = ? AND name = ?");
            $checkStmt->bind_param("is", $country_id, $name);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $_SESSION['error'] = "Branch '{$name}' already exists for this country!";
                $checkStmt->close();
            } else {
                $checkStmt->close();
                $stmt = $connection->prepare("INSERT INTO branches (country_id, name, code, address) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $country_id, $name, $code, $address);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Branch added successfully!";
                } else {
                    $_SESSION['error'] = "Error adding branch: " . mysqli_error($connection);
                }
                $stmt->close();
            }
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Handle Region Insertion
    if (isset($_POST['add_region'])) {
        $country_id = intval($_POST['region_country_id']);
        $name = trim($_POST['region_name']);
        $code = trim($_POST['region_code']);
        
        if (!empty($name) && $country_id > 0) {
            // Check if region already exists for this country
            $checkStmt = $connection->prepare("SELECT id FROM regions WHERE country_id = ? AND name = ?");
            $checkStmt->bind_param("is", $country_id, $name);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $_SESSION['error'] = "Region '{$name}' already exists for this country!";
                $checkStmt->close();
            } else {
                $checkStmt->close();
                $stmt = $connection->prepare("INSERT INTO regions (country_id, name, code) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $country_id, $name, $code);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Region added successfully!";
                } else {
                    $_SESSION['error'] = "Error adding region: " . mysqli_error($connection);
                }
                $stmt->close();
            }
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Handle Zone Insertion
    if (isset($_POST['add_zone'])) {
        $region_id = intval($_POST['zone_region_id']);
        $name = trim($_POST['zone_name']);
        $code = trim($_POST['zone_code']);
        
        if (!empty($name) && $region_id > 0) {
            // Check if zone already exists for this region
            $checkStmt = $connection->prepare("SELECT id FROM zones WHERE region_id = ? AND name = ?");
            $checkStmt->bind_param("is", $region_id, $name);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $_SESSION['error'] = "Zone '{$name}' already exists for this region!";
                $checkStmt->close();
            } else {
                $checkStmt->close();
                $stmt = $connection->prepare("INSERT INTO zones (region_id, name, code) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $region_id, $name, $code);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Zone added successfully!";
                } else {
                    $_SESSION['error'] = "Error adding zone: " . mysqli_error($connection);
                }
                $stmt->close();
            }
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Handle Deletions
    if (isset($_POST['delete_country'])) {
        $countryId = intval($_POST['country_id']);
        $deleteCountry = mysqli_query($connection, "DELETE FROM countries WHERE id = $countryId");
        if ($deleteCountry) {
            $_SESSION['success'] = "Country deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting country: " . mysqli_error($connection);
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['delete_branch'])) {
        $branchId = intval($_POST['branch_id']);
        $deleteBranch = mysqli_query($connection, "DELETE FROM branches WHERE id = $branchId");
        if ($deleteBranch) {
            $_SESSION['success'] = "Branch deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting branch: " . mysqli_error($connection);
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['delete_region'])) {
        $regionId = intval($_POST['region_id']);
        $deleteRegion = mysqli_query($connection, "DELETE FROM regions WHERE id = $regionId");
        if ($deleteRegion) {
            $_SESSION['success'] = "Region deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting region: " . mysqli_error($connection);
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['delete_zone'])) {
        $zoneId = intval($_POST['zone_id']);
        $deleteZone = mysqli_query($connection, "DELETE FROM zones WHERE id = $zoneId");
        if ($deleteZone) {
            $_SESSION['success'] = "Zone deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting zone: " . mysqli_error($connection);
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    // Fetch all data
    $countries = [];
    $branches = [];
    $regions = [];
    $zones = [];

    $countriesQuery = "SELECT * FROM countries ORDER BY name";
    $countriesResult = mysqli_query($connection, $countriesQuery);
    while ($row = mysqli_fetch_assoc($countriesResult)) {
        $countries[] = $row;
    }

    $branchesQuery = "SELECT b.*, c.name as country_name FROM branches b 
                      LEFT JOIN countries c ON b.country_id = c.id 
                      ORDER BY c.name, b.name";
    $branchesResult = mysqli_query($connection, $branchesQuery);
    while ($row = mysqli_fetch_assoc($branchesResult)) {
        $branches[] = $row;
    }

    $regionsQuery = "SELECT r.*, c.name as country_name FROM regions r 
                     LEFT JOIN countries c ON r.country_id = c.id 
                     ORDER BY c.name, r.name";
    $regionsResult = mysqli_query($connection, $regionsQuery);
    while ($row = mysqli_fetch_assoc($regionsResult)) {
        $regions[] = $row;
    }

    $zonesQuery = "SELECT z.*, r.name as region_name, c.name as country_name 
                   FROM zones z 
                   LEFT JOIN regions r ON z.region_id = r.id 
                   LEFT JOIN countries c ON r.country_id = c.id 
                   ORDER BY c.name, r.name, z.name";
    $zonesResult = mysqli_query($connection, $zonesQuery);
    while ($row = mysqli_fetch_assoc($zonesResult)) {
        $zones[] = $row;
    }

?>

<body>
    <!-- Begin page -->
    <div class="wrapper">

        <?php
        include 'sidebar.php';
        ?>

        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->

        <div class="content-page">
            <div class="content">

                <!-- Start Content-->
                <div class="container-fluid">

                    <!-- start page title -->
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box">
                                <h4 class="page-title">Country, Branch, Region & Zone</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Display Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= $_SESSION['success'] ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= $_SESSION['error'] ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <!-- Add Forms Row -->
                    <div class="row">
                        <!-- Country Form -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Add Country</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="country_name" class="form-label">Country Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="country_name" placeholder="Enter country name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="country_code" class="form-label">Country Code</label>
                                            <input type="text" class="form-control" name="country_code" placeholder="Enter country code (e.g., US, UK)">
                                        </div>
                                        <button type="submit" class="btn btn-primary" name="add_country">Add Country</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Branch Form -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Add Branch</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="branch_country_id" class="form-label">Country <span class="text-danger">*</span></label>
                                            <select class="form-select" name="branch_country_id" id="branch_country_id" required>
                                                <option value="">Select Country</option>
                                                <?php foreach ($countries as $country): ?>
                                                    <option value="<?= $country['id'] ?>"><?= htmlspecialchars($country['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label for="branch_name" class="form-label">Branch Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="branch_name" placeholder="Enter branch name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="branch_code" class="form-label">Branch Code</label>
                                            <input type="text" class="form-control" name="branch_code" placeholder="Enter branch code">
                                        </div>
                                        <div class="mb-3">
                                            <label for="branch_address" class="form-label">Address</label>
                                            <textarea class="form-control" name="branch_address" rows="2" placeholder="Enter branch address"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary" name="add_branch">Add Branch</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <!-- Region Form -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Add Region</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="region_country_id" class="form-label">Country <span class="text-danger">*</span></label>
                                            <select class="form-select" name="region_country_id" id="region_country_id" required>
                                                <option value="">Select Country</option>
                                                <?php foreach ($countries as $country): ?>
                                                    <option value="<?= $country['id'] ?>"><?= htmlspecialchars($country['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label for="region_name" class="form-label">Region Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="region_name" placeholder="Enter region name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="region_code" class="form-label">Region Code</label>
                                            <input type="text" class="form-control" name="region_code" placeholder="Enter region code">
                                        </div>
                                        <button type="submit" class="btn btn-primary" name="add_region">Add Region</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Zone Form -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Add Zone</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="zone_country_id" class="form-label">Country <span class="text-danger">*</span></label>
                                            <select class="form-select" name="zone_country_id" id="zone_country_id" required>
                                                <option value="">Select Country</option>
                                                <?php foreach ($countries as $country): ?>
                                                    <option value="<?= $country['id'] ?>"><?= htmlspecialchars($country['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label for="zone_region_id" class="form-label">Region <span class="text-danger">*</span></label>
                                            <select class="form-select" name="zone_region_id" id="zone_region_id" required>
                                                <option value="">Select Region</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label for="zone_name" class="form-label">Zone Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="zone_name" placeholder="Enter zone name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="zone_code" class="form-label">Zone Code</label>
                                            <input type="text" class="form-control" name="zone_code" placeholder="Enter zone code">
                                        </div>
                                        <button type="submit" class="btn btn-primary" name="add_zone">Add Zone</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Display Tables -->
                    <div class="row mt-4">
                        <!-- Countries Table -->
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Countries</h4>
                                </div>
                                <div class="card-body">
                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="countries-table" class="table table-striped dt-responsive nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Name</th>
                                                    <th>Code</th>
                                                    <th>Status</th>
                                                    <th>Created At</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $i = 1; foreach ($countries as $country): ?>
                                                    <tr>
                                                        <td><?= $i++ ?></td>
                                                        <td><?= htmlspecialchars($country['name']) ?></td>
                                                        <td><?= htmlspecialchars($country['code'] ?? '-') ?></td>
                                                        <td><span class="badge bg-<?= $country['status'] == 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($country['status']) ?></span></td>
                                                        <td><?= date('Y-m-d H:i', strtotime($country['created_at'])) ?></td>
                                                        <td>
                                                            <form method="POST" onsubmit="return confirm('Delete this country? This will also delete all associated branches, regions, and zones.');" style="display:inline;">
                                                                <input type="hidden" name="country_id" value="<?= $country['id'] ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm" name="delete_country">Delete</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <!-- Branches Table -->
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Branches</h4>
                                </div>
                                <div class="card-body">
                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="branches-table" class="table table-striped dt-responsive nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Country</th>
                                                    <th>Name</th>
                                                    <th>Code</th>
                                                    <th>Address</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $i = 1; foreach ($branches as $branch): ?>
                                                    <tr>
                                                        <td><?= $i++ ?></td>
                                                        <td><?= htmlspecialchars($branch['country_name']) ?></td>
                                                        <td><?= htmlspecialchars($branch['name']) ?></td>
                                                        <td><?= htmlspecialchars($branch['code'] ?? '-') ?></td>
                                                        <td><?= htmlspecialchars($branch['address'] ?? '-') ?></td>
                                                        <td><span class="badge bg-<?= $branch['status'] == 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($branch['status']) ?></span></td>
                                                        <td>
                                                            <form method="POST" onsubmit="return confirm('Delete this branch?');" style="display:inline;">
                                                                <input type="hidden" name="branch_id" value="<?= $branch['id'] ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm" name="delete_branch">Delete</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <!-- Regions Table -->
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Regions</h4>
                                </div>
                                <div class="card-body">
                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="regions-table" class="table table-striped dt-responsive nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Country</th>
                                                    <th>Name</th>
                                                    <th>Code</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $i = 1; foreach ($regions as $region): ?>
                                                    <tr>
                                                        <td><?= $i++ ?></td>
                                                        <td><?= htmlspecialchars($region['country_name']) ?></td>
                                                        <td><?= htmlspecialchars($region['name']) ?></td>
                                                        <td><?= htmlspecialchars($region['code'] ?? '-') ?></td>
                                                        <td><span class="badge bg-<?= $region['status'] == 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($region['status']) ?></span></td>
                                                        <td>
                                                            <form method="POST" onsubmit="return confirm('Delete this region? This will also delete all associated zones.');" style="display:inline;">
                                                                <input type="hidden" name="region_id" value="<?= $region['id'] ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm" name="delete_region">Delete</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <!-- Zones Table -->
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Zones</h4>
                                </div>
                                <div class="card-body">
                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="zones-table" class="table table-striped dt-responsive nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Country</th>
                                                    <th>Region</th>
                                                    <th>Name</th>
                                                    <th>Code</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $i = 1; foreach ($zones as $zone): ?>
                                                    <tr>
                                                        <td><?= $i++ ?></td>
                                                        <td><?= htmlspecialchars($zone['country_name']) ?></td>
                                                        <td><?= htmlspecialchars($zone['region_name']) ?></td>
                                                        <td><?= htmlspecialchars($zone['name']) ?></td>
                                                        <td><?= htmlspecialchars($zone['code'] ?? '-') ?></td>
                                                        <td><span class="badge bg-<?= $zone['status'] == 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($zone['status']) ?></span></td>
                                                        <td>
                                                            <form method="POST" onsubmit="return confirm('Delete this zone?');" style="display:inline;">
                                                                <input type="hidden" name="zone_id" value="<?= $zone['id'] ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm" name="delete_zone">Delete</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- content -->

                <!-- Footer Start -->
                <?php
                include 'footer.php';
                ?>
                <!-- end Footer -->

            </div>

            <!-- ============================================================== -->
            <!-- End Page content -->
            <!-- ============================================================== -->

        </div>
        <!-- END wrapper -->

        <!-- Vendor js -->
        <script src="assets/js/vendor.min.js"></script>

        <!-- App js -->
        <script src="assets/js/app.min.js"></script>

        <!-- Datatables js -->
        <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
        <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
        <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
        <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>

        <script>
            // Initialize DataTables
            $(document).ready(function() {
                $('#countries-table').DataTable({
                    "pageLength": 10,
                    "order": [[0, "asc"]]
                });
                $('#branches-table').DataTable({
                    "pageLength": 10,
                    "order": [[0, "asc"]]
                });
                $('#regions-table').DataTable({
                    "pageLength": 10,
                    "order": [[0, "asc"]]
                });
                $('#zones-table').DataTable({
                    "pageLength": 10,
                    "order": [[0, "asc"]]
                });

                // Synchronized dropdowns for Zone form
                $('#zone_country_id').on('change', function() {
                    var countryId = $(this).val();
                    var regionSelect = $('#zone_region_id');
                    
                    // Clear existing options
                    regionSelect.html('<option value="">Select Region</option>');
                    
                    if (countryId) {
                        // Fetch regions for selected country
                        $.ajax({
                            url: 'get_regions.php',
                            type: 'GET',
                            data: { country_id: countryId },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    $.each(response.regions, function(index, region) {
                                        regionSelect.append('<option value="' + region.id + '">' + region.name + '</option>');
                                    });
                                }
                            },
                            error: function() {
                                alert('Error loading regions');
                            }
                        });
                    }
                });
            });
        </script>

    </body>

</html>


