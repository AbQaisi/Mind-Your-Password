SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- --------------------------------------------------------
-- users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `ID`             int(11)      NOT NULL AUTO_INCREMENT,
  `Username`       varchar(50)  NOT NULL,
  `Email`          varchar(100) NOT NULL,
  `Password`       varchar(64)  NOT NULL,
  `Plain_Password` varchar(255) DEFAULT NULL,
  `Created_At`     datetime     DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `Username` (`Username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`ID`, `Username`, `Email`, `Password`, `Plain_Password`, `Created_At`) VALUES
(2, 'admin',          '1@gmail.com',                  '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin123',   '2026-04-27 17:30:30'),
(3, 'sarah_mitchell', 'sarah.mitchell@example.com',   'db4cd519bb1416ccb5715f3a779a11ac4afb06b09b5960bb33dafcc16455fcfb', 'Sarah2026',  '2026-01-10 09:14:22'),
(4, 'james_thornton', 'james.thornton@example.com',   '5e68258ce8edc6c742f032aa7a5251aba2430bce5bfee25a003792831c6516b5', 'JamesPwd1!', '2026-02-03 11:30:08'),
(5, 'nour_alrashid',  'nour.alrashid@example.com',    'bfd13b2836a6486d8f9bb368f13343f8718863e41f2974d0d681c25b8543fe8d', 'Nour@2024',  '2026-02-18 14:55:44'),
(6, 'emily_carter',   'emily.carter@example.com',     '691cdafe2ab2490bddf7b514b59ae2ed2d859772ebf2863e581e1114cd022a8c', 'Emily!321',  '2026-03-05 08:22:17');

ALTER TABLE `users` AUTO_INCREMENT = 7;

-- --------------------------------------------------------
-- password_tests
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_tests` (
  `ID`               int(11)      NOT NULL AUTO_INCREMENT,
  `User_ID`          int(11)      NOT NULL,
  `Password_Entered` varchar(255) NOT NULL,
  `Strength_Level`   varchar(50)  NOT NULL,
  `Feedback`         text         DEFAULT NULL,
  `Test_Date_Time`   datetime     DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `User_ID` (`User_ID`),
  CONSTRAINT `password_tests_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `users` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `password_tests` (`ID`, `User_ID`, `Password_Entered`, `Strength_Level`, `Feedback`, `Test_Date_Time`) VALUES
(1,  3, 'sarah123',      'Weak',        'Too short and predictable. Avoid using your name with simple numbers.',                      '2026-01-10 09:20:14'),
(2,  3, 'Sarah@2026!',   'Strong',      'Good length and mix of characters. Consider adding more symbols for extra strength.',         '2026-01-10 09:22:31'),
(3,  4, 'james',         'Very Weak',   'Extremely short. Single word passwords are cracked instantly.',                               '2026-02-03 11:35:07'),
(4,  4, 'J@mesT#2026',   'Strong',      'Great improvement. Long, mixed characters, no dictionary words.',                             '2026-02-03 11:38:52'),
(5,  5, 'nour2024',      'Weak',        'Avoid using your name or birth year. Add symbols and uppercase letters.',                    '2026-02-18 15:02:19'),
(6,  5, 'N0ur!Secure9',  'Strong',      'Much better. Good length and character variety.',                                             '2026-02-18 15:05:44'),
(7,  6, 'emily',         'Very Weak',   'Single lowercase word. This would be cracked in under a second.',                            '2026-03-05 08:30:11'),
(8,  6, 'Em!ly#Cart3r',  'Very Strong', 'Excellent. Long, complex, and no common patterns detected.',                                 '2026-03-05 08:33:58'),
(9,  3, 'MyP@ssw0rd!2',  'Very Strong', 'Excellent password. Strong length, varied characters, no personal info.',                    '2026-04-15 10:11:27'),
(10, 4, 'p@ssword',      'Moderate',    'Common base word detected. Replace with a random passphrase or add more unique characters.', '2026-04-20 14:22:03');

ALTER TABLE `password_tests` AUTO_INCREMENT = 11;

-- --------------------------------------------------------
-- log
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `log` (
  `ID`        int(11)      NOT NULL AUTO_INCREMENT,
  `User_ID`   int(11)      NOT NULL,
  `Action`    varchar(255) NOT NULL,
  `Date_Time` datetime     DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `User_ID` (`User_ID`),
  CONSTRAINT `log_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `users` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `log` (`ID`, `User_ID`, `Action`, `Date_Time`) VALUES
(1,  3, 'Login',  '2026-01-10 09:15:03'),
(2,  3, 'Logout', '2026-01-10 09:48:27'),
(3,  4, 'Login',  '2026-02-03 11:31:42'),
(4,  4, 'Logout', '2026-02-03 12:05:11'),
(5,  3, 'Login',  '2026-02-14 08:20:59'),
(6,  3, 'Logout', '2026-02-14 08:55:33'),
(7,  5, 'Login',  '2026-02-18 14:57:02'),
(8,  5, 'Logout', '2026-02-18 15:30:14'),
(9,  6, 'Login',  '2026-03-05 08:23:41'),
(10, 6, 'Logout', '2026-03-05 09:01:55'),
(11, 4, 'Login',  '2026-03-19 10:14:38'),
(12, 4, 'Logout', '2026-03-19 10:42:07'),
(13, 5, 'Login',  '2026-04-02 13:27:50'),
(14, 5, 'Logout', '2026-04-02 14:10:22'),
(15, 3, 'Login',  '2026-05-01 09:03:16');

ALTER TABLE `log` AUTO_INCREMENT = 16;

-- --------------------------------------------------------
-- tickets
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tickets` (
  `ID`           int(11)              NOT NULL AUTO_INCREMENT,
  `Name`         varchar(255)         NOT NULL,
  `Email`        varchar(255)         NOT NULL,
  `Category`     varchar(100)         NOT NULL,
  `Question`     text                 NOT NULL,
  `Answer`       text                 DEFAULT NULL,
  `Follow_Up`    text                 DEFAULT NULL,
  `history`      text                 DEFAULT NULL,
  `Status`       enum('open','closed') DEFAULT 'open',
  `user_id`      int(11)              DEFAULT NULL,
  `read_by_user` tinyint(1)           DEFAULT 0,
  `Submitted_At` datetime             DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tickets` (`ID`, `Name`, `Email`, `Category`, `Question`, `Answer`, `Status`, `user_id`, `read_by_user`, `Submitted_At`) VALUES
(1, 'Sarah Mitchell', 'sarah.mitchell@example.com', 'Password Security',
   'Is it safe to reuse passwords across different accounts as long as they are strong?',
   'No — even strong passwords should never be reused. If one site suffers a data breach, attackers use credential-stuffing tools to try that same password on hundreds of other sites. Use a unique password for every account, and consider a password manager to keep track of them all.',
   'closed', 3, 1, '2026-01-15 10:22:34'),
(2, 'James Thornton', 'james.thornton@example.com', 'Phishing',
   'How can I tell if an email is a phishing attempt before I click any links?',
   'Look for these red flags: a sender address that does not match the organisation domain, urgent language pressuring you to act immediately, generic greetings like "Dear Customer", and links whose hover-text shows a different URL than the visible text. When in doubt, go directly to the official website rather than clicking the link.',
   'closed', 4, 1, '2026-02-10 14:47:19'),
(3, 'Nour Al-Rashid', 'nour.alrashid@example.com', 'Online Safety',
   'What precautions should I take when using public Wi-Fi?',
   NULL, 'open', 5, 0, '2026-03-22 09:05:51'),
(4, 'Emily Carter', 'emily.carter@example.com', 'Hacking',
   'My friend told me that using incognito mode protects me from hackers. Is that true?',
   'Incognito mode only prevents your browser from saving your history locally. It does NOT hide your traffic from your ISP, network administrators, or attackers on the same network. For real protection, use a reputable VPN and keep your software up to date.',
   'closed', 6, 1, '2026-04-01 16:33:07'),
(5, 'Sarah Mitchell', 'sarah.mitchell@example.com', 'Password Security',
   'Should I enable two-factor authentication everywhere, even for low-importance accounts?',
   NULL, 'open', 3, 0, '2026-04-28 11:18:42'),
(6, 'James Thornton', 'james.thornton@example.com', 'Other',
   'Are password managers themselves safe to use? What if they get hacked?',
   NULL, 'open', 4, 0, '2026-05-05 08:44:59');

ALTER TABLE `tickets` AUTO_INCREMENT = 7;
