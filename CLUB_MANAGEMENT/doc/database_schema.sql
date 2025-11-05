DROP DATABASE IF EXISTS `club_management`;
CREATE DATABASE IF NOT EXISTS `club_management` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `club_management`;

-- Bảng users - Quản lý người dùng (sinh viên, quản lý)
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(20) UNIQUE NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(15),
    `avatar` VARCHAR(255),
    `faculty` VARCHAR(100),
    `major` VARCHAR(100),
    `academic_year` VARCHAR(20),
    `role` ENUM('admin', 'club_manager', 'club_member', 'student') DEFAULT 'student',
    `status` ENUM('active', 'inactive', 'graduated') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_faculty` (`faculty`),
    INDEX `idx_role` (`role`)
);

-- Bảng clubs - Quản lý các câu lạc bộ
CREATE TABLE `clubs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_code` VARCHAR(50) UNIQUE NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `logo` VARCHAR(255),
    `faculty` VARCHAR(100),
    `established_date` DATE,
    `status` ENUM('active', 'inactive', 'pending') DEFAULT 'pending',
    `max_members` INT DEFAULT 50,
    `current_members` INT DEFAULT 0,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_club_code` (`club_code`),
    INDEX `idx_status` (`status`),
    INDEX `idx_faculty` (`faculty`)
);

-- Bảng club_members - Thành viên câu lạc bộ
CREATE TABLE `club_members` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `role` ENUM('president', 'vice_president', 'secretary', 'treasurer', 'member') DEFAULT 'member',
    `join_date` DATE NOT NULL,
    `status` ENUM('active', 'inactive', 'pending') DEFAULT 'pending',
    `approved_by` INT,
    `approved_at` TIMESTAMP NULL,
    
    FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `unique_member` (`club_id`, `user_id`),
    INDEX `idx_club` (`club_id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_status` (`status`)
);

-- Bảng activities - Hoạt động của câu lạc bộ
CREATE TABLE `activities` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `activity_type` ENUM('meeting', 'event', 'workshop', 'competition', 'volunteer') DEFAULT 'meeting',
    `start_time` DATETIME NOT NULL,
    `end_time` DATETIME NOT NULL,
    `location` VARCHAR(255),
    `max_participants` INT,
    `current_participants` INT DEFAULT 0,
    `status` ENUM('planned', 'ongoing', 'completed', 'cancelled') DEFAULT 'planned',
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_club` (`club_id`),
    INDEX `idx_type` (`activity_type`),
    INDEX `idx_time` (`start_time`, `end_time`)
);

-- Bảng activity_participants - Người tham gia hoạt động
CREATE TABLE `activity_participants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `activity_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `attendance_status` ENUM('registered', 'attended', 'absent') DEFAULT 'registered',
    `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`activity_id`) REFERENCES `activities`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_participant` (`activity_id`, `user_id`),
    INDEX `idx_activity` (`activity_id`),
    INDEX `idx_user` (`user_id`)
);

-- Bảng announcements - Thông báo của câu lạc bộ
CREATE TABLE `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `announcement_type` ENUM('general', 'event', 'urgent', 'achievement') DEFAULT 'general',
    `is_pinned` BOOLEAN DEFAULT FALSE,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_club` (`club_id`),
    INDEX `idx_pinned` (`is_pinned`),
    INDEX `idx_created` (`created_at`)
);

-- Bảng finances - Quản lý tài chính câu lạc bộ
CREATE TABLE `finances` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `club_id` INT NOT NULL,
    `transaction_type` ENUM('income', 'expense') NOT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `description` VARCHAR(500) NOT NULL,
    `category` ENUM('membership_fee', 'sponsorship', 'event', 'equipment', 'other') DEFAULT 'other',
    `transaction_date` DATE NOT NULL,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_club` (`club_id`),
    INDEX `idx_type` (`transaction_type`),
    INDEX `idx_date` (`transaction_date`)
);

-- INSERT DỮ LIỆU MẪU

-- Users mẫu (password: admin123)
INSERT INTO `users` (`student_id`, `username`, `email`, `password`, `full_name`, `faculty`, `major`, `role`) VALUES
('AD001', 'admin', 'admin@university.edu.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Quản Trị Viên', 'Quản trị', 'Hệ thống thông tin', 'admin'),
('IT001', 'tuananh', 'tuananh@university.edu.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyễn Tuấn Anh', 'Công nghệ thông tin', 'Khoa học máy tính', 'club_manager'),
('IT002', 'minhhoang', 'minhhoang@university.edu.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Phạm Minh Hoàng', 'Công nghệ thông tin', 'Kỹ thuật phần mềm', 'student'),
('BA001', 'thanhha', 'thanhha@university.edu.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Trần Thanh Hà', 'Kinh tế', 'Quản trị kinh doanh', 'student'),
('IT003', 'honganh', 'honganh@university.edu.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lê Hồng Anh', 'Công nghệ thông tin', 'Mạng máy tính', 'student');

-- Clubs mẫu
INSERT INTO `clubs` (`club_code`, `name`, `description`, `faculty`, `established_date`, `status`, `max_members`, `created_by`) VALUES
('CLB_IT', 'Câu lạc bộ IT', 'Câu lạc bộ dành cho sinh viên yêu thích công nghệ thông tin, tổ chức các workshop, hackathon và sự kiện công nghệ', 'Công nghệ thông tin', '2023-01-15', 'active', 100, 2),
('CLB_MUSIC', 'Câu lạc bộ Âm nhạc', 'Nơi giao lưu và phát triển đam mê âm nhạc, tổ chức các buổi biểu diễn và lớp học nhạc cụ', 'Nghệ thuật', '2023-02-20', 'active', 50, 1),
('CLB_BUSINESS', 'Câu lạc bộ Kinh doanh', 'Phát triển kỹ năng kinh doanh và khởi nghiệp, tổ chức các cuộc thi và seminar về kinh doanh', 'Kinh tế', '2023-03-10', 'active', 80, 1),
('CLB_SPORT', 'Câu lạc bộ Thể thao', 'Rèn luyện sức khỏe và phát triển phong trào thể thao trong sinh viên', 'Giáo dục thể chất', '2023-04-05', 'active', 60, 1);

-- Club members mẫu
INSERT INTO `club_members` (`club_id`, `user_id`, `role`, `join_date`, `status`, `approved_by`) VALUES
(1, 2, 'president', '2023-01-20', 'active', 1),
(1, 3, 'vice_president', '2023-02-01', 'active', 2),
(1, 5, 'member', '2023-02-15', 'active', 2),
(2, 4, 'president', '2023-02-25', 'active', 1),
(2, 3, 'member', '2023-03-01', 'active', 4),
(3, 2, 'treasurer', '2023-03-15', 'active', 1),
(3, 4, 'secretary', '2023-03-20', 'active', 1),
(4, 5, 'president', '2023-04-10', 'active', 1);

-- Activities mẫu
INSERT INTO `activities` (`club_id`, `title`, `description`, `activity_type`, `start_time`, `end_time`, `location`, `max_participants`, `created_by`) VALUES
(1, 'Workshop Lập trình Web cơ bản', 'Workshop học lập trình web cơ bản với HTML, CSS, JavaScript cho người mới bắt đầu', 'workshop', '2024-01-20 14:00:00', '2024-01-20 17:00:00', 'Phòng A1.201', 50, 2),
(1, 'Cuộc thi Hackathon Innovation 2024', 'Cuộc thi lập trình sáng tạo dành cho sinh viên toàn trường, giải thưởng lên đến 20 triệu đồng', 'competition', '2024-02-15 08:00:00', '2024-02-16 20:00:00', 'Tòa nhà Innovation', 100, 2),
(2, 'Đêm nhạc sinh viên - Mùa xuân 2024', 'Biểu diễn âm nhạc và giao lưu văn nghệ với sự tham gia của các ban nhạc sinh viên', 'event', '2024-01-25 19:00:00', '2024-01-25 22:00:00', 'Hội trường lớn', 200, 4),
(3, 'Seminar Khởi nghiệp số', 'Chia sẻ kinh nghiệm khởi nghiệp trong thời đại số với các diễn giả thành công', 'workshop', '2024-02-10 09:00:00', '2024-02-10 12:00:00', 'Phòng B2.103', 80, 1),
(4, 'Giải bóng đá sinh viên', 'Giải đấu bóng đá thường niên dành cho các câu lạc bộ và khoa trong trường', 'competition', '2024-02-01 07:00:00', '2024-02-15 18:00:00', 'Sân vận động trường', 200, 5);

-- Activity participants mẫu
INSERT INTO `activity_participants` (`activity_id`, `user_id`, `attendance_status`) VALUES
(1, 3, 'registered'),
(1, 5, 'registered'),
(2, 2, 'registered'),
(2, 3, 'registered'),
(2, 4, 'registered'),
(3, 2, 'registered'),
(3, 3, 'registered'),
(4, 3, 'registered'),
(4, 5, 'registered');

-- Announcements mẫu
INSERT INTO `announcements` (`club_id`, `title`, `content`, `announcement_type`, `is_pinned`, `created_by`) VALUES
(1, 'Thông báo tuyển thành viên mới', 'Câu lạc bộ IT thông báo tuyển thành viên mới cho năm học 2024. Các bạn quan tâm vui lòng đăng ký trước ngày 30/01/2024.', 'general', TRUE, 2),
(1, 'Kết quả cuộc thi Hackathon', 'Chúc mừng đội IT Warriors đã giành giải nhất cuộc thi Hackathon với sản phẩm ứng dụng quản lý thư viện thông minh.', 'achievement', TRUE, 2),
(2, 'Lịch tập luyện tháng 1', 'Thông báo lịch tập luyện định kỳ các ngày thứ 3 và thứ 5 hàng tuần tại phòng nhạc tầng 3.', 'general', FALSE, 4),
(3, 'Workshop Kỹ năng thuyết trình', 'Câu lạc bộ Kinh doanh tổ chức workshop kỹ năng thuyết trình chuyên nghiệp. Đăng ký ngay!', 'event', TRUE, 1);

-- Finances mẫu
INSERT INTO `finances` (`club_id`, `transaction_type`, `amount`, `description`, `category`, `transaction_date`, `created_by`) VALUES
(1, 'income', 5000000, 'Tài trợ từ công ty ABC Technology', 'sponsorship', '2024-01-10', 2),
(1, 'expense', 2000000, 'Mua máy chiếu và thiết bị trình chiếu', 'equipment', '2024-01-12', 2),
(1, 'income', 1000000, 'Phí thành viên kỳ I/2024', 'membership_fee', '2024-01-15', 2),
(2, 'income', 3000000, 'Tài trợ từ Trung tâm Văn hóa', 'sponsorship', '2024-01-08', 4),
(2, 'expense', 1500000, 'Thuê âm thanh ánh sáng cho đêm nhạc', 'event', '2024-01-20', 4),
(3, 'income', 2000000, 'Đóng góp từ thành viên', 'membership_fee', '2024-01-05', 1);

-- Hiển thị thông báo thành công
SELECT '✅ Database đã được tạo thành công!' as 'Thông báo';
SELECT '📊 Thống kê dữ liệu:' as '---';
SELECT COUNT(*) as 'Số người dùng' FROM users;
SELECT COUNT(*) as 'Số câu lạc bộ' FROM clubs;
SELECT COUNT(*) as 'Số hoạt động' FROM activities;
SELECT '🔐 Tài khoản mặc định:' as '---';
SELECT username, email, 'admin123' as password, role FROM users WHERE role IN ('admin', 'club_manager');