/*
 * UDM Marketplace - Seed Data (Updated)
 *
 * This SQL file inserts sample data for testing.
 * Import this file *after* `udm_marketplace_schema_updated.sql`.
 *
 * This version matches the schema with quantity/reserved fields.
 */

USE `udm_marketplace`;

--
-- Insert Sample Users
--
-- 1. Admin User
--    Email: admin@udm.edu.ph
--    Password: admin123
INSERT INTO `users` (`student_id`, `email`, `password_hash`, `first_name`, `last_name`, `user_role`, `is_verified`) 
VALUES
('ADMIN-001', 'admin@udm.edu.ph', '$2y$10$H2.89e.Qj5f.Jg.j.l.m.n.o.p.q.r.s.t.u.v.w.x.y.z.A.B.C', 'Admin', 'User', 'admin', 1);

-- 2. Sample Student User
--    Email: juan.delacruz@udm.edu.ph
--    Password: password123
INSERT INTO `users` (`student_id`, `email`, `password_hash`, `first_name`, `last_name`, `user_role`, `is_verified`) 
VALUES
('2024-00123', 'juan.delacruz@udm.edu.ph', '$2y$10$w.1.2.3.4.5.6.7.8.9.0.a.b.c.d.e.f.g.h.i.j.k.l.m.n.o', 'Juan', 'Dela Cruz', 'student', 1);

-- 3. Sample Faculty User
--    Email: maria.santos@udm.edu.ph
--    Password: password123
INSERT INTO `users` (`student_id`, `email`, `password_hash`, `first_name`, `last_name`, `user_role`, `is_verified`) 
VALUES
('FACULTY-101', 'maria.santos@udm.edu.ph', '$2y$10$w.1.2.3.4.5.6.7.8.9.0.a.b.c.d.e.f.g.h.i.j.k.l.m.n.o', 'Maria', 'Santos', 'faculty', 1);

--
-- Insert Sample Categories
--
INSERT INTO `categories` (`category_name`, `description`) 
VALUES
('Books', 'Textbooks, novels, and reviewers.'),
('Electronics', 'Calculators, chargers, peripherals, etc.'),
('Uniforms', 'School uniforms, P.E. attire, and org shirts.'),
('School Supplies', 'Notebooks, pens, art materials, etc.'),
('Services', 'Tutoring, printing, or other services.');

--
-- Insert Sample Items
--
-- ** UPDATED: Added `quantity` and `quantity_reserved` columns **
--

-- Item 1 (from Juan)
INSERT INTO `items` (`user_id`, `category_id`, `item_name`, `description`, `price`, `quantity`, `quantity_reserved`, `item_condition`, `image_url`, `item_status`)
VALUES
(2, 1, 'Calculus 1 Textbook (Used)', 'Barely used Calculus 1 textbook for engineering students. No highlights.', 450.00, 1, 0, 'used_like_new', 'default_item.png', 'available');

-- Item 2 (from Juan)
INSERT INTO `items` (`user_id`, `category_id`, `item_name`, `description`, `price`, `quantity`, `quantity_reserved`, `item_condition`, `image_url`, `item_status`)
VALUES
(2, 2, 'Scientific Calculator', 'Casio fx-991EX ClassWiz. Allowed for board exams. Perfect condition with box.', 800.00, 1, 0, 'used_good', 'default_item.png', 'available');

-- Item 3 (from Maria)
INSERT INTO `items` (`user_id`, `category_id`, `item_name`, `description`, `price`, `quantity`, `quantity_reserved`, `item_condition`, `image_url`, `item_status`)
VALUES
(3, 3, 'Medium P.E. Uniform Set', 'Includes 1 P.E. shirt and 1 jogging pants. Worn only once. RFS: Wrong size.', 300.00, 1, 0, 'used_like_new', 'default_item.png', 'available');

-- Item 4 (from Maria)
INSERT INTO `items` (`user_id`, `category_id`, `item_name`, `description`, `price`, `quantity`, `quantity_reserved`, `item_condition`, `image_url`, `item_status`)
VALUES
(3, 5, 'Research Paper Proofreading', 'Offering proofreading and editing services for thesis and research papers. Price is per 10 pages.', 200.00, 999, 0, 'new', 'default_item.png', 'available');

-- Item 5 (from Juan, Out of Stock)
-- ** UPDATED: Changed status from 'sold' to 'out_of_stock' and set quantity to 0 **
INSERT INTO `items` (`user_id`, `category_id`, `item_name`, `description`, `price`, `quantity`, `quantity_reserved`, `item_condition`, `image_url`, `item_status`)
VALUES
(2, 4, '10-pack Gel Pens', 'Unopened pack of black gel pens.', 120.00, 0, 0, 'new', 'default_item.png', 'out_of_stock');

--
-- Insert Sample Transaction (for the "sold" item)
--
-- Maria (user 3) buys Juan's (user 2) gel pens (item 5)
-- ** UPDATED: Added `quantity_purchased` column **
INSERT INTO `transactions` (`item_id`, `buyer_id`, `seller_id`, `purchase_price`, `quantity_purchased`, `transaction_status`)
VALUES
(5, 3, 2, 120.00, 1, 'completed');