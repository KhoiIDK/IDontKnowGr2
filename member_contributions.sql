-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 02, 2026 lúc 10:19 AM
-- Phiên bản máy phục vụ: 10.11.16-MariaDB
-- Phiên bản PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `smarter_future_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `member_contributions`
--

CREATE TABLE `member_contributions` (
  `contribution_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `project_part` tinyint(4) NOT NULL,
  `role_description` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `member_contributions`
--

INSERT INTO `member_contributions` (`contribution_id`, `member_id`, `project_part`, `role_description`) VALUES
(1, 1, 1, 'Main coder for about.html'),
(2, 1, 2, 'Convert pages to PHP and modularize .inc files'),
(3, 1, 2, 'Create settings.php and update about.php'),
(4, 2, 1, 'Main coder for index.html'),
(5, 2, 2, 'Update home page (index.php)'),
(6, 2, 2, 'Implement validated EOI processing (process_eoi.php)'),
(7, 3, 1, 'Main coder for jobs.html'),
(8, 3, 2, 'Update jobs.php and implement search.php'),
(9, 3, 2, 'Implement manage.php'),
(10, 4, 1, 'Main coder for apply.html'),
(11, 4, 2, 'Update apply.php and implement manage.php');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `member_contributions`
--
ALTER TABLE `member_contributions`
  ADD PRIMARY KEY (`contribution_id`),
  ADD KEY `fk_about_member` (`member_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `member_contributions`
--
ALTER TABLE `member_contributions`
  MODIFY `contribution_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `member_contributions`
--
ALTER TABLE `member_contributions`
  ADD CONSTRAINT `fk_about_member` FOREIGN KEY (`member_id`) REFERENCES `about` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
