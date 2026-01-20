import 'dart:convert';
import 'package:http/http.dart' as http;

class PasswordRecoveryService {
  static const String baseUrl = 'https://api.cnergy.site/password_recovery.php';

  // Send reset code to email
  static Future<Map<String, dynamic>> sendResetCode(String email) async {
    try {
      print('🔄 Sending reset code to: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=send_reset_code'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'email': email,
        }),
      );

      print('📡 Response status: ${response.statusCode}');
      print('📄 Response body: ${response.body}');

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          return {
            'success': true,
            'message': data['message'],
            'email': data['email'],
            'expires_in_minutes': data['expires_in_minutes'],
          };
        } else {
          return {
            'success': false,
            'error': data['error'] ?? 'Failed to send reset code',
          };
        }
      } else {
        final errorData = json.decode(response.body);
        return {
          'success': false,
          'error': errorData['error'] ?? 'Server error occurred',
        };
      }
    } catch (e) {
      print('❌ Error sending reset code: $e');
      return {
        'success': false,
        'error': 'Network error. Please check your connection.',
      };
    }
  }

  // Verify reset code
  static Future<Map<String, dynamic>> verifyResetCode(String email, String code) async {
    try {
      print('🔄 Verifying reset code for: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=verify_reset_code'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'email': email,
          'code': code,
        }),
      );

      print('📡 Response status: ${response.statusCode}');
      print('📄 Response body: ${response.body}');

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          return {
            'success': true,
            'message': data['message'],
            'reset_token_id': data['reset_token_id'],
            'user_id': data['user_id'],
          };
        } else {
          return {
            'success': false,
            'error': data['error'] ?? 'Invalid verification code',
          };
        }
      } else {
        final errorData = json.decode(response.body);
        return {
          'success': false,
          'error': errorData['error'] ?? 'Invalid or expired code',
        };
      }
    } catch (e) {
      print('❌ Error verifying reset code: $e');
      return {
        'success': false,
        'error': 'Network error. Please check your connection.',
      };
    }
  }

  // Reset password
  static Future<Map<String, dynamic>> resetPassword(
    String email, 
    String code, 
    String newPassword, 
    String confirmPassword
  ) async {
    try {
      print('🔄 Resetting password for: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=reset_password'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'email': email,
          'code': code,
          'new_password': newPassword,
          'confirm_password': confirmPassword,
        }),
      );

      print('📡 Response status: ${response.statusCode}');
      print('📄 Response body: ${response.body}');

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          return {
            'success': true,
            'message': data['message'],
          };
        } else {
          return {
            'success': false,
            'error': data['error'] ?? 'Failed to reset password',
          };
        }
      } else {
        final errorData = json.decode(response.body);
        return {
          'success': false,
          'error': errorData['error'] ?? 'Failed to reset password',
        };
      }
    } catch (e) {
      print('❌ Error resetting password: $e');
      return {
        'success': false,
        'error': 'Network error. Please check your connection.',
      };
    }
  }

  // Resend reset code
  static Future<Map<String, dynamic>> resendResetCode(String email) async {
    try {
      print('🔄 Resending reset code to: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=resend_code'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'email': email,
        }),
      );

      print('📡 Response status: ${response.statusCode}');
      print('📄 Response body: ${response.body}');

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          return {
            'success': true,
            'message': data['message'],
          };
        } else {
          return {
            'success': false,
            'error': data['error'] ?? 'Failed to resend code',
          };
        }
      } else {
        final errorData = json.decode(response.body);
        return {
          'success': false,
          'error': errorData['error'] ?? 'Failed to resend code',
        };
      }
    } catch (e) {
      print('❌ Error resending reset code: $e');
      return {
        'success': false,
        'error': 'Network error. Please check your connection.',
      };
    }
  }

  // Validate email format
  static bool isValidEmail(String email) {
    return RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$').hasMatch(email);
  }

  // Validate password strength
  static Map<String, dynamic> validatePassword(String password) {
    List<String> errors = [];
    
    if (password.length < 8) {
      errors.add('Password must be at least 8 characters long');
    }
    
    if (!password.contains(RegExp(r'[A-Z]'))) {
      errors.add('Password must contain at least one uppercase letter');
    }
    
    if (!password.contains(RegExp(r'[a-z]'))) {
      errors.add('Password must contain at least one lowercase letter');
    }
    
    if (!password.contains(RegExp(r'[0-9]'))) {
      errors.add('Password must contain at least one number');
    }
    
    return {
      'isValid': errors.isEmpty,
      'errors': errors,
      'strength': _calculatePasswordStrength(password),
    };
  }

  static String _calculatePasswordStrength(String password) {
    int score = 0;
    
    if (password.length >= 8) score++;
    if (password.length >= 12) score++;
    if (password.contains(RegExp(r'[A-Z]'))) score++;
    if (password.contains(RegExp(r'[a-z]'))) score++;
    if (password.contains(RegExp(r'[0-9]'))) score++;
    if (password.contains(RegExp(r'[!@#$%^&*(),.?":{}|<>]'))) score++;
    
    if (score <= 2) return 'Weak';
    if (score <= 4) return 'Medium';
    return 'Strong';
  }
}





