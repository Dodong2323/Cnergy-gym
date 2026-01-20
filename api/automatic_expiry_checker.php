<?php
/**
 * Automatic Expiry Checker
 * 
 * This script should be run as a cron job to automatically check and update
 * expired subscriptions. It handles:
 * 1. Time-based expiry (1 month for session packages)
 * 2. Session count expiry (remaining_sessions = 0)
 * 3. Date-based expiry (expires_at passed)
 * 
 * Cron job example (run every hour):
 * 0 * * * * /usr/bin/php /path/to/your/api/automatic_expiry_checker.php
 * 
 * Or run every 6 hours:
 * 0 0,6,12,18 * * * /usr/bin/php /path/to/your/api/automatic_expiry_checker.php
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

// Include database connection
require_once 'db.php';

// Log function
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] EXPIRY CHECKER: $message");
}

try {
    logMessage("Starting automatic expiry check...");
    
    // Call the expiry check function from coach_api.php
    $expiredCount = 0;
    $updatedMembers = [];
    
    // 1. Check for time-based expiry (1 month for session packages)
    $timeExpiredStmt = $pdo->prepare("
        UPDATE coach_member_list 
        SET remaining_sessions = 0, 
            status = 'expired'
        WHERE rate_type = 'package' 
          AND remaining_sessions > 0
          AND status = 'active'
          AND requested_at <= DATE_SUB(NOW(), INTERVAL 1 MONTH)
    ");
    $timeExpiredStmt->execute();
    $timeExpiredCount = $timeExpiredStmt->rowCount();
    
    if ($timeExpiredCount > 0) {
        logMessage("Time-based expiry: Updated $timeExpiredCount session packages");
    }
    
    // 2. Check for session count expiry (remaining_sessions = 0)
    $sessionExpiredStmt = $pdo->prepare("
        UPDATE coach_member_list 
        SET status = 'expired'
        WHERE rate_type = 'package' 
          AND remaining_sessions = 0
          AND status = 'active'
    ");
    $sessionExpiredStmt->execute();
    $sessionExpiredCount = $sessionExpiredStmt->rowCount();
    
    if ($sessionExpiredCount > 0) {
        logMessage("Session count expiry: Updated $sessionExpiredCount packages");
    }
    
        // 3. Check for date-based expiry (expires_at passed) - for ALL rate types
        // Only set remaining_sessions to 0, don't change status to expired
        $dateExpiredStmt = $pdo->prepare("
            UPDATE coach_member_list 
            SET remaining_sessions = 0
            WHERE expires_at IS NOT NULL
              AND expires_at < NOW()
              AND status = 'active'
              AND remaining_sessions > 0
        ");
        $dateExpiredStmt->execute();
        $dateExpiredCount = $dateExpiredStmt->rowCount();
        
        if ($dateExpiredCount > 0) {
            logMessage("Date-based expiry: Updated $dateExpiredCount subscriptions (sessions set to 0)");
        }
        
        // 4. Additional check: Look for any members that should be expired based on subscription table
        // Only set remaining_sessions to 0, don't change status to expired
        $subscriptionExpiredStmt = $pdo->prepare("
            UPDATE coach_member_list cml
            JOIN subscription s ON cml.member_id = s.user_id
            SET cml.remaining_sessions = 0
            WHERE s.status_id = 3  -- expired status in subscription table
              AND cml.status = 'active'
              AND cml.remaining_sessions > 0
        ");
        $subscriptionExpiredStmt->execute();
        $subscriptionExpiredCount = $subscriptionExpiredStmt->rowCount();
        
        if ($subscriptionExpiredCount > 0) {
            logMessage("Subscription table expiry: Updated $subscriptionExpiredCount members (sessions set to 0)");
        }
        
        // 5. Check for members with expired end_date in subscription table
        // Only set remaining_sessions to 0, don't change status to expired
        $endDateExpiredStmt = $pdo->prepare("
            UPDATE coach_member_list cml
            JOIN subscription s ON cml.member_id = s.user_id
            SET cml.remaining_sessions = 0
            WHERE s.end_date < CURDATE()
              AND s.status_id = 2  -- active status
              AND cml.status = 'active'
              AND cml.remaining_sessions > 0
        ");
        $endDateExpiredStmt->execute();
        $endDateExpiredCount = $endDateExpiredStmt->rowCount();
        
        if ($endDateExpiredCount > 0) {
            logMessage("End date expiry: Updated $endDateExpiredCount members (sessions set to 0)");
        }
        
        $totalExpired = $timeExpiredCount + $sessionExpiredCount + $dateExpiredCount + $subscriptionExpiredCount + $endDateExpiredCount;
    
    // Get details of expired members for logging
    if ($totalExpired > 0) {
        $expiredDetailsStmt = $pdo->prepare("
            SELECT cml.id, cml.member_id, cml.coach_id, cml.rate_type, 
                   cml.remaining_sessions, cml.expires_at,
                   CONCAT(u.fname, ' ', u.lname) as member_name,
                   CONCAT(coach.fname, ' ', coach.lname) as coach_name
            FROM coach_member_list cml
            JOIN user u ON cml.member_id = u.id
            JOIN user coach ON cml.coach_id = coach.id
            WHERE cml.status = 'expired'
            AND cml.updated_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
            ORDER BY cml.updated_at DESC
        ");
        $expiredDetailsStmt->execute();
        $expiredMembers = $expiredDetailsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($expiredMembers as $member) {
            logMessage("Expired: Member {$member['member_name']} with Coach {$member['coach_name']} - Type: {$member['rate_type']}");
        }
    }
    
    logMessage("Expiry check completed successfully. Total expired: $totalExpired");
    logMessage("Breakdown - Time: $timeExpiredCount, Session: $sessionExpiredCount, Date: $dateExpiredCount, Subscription: $subscriptionExpiredCount, End Date: $endDateExpiredCount");
    
    // Send summary email to admin (optional)
    if ($totalExpired > 0) {
        sendExpirySummaryEmail($totalExpired, $timeExpiredCount, $sessionExpiredCount, $dateExpiredCount, $expiredMembers ?? []);
    }
    
} catch (PDOException $e) {
    logMessage("ERROR - Database error during expiry check: " . $e->getMessage());
    exit(1);
} catch (Exception $e) {
    logMessage("ERROR - General error during expiry check: " . $e->getMessage());
    exit(1);
}

/**
 * Send summary email to admin about expired members
 */
function sendExpirySummaryEmail($totalExpired, $timeExpired, $sessionExpired, $dateExpired, $expiredMembers) {
    try {
        // Admin email configuration
        $adminEmail = 'admin@cnergy.site'; // Change this to your admin email
        $subject = "Daily Expiry Report - $totalExpired Members Expired";
        
        $message = "
        <h2>Daily Subscription Expiry Report</h2>
        <p><strong>Date:</strong> " . date('Y-m-d H:i:s') . "</p>
        
        <h3>Summary</h3>
        <ul>
            <li><strong>Total Expired:</strong> $totalExpired</li>
            <li><strong>Time-based (1 month):</strong> $timeExpired</li>
            <li><strong>Session count (0 sessions):</strong> $sessionExpired</li>
            <li><strong>Date-based (expired date):</strong> $dateExpired</li>
        </ul>
        
        <h3>Expired Members Details</h3>
        <table border='1' style='border-collapse: collapse; width: 100%;'>
            <tr>
                <th>Member Name</th>
                <th>Coach Name</th>
                <th>Rate Type</th>
                <th>Remaining Sessions</th>
                <th>Expires At</th>
            </tr>
        ";
        
        foreach ($expiredMembers as $member) {
            $message .= "
            <tr>
                <td>{$member['member_name']}</td>
                <td>{$member['coach_name']}</td>
                <td>{$member['rate_type']}</td>
                <td>{$member['remaining_sessions']}</td>
                <td>{$member['expires_at']}</td>
            </tr>
            ";
        }
        
        $message .= "</table>";
        
        // Send email using PHP's mail function
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: noreply@cnergy.site" . "\r\n";
        
        if (mail($adminEmail, $subject, $message, $headers)) {
            logMessage("Expiry summary email sent to admin");
        } else {
            logMessage("Failed to send expiry summary email");
        }
        
    } catch (Exception $e) {
        logMessage("Error sending expiry summary email: " . $e->getMessage());
    }
}

logMessage("Script execution completed");
?>
