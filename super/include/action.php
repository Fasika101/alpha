<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// Require admin login using enhanced auth
$superAuth->requireLogin();

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

// Helper: fetch POST safely
function post($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

// Helper function to handle file uploads
function handleImageUpload($fileInputName, $uploadDir = '../uploads/tickets/') {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No file uploaded
    }
    
    $file = $_FILES[$fileInputName];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Upload error: ' . $file['error']);
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File size must be less than 5MB');
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, and GIF files are allowed.');
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('ticket_') . '_' . time() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Failed to move uploaded file');
    }
    
    // Return relative path for database storage
    return 'uploads/tickets/' . $filename;
}

// ============= Add New Ticket ============= //
if (isset($_POST['add_ticket'])) {
    $ticket_name   = post('ticket_name');
    $ticket_type   = post('ticket_type');
    $price         = post('price');
    $description   = post('description');
    $front_image   = post('front_image');
    $back_image    = post('back_image');
    $status        = post('status', 'active');
    $display_order = (int) post('display_order', 0);

    // Basic validation
    if ($ticket_name === '' || $ticket_type === '' || $price === '' || $description === '') {
        $_SESSION['flash_error'] = 'Please fill all required fields.';
        redirect('../add-ticket.php');
    }
    
    // Handle file uploads
    try {
        $uploaded_front = handleImageUpload('front_image_upload');
        $uploaded_back = handleImageUpload('back_image_upload');
        
        // Use uploaded images if available, otherwise use manual paths
        if ($uploaded_front) {
            $front_image = $uploaded_front;
        }
        if ($uploaded_back) {
            $back_image = $uploaded_back;
        }
        
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Image upload error: ' . $e->getMessage();
        redirect('../add-ticket.php');
    }

    $stmt = $connection->prepare('INSERT INTO tickets (ticket_name, ticket_type, price, description, front_image, back_image, status, display_order) VALUES (?,?,?,?,?,?,?,?)');
    if ($stmt === false) {
        $_SESSION['flash_error'] = 'DB error: ' . $connection->error;
        redirect('../add-ticket.php');
    }
    $stmt->bind_param(
        'ssdssssi',
        $ticket_name,
        $ticket_type,
        $price,
        $description,
        $front_image,
        $back_image,
        $status,
        $display_order
    );
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        $_SESSION['flash_success'] = 'Ticket added successfully';
        redirect('../manage-tickets.php');
    } else {
        $_SESSION['flash_error'] = 'Failed to add ticket.';
        redirect('../add-ticket.php');
    }
}

// ============= Update Ticket ============= //
if (isset($_POST['update_ticket'])) {
    $ticket_id     = (int) post('ticket_id');
    $ticket_name   = post('ticket_name');
    $ticket_type   = post('ticket_type');
    $price         = post('price');
    $description   = post('description');
    $front_image   = post('front_image');
    $back_image    = post('back_image');
    $status        = post('status', 'active');
    $display_order = (int) post('display_order', 0);

    if ($ticket_id <= 0) {
        $_SESSION['flash_error'] = 'Invalid ticket ID.';
        redirect('../manage-tickets.php');
    }
    
    // Handle file uploads for update
    try {
        $uploaded_front = handleImageUpload('front_image_upload');
        $uploaded_back = handleImageUpload('back_image_upload');
        
        // Use uploaded images if available, otherwise keep existing paths
        if ($uploaded_front) {
            $front_image = $uploaded_front;
        }
        if ($uploaded_back) {
            $back_image = $uploaded_back;
        }
        
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Image upload error: ' . $e->getMessage();
        redirect('../edit-ticket.php?id=' . $ticket_id);
    }

    $stmt = $connection->prepare('UPDATE tickets SET ticket_name=?, ticket_type=?, price=?, description=?, front_image=?, back_image=?, status=?, display_order=? WHERE id=?');
    if ($stmt === false) {
        $_SESSION['flash_error'] = 'DB error: ' . $connection->error;
        redirect('../edit-ticket.php?id=' . $ticket_id);
    }
    $stmt->bind_param(
        'ssdssssii',
        $ticket_name,
        $ticket_type,
        $price,
        $description,
        $front_image,
        $back_image,
        $status,
        $display_order,
        $ticket_id
    );
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        $_SESSION['flash_success'] = 'Ticket updated successfully';
        redirect('../manage-tickets.php');
    } else {
        $_SESSION['flash_error'] = 'Failed to update ticket.';
        redirect('../edit-ticket.php?id=' . $ticket_id);
    }
}

// ============= Delete Ticket (GET) ============= //
if (isset($_GET['delete_ticket']) && isset($_GET['id'])) {
    $ticket_id = (int) $_GET['id'];
    if ($ticket_id > 0) {
        $stmt = $connection->prepare('DELETE FROM tickets WHERE id=?');
        if ($stmt) {
            $stmt->bind_param('i', $ticket_id);
            $ok = $stmt->execute();
            $stmt->close();
            $_SESSION['flash_' . ($ok ? 'success' : 'error')] = $ok ? 'Ticket deleted.' : 'Failed to delete ticket.';
        }
    }
    redirect('../manage-tickets.php');
}

// ============= Delete Purchase (GET) ============= //
if (isset($_GET['delete_purchase']) && isset($_GET['id'])) {
    $purchase_id = (int) $_GET['id'];
    if ($purchase_id > 0) {
        $stmt = $connection->prepare('DELETE FROM tickets_purchased WHERE id=?');
        if ($stmt) {
            $stmt->bind_param('i', $purchase_id);
            $ok = $stmt->execute();
            $stmt->close();
            $_SESSION['flash_' . ($ok ? 'success' : 'error')] = $ok ? 'Purchase record deleted.' : 'Failed to delete record.';
        }
    }
    redirect('../purchased-tickets.php');
}

// Default fallback
redirect('../index.php');
