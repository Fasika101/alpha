<?php
/**
 * MLM System Support Tickets
 */

require_once 'config/auth.php';
require_once 'config/config.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();

// Handle ticket creation
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    try {
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';
        
        if (empty($subject) || empty($message)) {
            $errorMessage = 'Subject and message are required.';
        } else {
            // Generate unique ticket number
            $ticketNumber = 'TKT-' . strtoupper(substr(uniqid(), -8));
            
            // Ensure ticket number is unique
            $checkStmt = $db->prepare("SELECT id FROM support_tickets WHERE ticket_number = ?");
            $checkStmt->execute([$ticketNumber]);
            while ($checkStmt->fetch()) {
                $ticketNumber = 'TKT-' . strtoupper(substr(uniqid(), -8));
                $checkStmt->execute([$ticketNumber]);
            }
            
            // Insert ticket
            $stmt = $db->prepare("
                INSERT INTO support_tickets (ticket_number, user_id, subject, message, priority, status)
                VALUES (?, ?, ?, ?, ?, 'open')
            ");
            $stmt->execute([$ticketNumber, $currentUser['id'], $subject, $message, $priority]);
            
            $successMessage = 'Ticket created successfully! Ticket Number: ' . $ticketNumber;
        }
    } catch (PDOException $e) {
        $errorMessage = 'Error creating ticket. Please try again.';
        error_log("Support ticket creation error: " . $e->getMessage());
    }
}

// Get filter
$statusFilter = $_GET['status'] ?? 'all';

// Build query
$query = "
    SELECT st.*, 
           u.username,
           up.first_name,
           up.last_name,
           (SELECT COUNT(*) FROM support_ticket_replies str WHERE str.ticket_id = st.id) AS reply_count
    FROM support_tickets st
    LEFT JOIN users u ON st.user_id = u.id
    LEFT JOIN user_profiles up ON st.user_id = up.user_id
    WHERE st.user_id = ?
";

$params = [$currentUser['id']];

if ($statusFilter !== 'all') {
    $query .= " AND st.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY st.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Count tickets by status
$statusCounts = [
    'all' => 0,
    'open' => 0,
    'pending' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0
];

$countStmt = $db->prepare("SELECT status, COUNT(*) as count FROM support_tickets WHERE user_id = ? GROUP BY status");
$countStmt->execute([$currentUser['id']]);
$counts = $countStmt->fetchAll();

foreach ($counts as $count) {
    $statusCounts[$count['status']] = (int)$count['count'];
    $statusCounts['all'] += (int)$count['count'];
}

$pageTitle = 'Support';
$currentPage = 'support';
include 'includes/header.php';
?>

<style>
    .support-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .support-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .ticket-item {
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s;
    }
    .ticket-item:hover {
        border-color: #FFD700;
        box-shadow: 0 5px 15px rgba(255, 215, 0, 0.1);
    }
    .badge-status-open { background-color: #0d6efd; }
    .badge-status-pending { background-color: #ffc107; }
    .badge-status-in_progress { background-color: #17a2b8; }
    .badge-status-resolved { background-color: #28a745; }
    .badge-status-closed { background-color: #6c757d; }
    .badge-priority-low { background-color: #6c757d; }
    .badge-priority-medium { background-color: #ffc107; }
    .badge-priority-high { background-color: #fd7e14; }
    .badge-priority-urgent { background-color: #dc3545; }
    .modal-content {
        border-radius: 15px;
    }
    .form-group {
        margin-bottom: 1rem;
    }
    .form-group label {
        font-weight: 600;
        font-size: 0.85rem;
        margin-bottom: 0.5rem;
        display: block;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 0.9rem;
    }
    .form-group textarea {
        min-height: 150px;
        resize: vertical;
    }
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #6c757d;
    }
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #ddd;
    }
</style>

<!-- Support Header -->
<div class="support-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-headset"></i> Support Tickets
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Get help with your issues</p>
        </div>
        <button class="btn btn-light" style="font-size: 0.85rem;" data-bs-toggle="modal" data-bs-target="#newTicketModal">
            <i class="bi bi-plus-circle"></i> New Ticket
        </button>
    </div>
</div>

<!-- Messages -->
<?php if (!empty($successMessage)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($successMessage); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errorMessage)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($errorMessage); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Tickets List -->
<div class="support-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-ticket-detailed"></i> My Tickets (<?php echo number_format($statusCounts['all']); ?>)
        </h5>
        <select class="form-control form-control-sm" style="width: auto; font-size: 0.85rem;" id="statusFilter" onchange="filterTickets(this.value)">
            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status (<?php echo $statusCounts['all']; ?>)</option>
            <option value="open" <?php echo $statusFilter === 'open' ? 'selected' : ''; ?>>Open (<?php echo $statusCounts['open']; ?>)</option>
            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending (<?php echo $statusCounts['pending']; ?>)</option>
            <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress (<?php echo $statusCounts['in_progress']; ?>)</option>
            <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>Resolved (<?php echo $statusCounts['resolved']; ?>)</option>
            <option value="closed" <?php echo $statusFilter === 'closed' ? 'selected' : ''; ?>>Closed (<?php echo $statusCounts['closed']; ?>)</option>
        </select>
    </div>
    
    <?php if (empty($tickets)): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h5>No tickets found</h5>
            <p>You haven't created any support tickets yet.</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                <i class="bi bi-plus-circle"></i> Create Your First Ticket
            </button>
        </div>
    <?php else: ?>
        <?php foreach ($tickets as $ticket): ?>
            <?php
            $statusClass = 'badge-status-' . $ticket['status'];
            $priorityClass = 'badge-priority-' . $ticket['priority'];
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
            ?>
            <div class="ticket-item">
                <div class="d-flex justify-content-between align-items-start">
                    <div style="flex: 1;">
                        <div class="d-flex align-items-center mb-2">
                            <strong style="font-size: 0.9rem;">#<?php echo htmlspecialchars($ticket['ticket_number']); ?> - <?php echo htmlspecialchars($ticket['subject']); ?></strong>
                            <span class="badge <?php echo $statusClass; ?> ms-2" style="font-size: 0.7rem;"><?php echo $statusLabels[$ticket['status']]; ?></span>
                            <span class="badge <?php echo $priorityClass; ?> ms-2" style="font-size: 0.7rem;"><?php echo $priorityLabels[$ticket['priority']]; ?></span>
                        </div>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">
                            <?php echo htmlspecialchars(substr($ticket['message'], 0, 100)); ?><?php echo strlen($ticket['message']) > 100 ? '...' : ''; ?>
                        </p>
                        <div class="d-flex gap-3 mt-2">
                            <small style="color: #6c757d;">
                                <i class="bi bi-calendar"></i> <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?>
                            </small>
                            <?php if ($ticket['reply_count'] > 0): ?>
                                <small style="color: #6c757d;">
                                    <i class="bi bi-chat-dots"></i> <?php echo $ticket['reply_count']; ?> <?php echo $ticket['reply_count'] == 1 ? 'reply' : 'replies'; ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                        <i class="bi bi-eye"></i> View
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- New Ticket Modal -->
<div class="modal fade" id="newTicketModal" tabindex="-1" aria-labelledby="newTicketModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="newTicketModalLabel">
                    <i class="bi bi-plus-circle"></i> Create New Ticket
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create_ticket">
                    
                    <div class="form-group">
                        <label for="subject">Subject <span style="color: red;">*</span></label>
                        <input type="text" name="subject" id="subject" class="form-control" required placeholder="Brief description of your issue">
                    </div>
                    
                    <div class="form-group">
                        <label for="priority">Priority <span style="color: red;">*</span></label>
                        <select name="priority" id="priority" class="form-control" required>
                            <option value="low">Low - General inquiry</option>
                            <option value="medium" selected>Medium - Standard issue</option>
                            <option value="high">High - Urgent issue</option>
                            <option value="urgent">Urgent - Critical issue</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message <span style="color: red;">*</span></label>
                        <textarea name="message" id="message" class="form-control" required placeholder="Please provide detailed information about your issue..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send"></i> Submit Ticket
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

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

<script>
function filterTickets(status) {
    const url = new URL(window.location.href);
    if (status === 'all') {
        url.searchParams.delete('status');
    } else {
        url.searchParams.set('status', status);
    }
    window.location.href = url.toString();
}

function viewTicket(ticketId) {
    // Fetch ticket details via AJAX
    fetch(`api/get_ticket.php?id=${ticketId}`)
        .then(response => response.json())
        .then(data => {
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
                        <p><strong>Subject:</strong> ${ticket.subject}</p>
                        <div class="d-flex gap-2 mb-3">
                            <span class="badge badge-status-${ticket.status}">${statusLabels[ticket.status]}</span>
                            <span class="badge badge-priority-${ticket.priority}">${priorityLabels[ticket.priority]} Priority</span>
                        </div>
                        <p><strong>Created:</strong> ${new Date(ticket.created_at).toLocaleString()}</p>
                    </div>
                    <div class="mb-3">
                        <h6>Message:</h6>
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; white-space: pre-wrap;">${ticket.message}</div>
                    </div>
                `;
                
                if (ticket.replies && ticket.replies.length > 0) {
                    html += '<h6 class="mt-4 mb-3">Replies:</h6>';
                    ticket.replies.forEach(reply => {
                        const isAdmin = reply.is_admin_reply === '1' || reply.is_admin_reply === 1;
                        html += `
                            <div class="mb-3" style="border-left: 3px solid ${isAdmin ? '#0d6efd' : '#28a745'}; padding-left: 1rem;">
                                <div class="d-flex justify-content-between mb-1">
                                    <strong>${isAdmin ? 'Admin' : 'You'}</strong>
                                    <small>${new Date(reply.created_at).toLocaleString()}</small>
                                </div>
                                <div style="white-space: pre-wrap;">${reply.message}</div>
                            </div>
                        `;
                    });
                }
                
                document.getElementById('ticketDetails').innerHTML = html;
                new bootstrap.Modal(document.getElementById('viewTicketModal')).show();
            } else {
                alert('Error loading ticket details.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading ticket details.');
        });
}
</script>

<?php include 'includes/footer.php'; ?>
