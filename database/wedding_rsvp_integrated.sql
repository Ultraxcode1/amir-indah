-- =====================================================
-- Wedding Invitation RSVP Database Schema (InfinityFree Compatible)
-- For Amir & Indah Wedding Website
-- No views or stored procedures - basic tables only
-- =====================================================

-- =====================================================
-- Table: rsvp_responses
-- Purpose: Store guest RSVP responses
-- =====================================================
CREATE TABLE IF NOT EXISTS `rsvp_responses` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `guest_name` varchar(255) NOT NULL,
    `attendance` enum('hadir','tidak-hadir') NOT NULL,
    `guest_count` int(11) DEFAULT 1,
    `email` varchar(255) DEFAULT NULL,
    `phone` varchar(20) DEFAULT NULL,
    `dietary_requirements` text DEFAULT NULL,
    `special_requests` text DEFAULT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` text DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_guest_name` (`guest_name`),
    KEY `idx_attendance` (`attendance`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: guest_wishes
-- Purpose: Store wedding wishes from guests
-- =====================================================
CREATE TABLE IF NOT EXISTS `guest_wishes` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `guest_name` varchar(255) NOT NULL,
    `wish_message` text NOT NULL,
    `is_approved` tinyint(1) DEFAULT 1,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` text DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_guest_name` (`guest_name`),
    KEY `idx_approved` (`is_approved`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: wedding_events
-- Purpose: Store wedding event information
-- =====================================================
CREATE TABLE IF NOT EXISTS `wedding_events` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `event_name` varchar(255) NOT NULL,
    `event_type` enum('akad','walimah','other') NOT NULL,
    `event_date` date NOT NULL,
    `event_time` time NOT NULL,
    `venue_name` varchar(255) NOT NULL,
    `venue_address` text NOT NULL,
    `venue_maps_url` text DEFAULT NULL,
    `max_capacity` int(11) DEFAULT NULL,
    `dress_code` varchar(100) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_event_date` (`event_date`),
    KEY `idx_event_type` (`event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insert Sample Wedding Events Data
-- =====================================================
INSERT IGNORE INTO `wedding_events` (`event_name`, `event_type`, `event_date`, `event_time`, `venue_name`, `venue_address`, `venue_maps_url`, `max_capacity`, `dress_code`) VALUES
('Akad Nikah', 'akad', '2025-10-10', '09:00:00', 'Gedung Balai Diponegoro', 'Jl. Perintis Kemerdekaan No.20, Pudakpayung, Kec. Banyumanik, Kota Semarang, Jawa Tengah 50265', 'https://www.google.com/maps/dir//Jl.+Perintis+Kemerdekaan+No.20,+Pudakpayung,+Kec.+Banyumanik,+Kota+Semarang,+Jawa+Tengah+50265/@-7.0834236,110.3278356,12z/data=!4m8!4m7!1m0!1m5!1m1!1s0x2e70f54414c8a74f:0xe9a1d60994d2c96e!2m2!1d110.4102375!2d-7.0834309?entry=ttu&g_ep=EgoyMDI1MDgwNC4wIKXMDSoASAFQAw%3D%3D', 200, 'Formal/Traditional'),
('Walimatul Urs', 'walimah', '2025-10-10', '13:00:00', 'Gedung Balai Diponegoro', 'Jl. Perintis Kemerdekaan No.20, Pudakpayung, Kec. Banyumanik, Kota Semarang, Jawa Tengah 50265', 'https://www.google.com/maps/dir//Jl.+Perintis+Kemerdekaan+No.20,+Pudakpayung,+Kec.+Banyumanik,+Kota+Semarang,+Jawa+Tengah+50265/@-7.0834236,110.3278356,12z/data=!4m8!4m7!1m0!1m5!1m1!1s0x2e70f54414c8a74f:0xe9a1d60994d2c96e!2m2!1d110.4102375!2d-7.0834309?entry=ttu&g_ep=EgoyMDI1MDgwNC4wIKXMDSoASAFQAw%3D%3D', 300, 'Formal/Traditional');

-- =====================================================
-- Insert sample wishes for testing (optional)
-- =====================================================
INSERT IGNORE INTO `guest_wishes` (`guest_name`, `wish_message`, `is_approved`) VALUES
('Keluarga Besar', 'Semoga langgeng sampai maut memisahkan, berkah dan bahagia selalu! 🤲❤️', 1),
('Teman Kuliah', 'Selamat menempuh hidup baru! Semoga menjadi keluarga yang sakinah mawaddah warahmah 💕', 1),
('Sahabat Lama', 'Barakallahu lakuma wa baraka alaikuma wa jamaa bainakuma fi khair. Selamat ya! 🎉', 1);

-- =====================================================
-- END OF WEDDING RSVP DATABASE SCHEMA
-- =====================================================
