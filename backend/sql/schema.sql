-- Pranavima Insurance Complete Local Database Schema
-- Run this in phpMyAdmin or via mysql CLI in XAMPP.

CREATE DATABASE IF NOT EXISTS `pranavima`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pranavima`;

-- 1. Hero Advisor Contact Form & Register Modal submissions
CREATE TABLE IF NOT EXISTS `advisor_contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `mobile_number` VARCHAR(15) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `source` VARCHAR(30) NOT NULL DEFAULT 'advisor_contact',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_mobile_created` (`mobile_number`, `created_at`),
  INDEX `idx_city` (`city`),
  INDEX `idx_source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admin accounts (used by backend/admin/login.php)
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Contact Us page consultation leads (used by contact-us.html & dashboard.php)
CREATE TABLE IF NOT EXISTS `leads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `insurance_type` VARCHAR(100) NOT NULL DEFAULT 'General Inquiry',
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_leads_created` (`created_at`),
  INDEX `idx_leads_type` (`insurance_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Blogs / Knowledge Hub articles (used by dashboard.php, edit-post.php & index.html)
CREATE TABLE IF NOT EXISTS `blogs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `excerpt` TEXT NOT NULL,
  `content` LONGTEXT NOT NULL,
  `category_name` VARCHAR(100) NOT NULL DEFAULT 'Health Insurance',
  `category_slug` VARCHAR(100) NOT NULL DEFAULT 'health-insurance',
  `featured_image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/articles/hub-health.jpg',
  `author_name` VARCHAR(120) NOT NULL DEFAULT 'Pranavima Team',
  `published_date` DATE NOT NULL,
  `read_time` INT UNSIGNED NOT NULL DEFAULT 5,
  `meta_title` VARCHAR(255) NOT NULL DEFAULT '',
  `meta_description` VARCHAR(255) NOT NULL DEFAULT '',
  `meta_keywords` VARCHAR(255) NOT NULL DEFAULT '',
  `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('published', 'draft') NOT NULL DEFAULT 'published',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`),
  INDEX `idx_blogs_status_date` (`status`, `published_date`),
  INDEX `idx_blogs_category` (`category_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin user (username: admin, password: Pranavima@2026)
-- Change this password before deploying outside local development.
INSERT INTO `admins` (`username`, `password`)
VALUES ('admin', '$2y$10$KLfsCpjMY4ACF8XESOwhdOOXGLsWfXoUzsmQSIN4OZt7HVO51Y4S.')
ON DUPLICATE KEY UPDATE `username` = `username`;

-- Seed the 6 existing Knowledge Hub articles if not already present
INSERT INTO `blogs` (
  `title`, `slug`, `excerpt`, `content`, `category_name`, `category_slug`,
  `featured_image`, `author_name`, `published_date`, `read_time`,
  `meta_title`, `meta_description`, `meta_keywords`, `is_popular`, `status`
) VALUES
(
  'Motor Insurance',
  'motor',
  'Motor insurance is mandatory under the Motor Vehicles Act in India for cars, two-wheelers, and commercial vehicles. As a POSP, motor renewals create high-frequency repeat income.',
  '<p>Motor insurance is mandatory under the Motor Vehicles Act in India for cars, two-wheelers, and commercial vehicles. As a POSP, motor renewals create high-frequency repeat income.</p><ul><li>Compare Third-Party, Standalone OD &amp; Comprehensive plans across 22+ insurers</li><li>Offer instant Zero-Depreciation, Engine Protect &amp; RSA add-ons</li><li>Paperless digital inspection &amp; instant policy PDF issuance</li></ul>',
  'Motor Insurance', 'motor-insurance', 'assets/images/articles/hub-motor.jpg', 'Pranavima Team', CURDATE(), 4,
  'Motor Insurance | Pranavima',
  'Motor insurance is mandatory under the Motor Vehicles Act in India for cars, two-wheelers, and commercial vehicles.',
  'motor insurance, posp motor, car insurance, bike insurance', 1, 'published'
),
(
  'Life Insurance',
  'life',
  'Life insurance protects a family’s long-term financial future through pure term protection, endowment savings, and guaranteed return plans.',
  '<p>Life insurance protects a family’s long-term financial future through pure term protection, endowment savings, and guaranteed return plans.</p><ul><li>High-value commission structures with multi-year renewal persistence</li><li>Compare Term, ULIP, Child Education &amp; Retirement solutions</li><li>Dedicated underwriting guidance via your Pranavima Mitra manager</li></ul>',
  'Life Insurance', 'life-insurance', 'assets/images/articles/hub-life.jpg', 'Pranavima Team', CURDATE(), 5,
  'Life Insurance | Pranavima',
  'Life insurance protects a family’s long-term financial future through pure term protection, endowment savings, and guaranteed return plans.',
  'life insurance, term plan, posp life', 1, 'published'
),
(
  'Health Insurance',
  'health',
  'Health insurance safeguards families against rising hospitalization and critical illness expenses, making it one of India''s fastest-growing advisory categories.',
  '<p>Health insurance safeguards families against rising hospitalization and critical illness expenses, making it one of India''s fastest-growing advisory categories.</p><ul><li>Individual, Family Floater, Senior Citizen &amp; Top-Up plans</li><li>Quick comparison of network hospitals, NCB &amp; waiting periods</li><li>Dedicated cashless &amp; reimbursement claims assistance team</li></ul>',
  'Health Insurance', 'health-insurance', 'assets/images/articles/hub-health.jpg', 'Pranavima Team', CURDATE(), 5,
  'Health Insurance | Pranavima',
  'Health insurance safeguards families against rising hospitalization and critical illness expenses.',
  'health insurance, family floater, posp health', 1, 'published'
),
(
  'Travel Insurance',
  'travel',
  'Domestic and international travel insurance protects travelers against overseas medical emergencies, baggage loss, flight delays, and trip cancellations.',
  '<p>Domestic and international travel insurance protects travelers against overseas medical emergencies, baggage loss, flight delays, and trip cancellations.</p><ul><li>Schengen-compliant &amp; multi-trip annual student/corporate policies</li><li>Fast 2-minute digital quote-to-issuance workflow</li><li>Easy cross-sell opportunity for existing health &amp; motor clients</li></ul>',
  'Travel Insurance', 'travel-insurance', 'assets/images/articles/hub-travel.jpg', 'Pranavima Team', CURDATE(), 3,
  'Travel Insurance | Pranavima',
  'Domestic and international travel insurance protects travelers against overseas medical emergencies and trip disruptions.',
  'travel insurance, schengen, overseas medical', 0, 'published'
),
(
  'Other & Commercial Insurance',
  'other',
  'Expand beyond retail lines by helping SMEs, fleet operators, and homeowners insure commercial trucks, offices, fire risks, and transit cargo.',
  '<p>Expand beyond retail lines by helping SMEs, fleet operators, and homeowners insure commercial trucks, offices, fire risks, and transit cargo.</p><ul><li>Goods-carrying, passenger-carrying &amp; miscellaneous commercial vehicles</li><li>Fire, Marine, Burglary &amp; Group Health insurance for SMEs</li><li>Specialized commercial lines placement support</li></ul>',
  'Business Insurance', 'business-insurance', 'assets/images/articles/hub-other.jpg', 'Pranavima Team', CURDATE(), 5,
  'Other & Commercial Insurance | Pranavima',
  'Expand beyond retail lines by insuring commercial trucks, offices, fire risks, and transit cargo.',
  'commercial insurance, sme insurance, fire insurance, marine', 0, 'published'
),
(
  'Insurance Basics & Guidelines',
  'basics',
  'Stay informed with IRDAI regulatory updates, POSP certification guides, sales scripts, and best practices designed to help you close more policies ethically.',
  '<p>Stay informed with IRDAI regulatory updates, POSP certification guides, sales scripts, and best practices designed to help you close more policies ethically.</p><ul><li>Complete 15-hour online POSP certification preparation material</li><li>Clear payout calculation examples &amp; tax-saving explanations</li><li>Practical objection-handling frameworks for new advisors</li></ul>',
  'Health Insurance', 'health-insurance', 'assets/images/articles/hub-basics.jpg', 'Pranavima Team', CURDATE(), 6,
  'Insurance Basics & Guidelines | Pranavima',
  'Stay informed with IRDAI regulatory updates, POSP certification guides, and advisor best practices.',
  'irdai guidelines, posp certification, insurance basics', 0, 'published'
)
ON DUPLICATE KEY UPDATE `slug` = `slug`;
