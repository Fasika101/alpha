<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';

// Handle ticket status update
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $ticketId = intval($_POST['ticket_id']);
        $newStatus = $_POST['status'];
        
        $stmt = $connection->prepare("UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $ticketId);
        
        if ($stmt->execute()) {
            if ($newStatus === 'resolved') {
                $updateResolved = $connection->prepare("UPDATE support_tickets SET resolved_at = NOW() WHERE id = ?");
                $updateResolved->bind_param("i", $ticketId);
                $updateResolved->execute();
                $updateResolved->close();
            }
            $successMessage = 'Ticket status updated successfully!';
        } else {
            $errorMessage = 'Error updating ticket status.';
        }
        $stmt->close();
    } elseif ($_POST['action'] === 'add_reply') {
        $ticketId = intval($_POST['ticket_id']);
        $message = trim($_POST['message']);
        $adminId = $_SESSION['adminid'] ?? null;
        
        if (!empty($message) && $adminId) {
            $stmt = $connection->prepare("
                INSERT INTO support_ticket_replies (ticket_id, admin_id, message, is_admin_reply)
                VALUES (?, ?, ?, TRUE)
            ");
            $stmt->bind_param("iis", $ticketId, $adminId, $message);
            
            if ($stmt->execute()) {
                // Update ticket status to in_progress if it's open
                $updateStmt = $connection->prepare("
                    UPDATE support_tickets 
                    SET status = 'in_progress', updated_at = NOW() 
                    WHERE id = ? AND status = 'open'
                ");
                $updateStmt->bind_param("i", $ticketId);
                $updateStmt->execute();
                $updateStmt->close();
                
                $successMessage = 'Reply added successfully!';
            } else {
                $errorMessage = 'Error adding reply.';
            }
            $stmt->close();
        } else {
            $errorMessage = 'Message is required.';
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$priorityFilter = $_GET['priority'] ?? 'all';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$whereConditions = [];
$params = [];
$paramTypes = '';

if ($statusFilter !== 'all') {
    $whereConditions[] = "st.status = ?";
    $params[] = $statusFilter;
    $paramTypes .= 's';
}

if ($priorityFilter !== 'all') {
    $whereConditions[] = "st.priority = ?";
    $params[] = $priorityFilter;
    $paramTypes .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countQuery = "
    SELECT COUNT(*) as total
    FROM support_tickets st
    $whereClause
";
$countStmt = $connection->prepare($countQuery);
if (!empty($paramTypes)) {
    $countStmt->bind_param($paramTypes, ...$params);
}
$countStmt->execute();
$totalTickets = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalTickets / $perPage);
$countStmt->close();

// Get tickets
$query = "
    SELECT st.*,
           u.username,
           u.email,
           up.first_name,
           up.last_name,
           (SELECT COUNT(*) FROM support_ticket_replies str WHERE str.ticket_id = st.id) AS reply_count
    FROM support_tickets st
    LEFT JOIN users u ON st.user_id = u.id
    LEFT JOIN user_profiles up ON st.user_id = up.user_id
    $whereClause
    ORDER BY st.created_at DESC
    LIMIT ? OFFSET ?
";
$params[] = $perPage;
$params[] = $offset;
$paramTypes .= 'ii';

$stmt = $connection->prepare($query);
if (!empty($paramTypes)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$tickets = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get statistics
$statsQuery = "
    SELECT 
        status,
        COUNT(*) as count
    FROM support_tickets
    GROUP BY status
";
$statsResult = mysqli_query($connection, $statsQuery);
$statusStats = [
    'open' => 0,
    'pending' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0
];
while ($row = mysqli_fetch_assoc($statsResult)) {
    $statusStats[$row['status']] = $row['count'];
}
$totalAllTickets = array_sum($statusStats);
?>

<body>
    <!-- Begin page -->
    <div class="wrapper">
        <!-- sidebar --> 
        <?php include 'sidebar.php'; ?>
        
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
                                <h4 class="page-title">Support Tickets</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Messages -->
                    <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="ri-check-line me-1"></i> <?php echo htmlspecialchars($successMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-1"></i> <?php echo htmlspecialchars($errorMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-md-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="text-muted fw-normal mt-0 mb-1">Total</h5>
                                    <h3 class="my-2"><?php echo number_format($totalAllTickets); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="text-muted fw-normal mt-0 mb-1">Open</h5>
                                    <h3 class="my-2 text-primary"><?php echo number_format($statusStats['open']); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="text-muted fw-normal mt-0 mb-1">Pending</h5>
                                    <h3 class="my-2 text-warning"><?php echo number_format($statusStats['pending']); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="text-muted fw-normal mt-0 mb-1">In Progress</h5>
                                    <h3 class="my-2 text-info"><?php echo number_format($statusStats['in_progress']); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="text-muted fw-normal mt-0 mb-1">Resolved</h5>
                                    <h3 class="my-2 text-success"><?php echo number_format($statusStats['resolved']); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="text-muted fw-normal mt-0 mb-1">Closed</h5>
                                    <h3 class="my-2 text-secondary"><?php echo number_format($statusStats['closed']); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <form method="GET" class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                                <option value="open" <?php echo $statusFilter === 'open' ? 'selected' : ''; ?>>Open</option>
                                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                <option value="closed" <?php echo $statusFilter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Priority</label>
                                            <select name="priority" class="form-select">
                                                <option value="all" <?php echo $priorityFilter === 'all' ? 'selected' : ''; ?>>All Priority</option>
                                                <option value="low" <?php echo $priorityFilter === 'low' ? 'selected' : ''; ?>>Low</option>
                                                <option value="medium" <?php echo $priorityFilter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                                <option value="high" <?php echo $priorityFilter === 'high' ? 'selected' : ''; ?>>High</option>
                                                <option value="urgent" <?php echo $priorityFilter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">&nbsp;</label>
                                            <div>
                                                <button type="submit" class="btn btn-primary">Filter</button>
                                                <a href="support_tickets.php" class="btn btn-secondary">Reset</a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tickets Table -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Ticket #</th>
                                                    <th>User</th>
                                                    <th>Subject</th>
                                                    <th>Priority</th>
                                                    <th>Status</th>
                                                    <th>Replies</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($tickets)): ?>
                                                    <tr>
                                                        <td colspan="8" class="text-center py-4">
                                                            <i class="ri-inbox-line" style="font-size: 3rem; color: #ddd;"></i>
                                                            <p class="mt-2 text-muted">No tickets found</p>
                                                        </td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($tickets as $ticket): ?>
                                                        <?php
                                                        $statusClasses = [
                                                            'open' => 'bg-primary',
                                                            'pending' => 'bg-warning',
                                                            'in_progress' => 'bg-info',
                                                            'resolved' => 'bg-success',
                                                            'closed' => 'bg-secondary'
                                                        ];
                                                        $priorityClasses = [
                                                            'low' => 'bg-secondary',
                                                            'medium' => 'bg-warning',
                                                            'high' => 'bg-danger',
                                                            'urgent' => 'bg-dark'
                                                        ];
                                                        $statusLabels = [
                                                            'open' => 'Open',
                                                            'pending' => 'Pending',
                                                            'in_progress' => 'In Progress',
                                                            'resolved' => 'Resolved',
                                                            'closed' => 'Closed'
                                                        ];
                                                        $priorityLabels = [
                                                            'low' => 'Low',
                                                            'medium' => 'Medium',
                                                            'high' => 'High',
                                                            'urgent' => 'Urgent'
                                                        ];
                                                        $userName = trim(($ticket['first_name'] ?? '') . ' ' . ($ticket['last_name'] ?? '')) ?: $ticket['username'];
                                                        ?>
                                                        <tr>
                                                            <td><strong><?php echo htmlspecialchars($ticket['ticket_number']); ?></strong></td>
                                                            <td>
                                                                <div><?php echo htmlspecialchars($userName); ?></div>
                                                                <small class="text-muted"><?php echo htmlspecialchars($ticket['email']); ?></small>
                                                            </td>
                                                            <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                                            <td>
                                                                <span class="badge <?php echo $priorityClasses[$ticket['priority']]; ?>">
                                                                    <?php echo $priorityLabels[$ticket['priority']]; ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="badge <?php echo $statusClasses[$ticket['status']]; ?>">
                                                                    <?php echo $statusLabels[$ticket['status']]; ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo $ticket['reply_count']; ?></td>
                                                            <td><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></td>
                                                            <td>
                                                                <button class="btn btn-sm btn-primary" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                                                                    <i class="ri-eye-line"></i> View
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Pagination -->
                                    <?php if ($totalPages > 1): ?>
                                        <nav aria-label="Page navigation">
                                            <ul class="pagination justify-content-center">
                                                <?php if ($page > 1): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?status=<?php echo $statusFilter; ?>&priority=<?php echo $priorityFilter; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                                                    </li>
                                                <?php endif; ?>
                                                
                                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                        <a class="page-link" href="?status=<?php echo $statusFilter; ?>&priority=<?php echo $priorityFilter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                                    </li>
                                                <?php endfor; ?>
                                                
                                                <?php if ($page < $totalPages): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?status=<?php echo $statusFilter; ?>&priority=<?php echo $priorityFilter; ?>&page=<?php echo $page + 1; ?>">Next</a>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </nav>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- container -->
            </div> <!-- content -->
        </div> <!-- content-page -->

        <!-- View Ticket Modal -->
        <div class="modal fade" id="viewTicketModal" tabindex="-1" aria-labelledby="viewTicketModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewTicketModalLabel">Ticket Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="ticketDetails">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include 'footer.php'; ?>
    </div>

    <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

    <script>
    function viewTicket(ticketId) {
        fetch(`api/get_ticket_admin.php?id=${ticketId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('JSON Parse Error:', text);
                        throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                    }
                });
            })
            .then(data => {
                console.log('Ticket data:', data);
                if (data.success) {
                    const ticket = data.ticket;
                    const statusLabels = {
                        'open': 'Open',
                        'pending': 'Pending',
                        'in_progress': 'In Progress',
                        'resolved': 'Resolved',
                        'closed': 'Closed'
                    };
                    const priorityLabels = {
                        'low': 'Low',
                        'medium': 'Medium',
                        'high': 'High',
                        'urgent': 'Urgent'
                    };
                    
                    let html = `
                        <div class="mb-3">
                            <h6>Ticket #${ticket.ticket_number}</h6>
                            <p><strong>User:</strong> ${ticket.first_name} ${ticket.last_name} (${ticket.username})</p>
                            <p><strong>Email:</strong> ${ticket.email}</p>
                            <p><strong>Subject:</strong> ${ticket.subject}</p>
                            <div class="d-flex gap-2 mb-3">
                                <span class="badge bg-${ticket.status === 'open' ? 'primary' : ticket.status === 'pending' ? 'warning' : ticket.status === 'in_progress' ? 'info' : ticket.status === 'resolved' ? 'success' : 'secondary'}">${statusLabels[ticket.status]}</span>
                                <span class="badge bg-${ticket.priority === 'low' ? 'secondary' : ticket.priority === 'medium' ? 'warning' : ticket.priority === 'high' ? 'danger' : 'dark'}">${priorityLabels[ticket.priority]} Priority</span>
                            </div>
                            <p><strong>Created:</strong> ${new Date(ticket.created_at).toLocaleString()}</p>
                        </div>
                        <div class="mb-3">
                            <h6>Message:</h6>
                            <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; white-space: pre-wrap;">${ticket.message}</div>
                        </div>
                        
                        <form method="POST" class="mb-3">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="ticket_id" value="${ticket.id}">
                            <div class="row">
                                <div class="col-md-8">
                                    <label class="form-label">Update Status:</label>
                                    <select name="status" class="form-select">
                                        <option value="open" ${ticket.status === 'open' ? 'selected' : ''}>Open</option>
                                        <option value="pending" ${ticket.status === 'pending' ? 'selected' : ''}>Pending</option>
                                        <option value="in_progress" ${ticket.status === 'in_progress' ? 'selected' : ''}>In Progress</option>
                                        <option value="resolved" ${ticket.status === 'resolved' ? 'selected' : ''}>Resolved</option>
                                        <option value="closed" ${ticket.status === 'closed' ? 'selected' : ''}>Closed</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary w-100">Update Status</button>
                                </div>
                            </div>
                        </form>
                    `;
                    
                    if (ticket.replies && ticket.replies.length > 0) {
                        html += '<h6 class="mt-4 mb-3">Conversation:</h6>';
                        ticket.replies.forEach(reply => {
                            const isAdmin = reply.is_admin_reply === '1' || reply.is_admin_reply === 1;
                            html += `
                                <div class="mb-3" style="border-left: 3px solid ${isAdmin ? '#0d6efd' : '#28a745'}; padding-left: 1rem;">
                                    <div class="d-flex justify-content-between mb-1">
                                        <strong>${isAdmin ? 'Admin' : 'User'}</strong>
                                        <small>${new Date(reply.created_at).toLocaleString()}</small>
                                    </div>
                                    <div style="white-space: pre-wrap;">${reply.message}</div>
                                </div>
                            `;
                        });
                    }
                    
                    html += `
                        <hr>
                        <h6 class="mb-3">Add Reply:</h6>
                        <form method="POST">
                            <input type="hidden" name="action" value="add_reply">
                            <input type="hidden" name="ticket_id" value="${ticket.id}">
                            <div class="mb-3">
                                <textarea name="message" class="form-control" rows="4" required placeholder="Type your reply here..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="ri-send-plane-line"></i> Send Reply
                            </button>
                        </form>
                    `;
                    
                    document.getElementById('ticketDetails').innerHTML = html;
                    
                    // Show modal using jQuery (Bootstrap 4/5 compatible)
                    const modalElement = document.getElementById('viewTicketModal');
                    if (typeof $ !== 'undefined' && $.fn.modal) {
                        // jQuery Bootstrap
                        $(modalElement).modal('show');
                    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        // Bootstrap 5 vanilla JS
                        const modal = new bootstrap.Modal(modalElement);
                        modal.show();
                    } else {
                        // Vanilla JS fallback
                        modalElement.style.display = 'block';
                        modalElement.classList.add('show');
                        document.body.classList.add('modal-open');
                        const backdrop = document.createElement('div');
                        backdrop.className = 'modal-backdrop fade show';
                        backdrop.id = 'modalBackdrop';
                        document.body.appendChild(backdrop);
                        
                        // Close button handler
                        const closeBtn = modalElement.querySelector('[data-bs-dismiss], .btn-close');
                        if (closeBtn) {
                            closeBtn.onclick = function() {
                                modalElement.style.display = 'none';
                                modalElement.classList.remove('show');
                                document.body.classList.remove('modal-open');
                                const backdropEl = document.getElementById('modalBackdrop');
                                if (backdropEl) backdropEl.remove();
                            };
                        }
                    }
                } else {
                    console.error('API Error:', data);
                    alert('Error loading ticket details: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Fetch Error:', error);
                alert('Error loading ticket details: ' + error.message);
            });
    }
    </script>

</body>
</html>

