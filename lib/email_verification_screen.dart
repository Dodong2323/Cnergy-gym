import 'dart:async';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter/services.dart';
import 'User/services/email_verification_service.dart';

class EmailVerificationScreen extends StatefulWidget {
  final String email;
  final String userName;
  final VoidCallback onVerificationSuccess;

  const EmailVerificationScreen({
    Key? key,
    required this.email,
    required this.userName,
    required this.onVerificationSuccess,
  }) : super(key: key);

  @override
  _EmailVerificationScreenState createState() => _EmailVerificationScreenState();
}

class _EmailVerificationScreenState extends State<EmailVerificationScreen>
    with TickerProviderStateMixin {
  final List<TextEditingController> _controllers = List.generate(6, (index) => TextEditingController());
  final List<FocusNode> _focusNodes = List.generate(6, (index) => FocusNode());
  
  bool _isLoading = false;
  bool _isResending = false;
  String? _errorMessage;
  String? _successMessage;
  
  Timer? _timer;
  int _countdown = 600; // 10 minutes in seconds
  
  late AnimationController _shakeController;
  late Animation<double> _shakeAnimation;

  @override
  void initState() {
    super.initState();
    _shakeController = AnimationController(
      duration: const Duration(milliseconds: 500),
      vsync: this,
    );
    _shakeAnimation = Tween(begin: 0.0, end: 10.0).animate(
      CurvedAnimation(parent: _shakeController, curve: Curves.elasticIn),
    );
    
    // Add focus listeners to update UI
    for (var node in _focusNodes) {
      node.addListener(() {
        setState(() {}); // Rebuild to update focus states
      });
    }
    
    _startCountdown();
    _sendInitialVerificationCode();
  }

  @override
  void dispose() {
    _timer?.cancel();
    _shakeController.dispose();
    for (var controller in _controllers) {
      controller.dispose();
    }
    for (var node in _focusNodes) {
      node.dispose();
    }
    super.dispose();
  }

  void _startCountdown() {
    _timer?.cancel();
    _countdown = 600; // Reset to 10 minutes
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_countdown > 0) {
        setState(() {
          _countdown--;
        });
      } else {
        timer.cancel();
      }
    });
  }

  String get _formattedCountdown {
    final minutes = _countdown ~/ 60;
    final seconds = _countdown % 60;
    return '${minutes.toString().padLeft(2, '0')}:${seconds.toString().padLeft(2, '0')}';
  }

  Future<void> _sendInitialVerificationCode() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result = await EmailVerificationService.sendVerificationCode(
        widget.email,
        widget.userName,
      );

      if (mounted) {
        setState(() {
          _isLoading = false;
          if (result['success']) {
            _successMessage = 'Verification code sent to ${widget.email}';
          } else {
            _errorMessage = result['error'];
          }
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = 'Failed to send verification code. Please try again.';
        });
      }
    }
  }

  Future<void> _verifyCode() async {
    final code = _controllers.map((c) => c.text).join();
    
    if (code.length != 6) {
      _showError('Please enter the complete 6-digit code');
      return;
    }

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result = await EmailVerificationService.verifyEmail(widget.email, code);

      if (mounted) {
        setState(() {
          _isLoading = false;
        });

        if (result['success']) {
          _showSuccess('Email verified successfully!');
          await Future.delayed(const Duration(seconds: 1));
          // Navigate back to registration screen first
          Navigator.of(context).pop();
          // Then call the success callback
          widget.onVerificationSuccess();
        } else {
          _showError(result['error']);
          _shakeController.forward().then((_) => _shakeController.reverse());
          _clearCode();
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
        _showError('Verification failed. Please try again.');
      }
    }
  }

  Future<void> _resendCode() async {
    if (_isResending) return;

    setState(() {
      _isResending = true;
      _errorMessage = null;
    });

    try {
      final result = await EmailVerificationService.resendVerificationCode(
        widget.email,
        widget.userName,
      );

      if (mounted) {
        setState(() {
          _isResending = false;
        });

        if (result['success']) {
          _showSuccess('New verification code sent!');
          _startCountdown();
          _clearCode();
        } else {
          _showError(result['error']);
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isResending = false;
        });
        _showError('Failed to resend code. Please try again.');
      }
    }
  }

  void _showError(String message) {
    setState(() {
      _errorMessage = message;
      _successMessage = null;
    });
  }

  void _showSuccess(String message) {
    setState(() {
      _successMessage = message;
      _errorMessage = null;
    });
  }

  void _clearCode() {
    for (var controller in _controllers) {
      controller.clear();
    }
    _focusNodes[0].requestFocus();
  }

  void _onCodeChanged(String value, int index) {
    if (value.isNotEmpty) {
      if (index < 5) {
        _focusNodes[index + 1].requestFocus();
      } else {
        // Auto-verify when all digits are entered
        _verifyCode();
      }
    }
  }

  void _onBackspace(int index) {
    if (index > 0) {
      _controllers[index - 1].clear();
      _focusNodes[index - 1].requestFocus();
    }
  }

  @override
  Widget build(BuildContext context) {
    final screenHeight = MediaQuery.of(context).size.height;
    final screenWidth = MediaQuery.of(context).size.width;
    final isSmallScreen = screenHeight < 700;
    final isThinScreen = screenWidth < 400;

    return Scaffold(
      backgroundColor: const Color(0xFF0F0F0F),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(isSmallScreen ? 16 : 24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SizedBox(height: isSmallScreen ? 20 : 40),
              
              // Back Button
              GestureDetector(
                onTap: () => Navigator.of(context).pop(),
                child: Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFF2D2D2D),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: const Color(0xFF4ECDC4).withOpacity(0.3),
                      width: 1,
                    ),
                  ),
                  child: const Icon(
                    Icons.arrow_back,
                    color: Color(0xFF4ECDC4),
                    size: 20,
                  ),
                ),
              ),
              
              SizedBox(height: isSmallScreen ? 32 : 48),
              
              // Header Section
              Center(
                child: Column(
                  children: [
                    // Email Icon
                    Container(
                      padding: EdgeInsets.all(isSmallScreen ? 16 : 20),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [Color(0xFF4ECDC4), Color(0xFF44A08D)],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.circular(isSmallScreen ? 16 : 20),
                      ),
                      child: Icon(
                        Icons.email_outlined,
                        color: Colors.white,
                        size: isSmallScreen ? 32 : 40,
                      ),
                    ),
                    
                    SizedBox(height: isSmallScreen ? 24 : 32),
                    
                    // Title
                    Text(
                      'Verify Your Email',
                      style: GoogleFonts.poppins(
                        fontSize: isSmallScreen ? 24 : 28,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                      ),
                      textAlign: TextAlign.center,
                    ),
                    
                    SizedBox(height: isSmallScreen ? 8 : 12),
                    
                    // Subtitle
                    Text(
                      'We sent a 6-digit code to',
                      style: GoogleFonts.poppins(
                        fontSize: isSmallScreen ? 14 : 16,
                        color: Colors.grey[400],
                      ),
                      textAlign: TextAlign.center,
                    ),
                    
                    SizedBox(height: 4),
                    
                    // Email Address
                    Text(
                      widget.email,
                      style: GoogleFonts.poppins(
                        fontSize: isSmallScreen ? 14 : 16,
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFF4ECDC4),
                      ),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ),
              ),
              
              SizedBox(height: isSmallScreen ? 32 : 48),
              
              // OTP Input Section
              AnimatedBuilder(
                animation: _shakeAnimation,
                builder: (context, child) {
                  return Transform.translate(
                    offset: Offset(_shakeAnimation.value, 0),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                      children: List.generate(6, (index) {
                        return Container(
                          width: isThinScreen ? 45 : 52,
                          height: isThinScreen ? 52 : 60,
                          decoration: BoxDecoration(
                            // Much better contrast backgrounds
                            color: _focusNodes[index].hasFocus 
                                ? Colors.white  // White when focused
                                : _controllers[index].text.isNotEmpty
                                    ? const Color(0xFF2D2D2D)  // Dark when filled
                                    : const Color(0xFF4A4A4A),  // Medium grey when empty
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: _controllers[index].text.isNotEmpty
                                  ? const Color(0xFF4ECDC4)
                                  : _focusNodes[index].hasFocus
                                      ? const Color(0xFF4ECDC4)
                                      : Colors.grey[500]!,
                              width: 2,
                            ),
                            boxShadow: _focusNodes[index].hasFocus
                                ? [
                                    BoxShadow(
                                      color: const Color(0xFF4ECDC4).withOpacity(0.4),
                                      blurRadius: 12,
                                      spreadRadius: 2,
                                    )
                                  ]
                                : _controllers[index].text.isNotEmpty
                                    ? [
                                        BoxShadow(
                                          color: const Color(0xFF4ECDC4).withOpacity(0.2),
                                          blurRadius: 6,
                                          spreadRadius: 1,
                                        )
                                      ]
                                    : null,
                          ),
                          child: Stack(
                            children: [
                              // Invisible TextField for input handling
                              Positioned.fill(
                                child: TextField(
                                  controller: _controllers[index],
                                  focusNode: _focusNodes[index],
                                  textAlign: TextAlign.center,
                                  keyboardType: TextInputType.number,
                                  maxLength: 1,
                                  style: const TextStyle(
                                    color: Colors.transparent, // Make text invisible
                                  ),
                                  decoration: const InputDecoration(
                                    counterText: '',
                                    border: InputBorder.none,
                                    contentPadding: EdgeInsets.zero,
                                  ),
                                  inputFormatters: [
                                    FilteringTextInputFormatter.digitsOnly,
                                  ],
                                  onChanged: (value) => _onCodeChanged(value, index),
                                  onTap: () {
                                    if (_controllers[index].text.isNotEmpty) {
                                      _controllers[index].selection = TextSelection.fromPosition(
                                        TextPosition(offset: _controllers[index].text.length),
                                      );
                                    }
                                  },
                                ),
                              ),
                              // Visible text display
                              Center(
                                child: Text(
                                  _controllers[index].text.isNotEmpty 
                                      ? _controllers[index].text 
                                      : (_focusNodes[index].hasFocus ? '' : '0'),
                                  style: GoogleFonts.poppins(
                                    fontSize: isThinScreen ? 20 : 24,
                                    fontWeight: FontWeight.bold,
                                    color: _focusNodes[index].hasFocus
                                        ? Colors.black  // Black text on white background when focused
                                        : _controllers[index].text.isNotEmpty
                                            ? const Color(0xFF4ECDC4)  // Bright cyan text when filled
                                            : Colors.grey[400],  // Grey hint when empty
                                  ),
                                ),
                              ),
                            ],
                          ),
                        );
                      }),
                    ),
                  );
                },
              ),
              
              SizedBox(height: isSmallScreen ? 24 : 32),
              
              // Countdown Timer
              if (_countdown > 0)
                Center(
                  child: Text(
                    'Code expires in $_formattedCountdown',
                    style: GoogleFonts.poppins(
                      fontSize: isSmallScreen ? 12 : 14,
                      color: Colors.grey[500],
                    ),
                  ),
                ),
              
              SizedBox(height: isSmallScreen ? 16 : 24),
              
              // Error/Success Messages
              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.red.withOpacity(0.1),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: Colors.red.withOpacity(0.3),
                      width: 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.error_outline,
                        color: Colors.red,
                        size: 16,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          _errorMessage!,
                          style: GoogleFonts.poppins(
                            fontSize: 14,
                            color: Colors.red,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
              ],
              
              if (_successMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.green.withOpacity(0.1),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: Colors.green.withOpacity(0.3),
                      width: 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.check_circle_outline,
                        color: Colors.green,
                        size: 16,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          _successMessage!,
                          style: GoogleFonts.poppins(
                            fontSize: 14,
                            color: Colors.green,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
              ],
              
              // Verify Button
              SizedBox(
                width: double.infinity,
                height: isSmallScreen ? 48 : 56,
                child: ElevatedButton(
                  onPressed: _isLoading ? null : _verifyCode,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF4ECDC4),
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  child: _isLoading
                      ? SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                          ),
                        )
                      : Text(
                          'Verify Email',
                          style: GoogleFonts.poppins(
                            fontSize: isSmallScreen ? 14 : 16,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                ),
              ),
              
              SizedBox(height: isSmallScreen ? 16 : 24),
              
              // Resend Code Button
              Center(
                child: TextButton(
                  onPressed: _isResending ? null : _resendCode,
                  child: _isResending
                      ? Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            SizedBox(
                              height: 16,
                              width: 16,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                valueColor: AlwaysStoppedAnimation<Color>(
                                  const Color(0xFF4ECDC4),
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              'Sending...',
                              style: GoogleFonts.poppins(
                                color: const Color(0xFF4ECDC4),
                                fontSize: isSmallScreen ? 14 : 16,
                              ),
                            ),
                          ],
                        )
                      : RichText(
                          text: TextSpan(
                            text: "Didn't receive the code? ",
                            style: GoogleFonts.poppins(
                              color: Colors.grey[400],
                              fontSize: isSmallScreen ? 14 : 16,
                            ),
                            children: [
                              TextSpan(
                                text: 'Resend',
                                style: GoogleFonts.poppins(
                                  color: const Color(0xFF4ECDC4),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
