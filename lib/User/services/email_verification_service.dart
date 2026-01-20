import 'dart:convert';
import 'package:http/http.dart' as http;

class EmailVerificationService {
  static const String baseUrl = 'https://api.cnergy.site/email_verification.php';

  // Send verification code to email
  static Future<Map<String, dynamic>> sendVerificationCode(String email, String userName) async {
    try {
      print('🔄 Sending verification code to: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=send_verification'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'email': email,
          'user_name': userName,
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
            'error': data['error'] ?? 'Failed to send verification code',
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
      print('❌ Error sending verification code: $e');
      return {
        'success': false,
        'error': 'Network error. Please check your connection.',
      };
    }
  }

  // Verify email with code
  static Future<Map<String, dynamic>> verifyEmail(String email, String code) async {
    try {
      print('🔄 Verifying email for: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=verify_email'),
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
            'user_name': data['user_name'],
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
      print('❌ Error verifying email: $e');
      return {
        'success': false,
        'error': 'Network error. Please check your connection.',
      };
    }
  }

  // Resend verification code
  static Future<Map<String, dynamic>> resendVerificationCode(String email, String userName) async {
    try {
      print('🔄 Resending verification code to: $email');
      
      final response = await http.post(
        Uri.parse('$baseUrl?action=resend_verification'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'email': email,
          'user_name': userName,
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
      print('❌ Error resending verification code: $e');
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
}





