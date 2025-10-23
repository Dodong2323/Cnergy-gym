<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database configuration
$host = "localhost";
$dbname = "u773938685_cnergydb";
$username = "u773938685_archh29";
$password = "Gwapoko385@";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get-profile':
        if ($method === 'GET' && isset($_GET['coach_id'])) {
            getCoachProfile($pdo, (int)$_GET['coach_id']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Coach ID required']);
        }
        break;
        
    case 'get-ratings':
        if ($method === 'GET' && isset($_GET['coach_id'])) {
            getCoachRatings($pdo, (int)$_GET['coach_id']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Coach ID required']);
        }
        break;
        
    case 'get-members-count':
        if ($method === 'GET' && isset($_GET['coach_id'])) {
            getCoachMembersCount($pdo, (int)$_GET['coach_id']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Coach ID required']);
        }
        break;
        
    case 'get-feedback':
        if ($method === 'GET' && isset($_GET['coach_id'])) {
            getCoachFeedback($pdo, (int)$_GET['coach_id']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Coach ID required']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getCoachProfile($pdo, $coachId) {
    try {
        error_log("Getting coach profile for ID: $coachId");
        
        // Get basic coach information
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                u.fname,
                u.mname,
                u.lname,
                u.email,
                u.bday,
                u.gender_id,
                u.created_at,
                c.specialty,
                c.bio,
                c.monthly_rate,
                c.session_package_rate,
                c.session_package_count,
                c.per_session_rate,
                c.rating,
                c.total_clients,
                c.is_available,
                c.experience,
                c.image_url,
                c.certifications
            FROM user u
            LEFT JOIN coaches c ON u.id = c.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$coachId]);
        $coach = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$coach) {
            echo json_encode(['success' => false, 'message' => 'Coach not found']);
            return;
        }
        
        // Get members count
        $membersCount = getCoachMembersCountData($pdo, $coachId);
        
        // Get average rating
        $ratingData = getCoachRatingData($pdo, $coachId);
        
        // Get recent feedback
        $feedbackData = getCoachFeedbackData($pdo, $coachId);
        
        $profile = [
            'id' => $coach['id'],
            'fname' => $coach['fname'],
            'mname' => $coach['mname'],
            'lname' => $coach['lname'],
            'email' => $coach['email'],
            'bday' => $coach['bday'],
            'gender_id' => $coach['gender_id'],
            'created_at' => $coach['created_at'],
            'specialty' => $coach['specialty'] ?? 'General Fitness',
            'bio' => $coach['bio'] ?? 'Experienced fitness coach dedicated to helping clients achieve their goals.',
            'monthly_rate' => (float)($coach['monthly_rate'] ?? 0.0),
            'session_package_rate' => (float)($coach['session_package_rate'] ?? 0.0),
            'session_package_count' => (int)($coach['session_package_count'] ?? 0),
            'per_session_rate' => (float)($coach['per_session_rate'] ?? 0.0),
            'rating' => $ratingData['average_rating'],
            'total_ratings' => $ratingData['total_ratings'],
            'total_clients' => (int)($coach['total_clients'] ?? 0),
            'is_available' => (bool)($coach['is_available'] ?? true),
            'experience' => $coach['experience'] ?? '3+ years',
            'image_url' => $coach['image_url'] ?? '',
            'certifications' => json_decode($coach['certifications'] ?? '[]', true),
            'members_count' => $membersCount,
            'recent_feedback' => $feedbackData
        ];
        
        echo json_encode([
            'success' => true,
            'profile' => $profile
        ]);
        
    } catch (PDOException $e) {
        error_log("ERROR - Get coach profile failed: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching coach profile: ' . $e->getMessage()
        ]);
    }
}

function getCoachMembersCountData($pdo, $coachId) {
    try {
        // Get active members count
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as active_members
            FROM coach_member_list 
            WHERE coach_id = ? 
            AND status = 'active' 
            AND coach_approval = 'approved' 
            AND staff_approval = 'approved'
        ");
        $stmt->execute([$coachId]);
        $activeMembers = $stmt->fetch(PDO::FETCH_ASSOC)['active_members'];
        
        // Get total members ever assigned
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total_members
            FROM coach_member_list 
            WHERE coach_id = ?
        ");
        $stmt->execute([$coachId]);
        $totalMembers = $stmt->fetch(PDO::FETCH_ASSOC)['total_members'];
        
        // Get pending requests
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as pending_requests
            FROM coach_member_list 
            WHERE coach_id = ? 
            AND (coach_approval = 'pending' OR staff_approval = 'pending')
        ");
        $stmt->execute([$coachId]);
        $pendingRequests = $stmt->fetch(PDO::FETCH_ASSOC)['pending_requests'];
        
        return [
            'active' => (int)$activeMembers,
            'total' => (int)$totalMembers,
            'pending' => (int)$pendingRequests
        ];
        
    } catch (PDOException $e) {
        error_log("ERROR - Get members count failed: " . $e->getMessage());
        return [
            'active' => 0,
            'total' => 0,
            'pending' => 0
        ];
    }
}

function getCoachRatingData($pdo, $coachId) {
    try {
        // Check if there's a rating in the coaches table
        $stmt = $pdo->prepare("
            SELECT rating, total_clients
            FROM coaches 
            WHERE user_id = ?
        ");
        $stmt->execute([$coachId]);
        $coachData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $averageRating = (float)($coachData['rating'] ?? 4.5);
        $totalRatings = (int)($coachData['total_clients'] ?? 0);
        
        // Mock rating distribution (in real implementation, calculate from ratings table)
        $ratingDistribution = [
            '5' => max(0, (int)($totalRatings * 0.6)),
            '4' => max(0, (int)($totalRatings * 0.25)),
            '3' => max(0, (int)($totalRatings * 0.1)),
            '2' => max(0, (int)($totalRatings * 0.03)),
            '1' => max(0, (int)($totalRatings * 0.02))
        ];
        
        return [
            'average_rating' => $averageRating,
            'total_ratings' => $totalRatings,
            'rating_distribution' => $ratingDistribution
        ];
        
    } catch (PDOException $e) {
        error_log("ERROR - Get rating data failed: " . $e->getMessage());
        return [
            'average_rating' => 0.0,
            'total_ratings' => 0,
            'rating_distribution' => ['5' => 0, '4' => 0, '3' => 0, '2' => 0, '1' => 0]
        ];
    }
}

function getCoachFeedbackData($pdo, $coachId) {
    try {
        // For now, we'll return mock feedback data
        // In a real implementation, you would have a coach_feedback table
        
        $mockFeedback = [
            [
                'id' => 1,
                'member_name' => 'John Doe',
                'rating' => 5,
                'comment' => 'Excellent coach! Very knowledgeable and motivating. Helped me achieve my fitness goals.',
                'created_at' => '2024-10-01 10:30:00'
            ],
            [
                'id' => 2,
                'member_name' => 'Jane Smith',
                'rating' => 4,
                'comment' => 'Great trainer with personalized workout plans. Very patient and encouraging.',
                'created_at' => '2024-09-28 14:15:00'
            ],
            [
                'id' => 3,
                'member_name' => 'Mike Johnson',
                'rating' => 5,
                'comment' => 'Outstanding coach! Professional, punctual, and results-driven. Highly recommended!',
                'created_at' => '2024-09-25 09:45:00'
            ]
        ];
        
        return $mockFeedback;
        
    } catch (PDOException $e) {
        error_log("ERROR - Get feedback data failed: " . $e->getMessage());
        return [];
    }
}

function getCoachMembersCount($pdo, $coachId) {
    try {
        $membersData = getCoachMembersCountData($pdo, $coachId);
        
        echo json_encode([
            'success' => true,
            'members_count' => $membersData
        ]);
        
    } catch (PDOException $e) {
        error_log("ERROR - Get members count failed: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching members count: ' . $e->getMessage()
        ]);
    }
}

function getCoachRatings($pdo, $coachId) {
    try {
        $ratingData = getCoachRatingData($pdo, $coachId);
        
        echo json_encode([
            'success' => true,
            'ratings' => $ratingData
        ]);
        
    } catch (PDOException $e) {
        error_log("ERROR - Get ratings failed: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching ratings: ' . $e->getMessage()
        ]);
    }
}

function getCoachFeedback($pdo, $coachId) {
    try {
        $feedbackData = getCoachFeedbackData($pdo, $coachId);
        
        echo json_encode([
            'success' => true,
            'feedback' => $feedbackData
        ]);
        
    } catch (PDOException $e) {
        error_log("ERROR - Get feedback failed: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching feedback: ' . $e->getMessage()
        ]);
    }
}
?>




