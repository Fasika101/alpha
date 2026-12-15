<?php
/**
 * Error Logger - Database-based error logging system
 * Replaces email notifications with database logging
 */

/**
 * Log error to database
 * 
 * @param string $message Error message
 * @param string $type 'user', 'admin', or 'system'
 * @param string $level 'error', 'warning', 'info', 'debug'
 * @param array $context Additional context (file, line, etc.)
 * @return bool Success status
 */
function logError($message, $type = 'system', $level = 'error', $context = []) {
    try {
        $db = getDB();
        
        // Get caller information if not provided
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $caller = $backtrace[1] ?? $backtrace[0] ?? [];
        
        $errorFile = $context['file'] ?? $caller['file'] ?? null;
        $errorLine = $context['line'] ?? $caller['line'] ?? null;
        $errorContext = !empty($context) ? json_encode($context) : null;
        
        // Get user ID if available
        $userId = null;
        if (isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        } elseif (isset($context['user_id'])) {
            $userId = $context['user_id'];
        }
        
        // Get IP address
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        
        // Get user agent
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Determine error type based on file path if not specified
        if ($type === 'system' && $errorFile) {
            if (strpos($errorFile, 'users/') !== false || strpos($errorFile, 'users\\') !== false) {
                $type = 'user';
            } elseif (strpos($errorFile, 'super/') !== false || strpos($errorFile, 'super\\') !== false) {
                $type = 'admin';
            }
        }
        
        $stmt = $db->prepare("
            INSERT INTO error_logs 
            (error_type, error_level, error_message, error_file, error_line, error_context, user_id, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $type,
            $level,
            $message,
            $errorFile,
            $errorLine,
            $errorContext,
            $userId,
            $ipAddress,
            $userAgent
        ]);
        
        return true;
    } catch (Exception $e) {
        // Fallback to PHP error_log if database logging fails
        error_log("Error logger failed: " . $e->getMessage() . " | Original error: " . $message);
        return false;
    }
}

/**
 * Log user-side error
 */
function logUserError($message, $level = 'error', $context = []) {
    return logError($message, 'user', $level, $context);
}

/**
 * Log admin-side error
 */
function logAdminError($message, $level = 'error', $context = []) {
    return logError($message, 'admin', $level, $context);
}

/**
 * Log system error
 */
function logSystemError($message, $level = 'error', $context = []) {
    return logError($message, 'system', $level, $context);
}

