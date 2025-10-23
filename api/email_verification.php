<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = "localhost";
$dbname = "u773938685_cnergydb";
$username = "u773938685_archh29";
$password = "Gwapoko385@";

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Function to send JSON response
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Function to send error response
function sendError($message, $statusCode = 400) {
    http_response_code($statusCode);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit();
}

// Function to generate OTP
function generateOTP($length = 6) {
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

// Include email service
require_once 'email_service.php';

// Function to create HTML email template for email verification
function createEmailVerificationHTML($userName, $otp, $expiresInMinutes) {
    $currentYear = date('Y');
    
    return "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Email Verification - CNERGY GYM</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333333; background-color: #f8f9fa; }
            .email-container { max-width: 600px; margin: 0 auto; background-color: #ffffff; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
            .header { background: linear-gradient(135deg, #FF6B35 0%, #FF8E53 100%); padding: 40px 30px; text-align: center; }
            .logo h1 { color: #ffffff; font-size: 32px; font-weight: 700; margin-bottom: 8px; letter-spacing: 2px; }
            .logo p { color: #ffffff; font-size: 16px; opacity: 0.95; margin: 0; }
            .verification-badge { display: inline-block; background: rgba(255, 255, 255, 0.2); color: #ffffff; padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-top: 16px; }
            .content { padding: 40px 30px; }
            .verify-section { text-align: center; margin-bottom: 40px; }
            .verify-icon { font-size: 64px; margin-bottom: 20px; }
            .verify-title { font-size: 28px; font-weight: 600; color: #2c3e50; margin-bottom: 16px; }
            .verify-subtitle { font-size: 18px; color: #7f8c8d; margin-bottom: 24px; }
            .verify-message { font-size: 16px; color: #34495e; line-height: 1.7; max-width: 500px; margin: 0 auto; }
            .otp-card { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 12px; padding: 32px 24px; margin: 32px 0; border-left: 4px solid #FF6B35; text-align: center; }
            .otp-card h3 { color: #FF6B35; font-size: 18px; font-weight: 600; margin-bottom: 20px; }
            .otp-code { background: #ffffff; border: 2px solid #FF6B35; border-radius: 12px; padding: 20px; margin: 20px 0; font-size: 36px; font-weight: 700; letter-spacing: 8px; color: #2c3e50; font-family: 'Courier New', monospace; }
            .expiry-info { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 12px 16px; margin: 20px 0; color: #856404; font-size: 14px; font-weight: 500; }
            .footer { background: #2c3e50; color: #ecf0f1; text-align: center; padding: 32px 30px; }
            .footer-brand { font-size: 20px; font-weight: 700; margin-bottom: 8px; }
            .footer-copyright { font-size: 12px; opacity: 0.6; margin-bottom: 8px; }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <div class='logo'>
                    <h1>CNERGY GYM</h1>
                    <p>Transform Your Fitness Journey</p>
                    <div class='verification-badge'>Email Verification</div>
                </div>
            </div>
            <div class='content'>
                <div class='verify-section'>
                    <div class='verify-icon'>📧</div>
                    <h2 class='verify-title'>Verify Your Email Address</h2>
                    <p class='verify-subtitle'>Complete your account registration</p>
                    <p class='verify-message'>
                        Hi " . htmlspecialchars($userName) . "! Welcome to CNERGY GYM! 
                        To complete your account registration, please verify your email address using the code below.
                    </p>
                </div>
                <div class='otp-card'>
                    <h3>Your Verification Code</h3>
                    <div class='otp-code'>" . $otp . "</div>
                    <div class='expiry-info'>
                        ⏰ This code expires in " . $expiresInMinutes . " minutes
                    </div>
                    <p style='color: #7f8c8d; font-size: 14px; margin-top: 16px;'>
                        Enter this code in the CNERGY GYM app to verify your email and activate your account.
                    </p>
                </div>
            </div>
            <div class='footer'>
                <div class='footer-brand'>CNERGY GYM</div>
                <div class='footer-copyright'>&copy; $currentYear CNERGY GYM. All rights reserved.</div>
            </div>
        </div>
    </body>
    </html>";
}

// Function to send verification email
function sendVerificationEmail($to, $userName, $otp, $expiresInMinutes = 10) {
    try {
        $emailService = new EmailService();
        
        $subject = "Verify Your Email - CNERGY GYM";
        $htmlBody = createEmailVerificationHTML($userName, $otp, $expiresInMinutes);
        $textBody = "
        CNERGY GYM - EMAIL VERIFICATION
        ===============================
        
        Hi $userName!
        
        Welcome to CNERGY GYM! To complete your registration, please verify your email address.
        
        Your verification code: $otp
        
        This code expires in $expiresInMinutes minutes.
        
        Enter this code in the CNERGY GYM app to activate your account.
        
        If you didn't create this account, please ignore this email.
        
        Best regards,
        CNERGY GYM Team
        ";
        
        // Use reflection to access private method (same as password recovery)
        $reflection = new ReflectionClass($emailService);
        $method = $reflection->getMethod('createEmailHeaders');
        $method->setAccessible(true);
        $emailData = $method->invoke($emailService, $to, $userName, $htmlBody, $textBody);
        
        $success = mail($to, $subject, $emailData['message'], $emailData['headers']);
        
        if ($success) {
            error_log("Email verification sent successfully to: " . $to);
            return true;
        } else {
            error_log("Failed to send email verification to: " . $to);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Email verification sending failed to " . $to . ": " . $e->getMessage());
        return false;
    }
}

try {
    // Database connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Get action from request
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    // Get input data
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        $input = $_POST;
    }

    switch ($action) {
        case 'send_verification':
            $email = $input['email'] ?? '';
            $userName = $input['user_name'] ?? '';
            
            if (empty($email) || empty($userName)) {
                sendError('Email and user name are required', 400);
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                sendError('Invalid email format', 400);
            }
            
            // Generate OTP
            $otp = generateOTP(6);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes')); // OTP expires in 10 minutes
            
            error_log("=== SENDING VERIFICATION CODE ===");
            error_log("Email: " . $email);
            error_log("Generated OTP: " . $otp);
            error_log("Expires at: " . $expiresAt);
            
            // Create table if not exists
            $createTableQuery = "
                CREATE TABLE IF NOT EXISTS email_verification_tokens (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) NOT NULL,
                    user_name VARCHAR(255) NOT NULL,
                    token VARCHAR(10) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_email (email),
                    INDEX idx_token (token),
                    INDEX idx_expires (expires_at)
                )
            ";
            $pdo->exec($createTableQuery);
            
            // Delete any existing unused tokens for this email
            $deleteStmt = $pdo->prepare("DELETE FROM email_verification_tokens WHERE email = ? AND used = 0");
            $deleteStmt->execute([$email]);
            
            // Insert new token
            $insertStmt = $pdo->prepare("
                INSERT INTO email_verification_tokens (email, user_name, token, expires_at) 
                VALUES (?, ?, ?, ?)
            ");
            $insertStmt->execute([$email, $userName, $otp, $expiresAt]);
            
            $insertedId = $pdo->lastInsertId();
            error_log("Token inserted with ID: " . $insertedId);
            
            // Send email
            $emailSent = sendVerificationEmail($email, $userName, $otp, 10);
            
            if ($emailSent) {
                sendResponse([
                    'success' => true,
                    'message' => 'Verification code sent to your email',
                    'email' => $email,
                    'expires_in_minutes' => 10
                ]);
            } else {
                sendError('Failed to send verification email. Please try again later.', 500);
            }
            break;
            
        case 'verify_email':
            $email = $input['email'] ?? '';
            $code = $input['code'] ?? '';
            
            error_log("=== EMAIL VERIFICATION DEBUG ===");
            error_log("Email: " . $email);
            error_log("Code: " . $code);
            
            if (empty($email) || empty($code)) {
                error_log("Missing email or code");
                sendError('Email and verification code are required', 400);
            }
            
            // First, let's check what tokens exist for this email
            $debugStmt = $pdo->prepare("
                SELECT id, token, expires_at, used, created_at, 
                       (expires_at > NOW()) as not_expired,
                       TIMESTAMPDIFF(MINUTE, NOW(), expires_at) as minutes_remaining
                FROM email_verification_tokens 
                WHERE email = ?
                ORDER BY created_at DESC
            ");
            $debugStmt->execute([$email]);
            $allTokens = $debugStmt->fetchAll();
            
            error_log("All tokens for email " . $email . ": " . json_encode($allTokens));
            
            // Check if code is valid and not expired
            $tokenStmt = $pdo->prepare("
                SELECT id, user_name, token, expires_at, used,
                       (expires_at > NOW()) as not_expired,
                       TIMESTAMPDIFF(MINUTE, NOW(), expires_at) as minutes_remaining
                FROM email_verification_tokens 
                WHERE email = ? AND token = ? AND expires_at > NOW() AND used = 0
            ");
            $tokenStmt->execute([$email, $code]);
            $token = $tokenStmt->fetch();
            
            error_log("Token query result: " . json_encode($token));
            
            if (!$token) {
                // Let's check if the token exists but is expired or used
                $checkStmt = $pdo->prepare("
                    SELECT id, token, expires_at, used, 
                           (expires_at > NOW()) as not_expired,
                           TIMESTAMPDIFF(MINUTE, NOW(), expires_at) as minutes_remaining
                    FROM email_verification_tokens 
                    WHERE email = ? AND token = ?
                ");
                $checkStmt->execute([$email, $code]);
                $existingToken = $checkStmt->fetch();
                
                error_log("Existing token check: " . json_encode($existingToken));
                
                if ($existingToken) {
                    if ($existingToken['used'] == 1) {
                        error_log("Token already used");
                        sendError('Verification code has already been used', 400);
                    } else if ($existingToken['not_expired'] == 0) {
                        error_log("Token expired");
                        sendError('Verification code has expired. Please request a new one.', 400);
                    }
                } else {
                    error_log("Token not found");
                    sendError('Invalid verification code', 400);
                }
            }
            
            // Mark token as used
            $markUsedStmt = $pdo->prepare("UPDATE email_verification_tokens SET used = 1 WHERE id = ?");
            $markUsedStmt->execute([$token['id']]);
            
            error_log("Email verification successful for: " . $email);
            
            sendResponse([
                'success' => true,
                'message' => 'Email verified successfully',
                'user_name' => $token['user_name']
            ]);
            break;
            
        case 'resend_verification':
            $email = $input['email'] ?? '';
            $userName = $input['user_name'] ?? '';
            
            if (empty($email) || empty($userName)) {
                sendError('Email and user name are required', 400);
            }
            
            // Check if there's a recent request (prevent spam)
            $recentStmt = $pdo->prepare("
                SELECT created_at FROM email_verification_tokens 
                WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                ORDER BY created_at DESC LIMIT 1
            ");
            $recentStmt->execute([$email]);
            $recent = $recentStmt->fetch();
            
            if ($recent) {
                sendError('Please wait at least 1 minute before requesting a new code', 429);
            }
            
            // Generate new OTP
            $otp = generateOTP(6);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            
            // Delete existing unused tokens
            $deleteStmt = $pdo->prepare("DELETE FROM email_verification_tokens WHERE email = ? AND used = 0");
            $deleteStmt->execute([$email]);
            
            // Insert new token
            $insertStmt = $pdo->prepare("
                INSERT INTO email_verification_tokens (email, user_name, token, expires_at) 
                VALUES (?, ?, ?, ?)
            ");
            $insertStmt->execute([$email, $userName, $otp, $expiresAt]);
            
            // Send email
            $emailSent = sendVerificationEmail($email, $userName, $otp, 10);
            
            if ($emailSent) {
                sendResponse([
                    'success' => true,
                    'message' => 'New verification code sent to your email'
                ]);
            } else {
                sendError('Failed to send verification email. Please try again later.', 500);
            }
            break;
            
        case 'debug_tokens':
            // Debug endpoint to check tokens (remove in production)
            $email = $input['email'] ?? '';
            
            if (empty($email)) {
                sendError('Email is required for debug', 400);
            }
            
            $debugStmt = $pdo->prepare("
                SELECT id, email, user_name, token, expires_at, used, created_at,
                       (expires_at > NOW()) as not_expired,
                       TIMESTAMPDIFF(MINUTE, NOW(), expires_at) as minutes_remaining
                FROM email_verification_tokens 
                WHERE email = ?
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $debugStmt->execute([$email]);
            $tokens = $debugStmt->fetchAll();
            
            sendResponse([
                'success' => true,
                'email' => $email,
                'tokens' => $tokens,
                'current_time' => date('Y-m-d H:i:s')
            ]);
            break;
            
        default:
            sendError('Invalid action', 400);
            break;
    }

} catch(PDOException $e) {
    error_log('Database error in email_verification.php: ' . $e->getMessage());
    sendError('Database error: ' . $e->getMessage(), 500);
} catch(Exception $e) {
    error_log('Server error in email_verification.php: ' . $e->getMessage());
    sendError('Server error: ' . $e->getMessage(), 500);
}
?>
