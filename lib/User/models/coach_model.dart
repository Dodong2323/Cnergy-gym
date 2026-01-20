import 'dart:convert';

class CoachModel {
  final int id;
  final String name;
  final String specialty;
  final String experience;
  final double rating;
  final int totalClients;
  final String bio;
  final String imageUrl;
  final bool isAvailable;
  final double hourlyRate;
  final double? monthlyRate;
  final double? sessionPackageRate;
  final int? sessionPackageCount;
  final List<String> certifications;

  CoachModel({
    required this.id,
    required this.name,
    required this.specialty,
    required this.experience,
    required this.rating,
    required this.totalClients,
    required this.bio,
    required this.imageUrl,
    required this.isAvailable,
    required this.hourlyRate,
    this.monthlyRate,
    this.sessionPackageRate,
    this.sessionPackageCount,
    required this.certifications,
  });

  factory CoachModel.fromJson(Map<String, dynamic> data) {
    // Safely parse certifications
    List<String> certifications = [];
    if (data['certifications'] != null) {
      if (data['certifications'] is List) {
        certifications = List<String>.from(data['certifications']);
      } else if (data['certifications'] is String) {
        try {
          final parsed = json.decode(data['certifications']);
          if (parsed is List) {
            certifications = List<String>.from(parsed);
          }
        } catch (e) {
          certifications = ['CPT', 'Fitness Trainer'];
        }
      }
    }
    
    return CoachModel(
      id: int.tryParse(data['id']?.toString() ?? '0') ?? 0,
      name: data['name']?.toString() ?? 'Unknown Coach',
      specialty: data['specialty']?.toString() ?? 'General Fitness',
      experience: data['experience']?.toString() ?? '3+ years',
      rating: double.tryParse(data['rating']?.toString() ?? '0.0') ?? 0.0,
      totalClients: int.tryParse(data['total_clients']?.toString() ?? '0') ?? 0,
      bio: data['bio']?.toString() ?? 'Experienced fitness coach dedicated to helping clients achieve their goals.',
      imageUrl: data['image_url']?.toString() ?? '',
      isAvailable: data['is_available'] == true || data['is_available'] == 1,
      hourlyRate: double.tryParse(data['hourly_rate']?.toString() ?? '0.0') ?? 0.0,
      monthlyRate: data['monthly_rate'] != null ? double.tryParse(data['monthly_rate'].toString()) : null,
      sessionPackageRate: data['session_package_rate'] != null ? double.tryParse(data['session_package_rate'].toString()) : null,
      sessionPackageCount: data['session_package_count'] != null ? int.tryParse(data['session_package_count'].toString()) : null,
      certifications: certifications.isNotEmpty ? certifications : ['CPT', 'Fitness Trainer'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'specialty': specialty,
      'experience': experience,
      'rating': rating,
      'total_clients': totalClients,
      'bio': bio,
      'image_url': imageUrl,
      'is_available': isAvailable,
      'hourly_rate': hourlyRate,
      'monthly_rate': monthlyRate,
      'session_package_rate': sessionPackageRate,
      'session_package_count': sessionPackageCount,
      'certifications': certifications,
    };
  }
}
