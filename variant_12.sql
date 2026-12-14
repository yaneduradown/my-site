-- phpMyAdmin SQL Dump
-- version 5.0.4
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 14 2026 г., 18:08
-- Версия сервера: 5.7.29-log
-- Версия PHP: 8.0.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `variant_12`
--

-- --------------------------------------------------------

--
-- Структура таблицы `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `contacts`
--

INSERT INTO `contacts` (`id`, `name`, `email`, `role`, `created_at`) VALUES
(1, 'Иван Петров', 'ivan@example.test', 'coordinator', '2026-12-14 13:44:29'),
(2, 'Мария Сидорова', 'maria@example.test', 'speaker', '2026-12-14 13:44:29');

-- --------------------------------------------------------

--
-- Структура таблицы `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` date NOT NULL,
  `event_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `events`
--

INSERT INTO `events` (`id`, `title`, `content`, `created_at`, `event_date`) VALUES
(1, 'Конференция по веб-разработке', 'Обзор современных фреймворков: React, Vue, Svelte. Доклады от практикующих разработчиков.', '2026-09-01', '2026-11-20'),
(2, 'Хакатон «Цифровое будущее»', '48 часов командной работы над проектами в области искусственного интеллекта и больших данных.', '2026-09-05', '2026-10-15'),
(3, 'Научный семинар по физике', 'Доклады аспирантов о квантовых вычислениях и сверхпроводниках. Открытое обсуждение.', '2026-09-10', '2026-11-20'),
(4, 'Конференция «Молодой учёный»', 'Презентация исследований студентов всех факультетов. Лучшим работам — публикации в журнале.', '2026-09-15', '2026-12-05'),
(5, 'Встреча с выпускниками IT-индустрии', 'Истории карьерного роста, советы по трудоустройству, нетворкинг с работодателями.', '2026-09-20', '2026-10-28'),
(6, 'Мастер-класс по научным публикациям', 'Как писать статьи в рецензируемые журналы: структура, оформление, выбор издания.', '2026-09-25', '2026-11-10'),
(7, 'Конференция по экологии и устойчивому развитию', 'Проекты студентов по переработке отходов, возобновляемой энергетике и зелёным технологиям.', '2026-10-01', '2027-02-14'),
(8, 'Форум студенческих инициатив', 'Презентация проектов студенческих советов, обсуждение грантов и поддержки инициатив.', '2026-10-05', '2026-11-20'),
(9, 'Турнир по спортивному программированию', 'Соревнование по алгоритмам и структурам данных. Участие команд от 2 до 3 человек.', '2026-10-10', '2026-12-18'),
(10, 'Конференция «Право и технологии»', 'Обсуждение регулирования ИИ, защиты персональных данных и цифровых прав граждан.', '2026-10-15', '2027-03-22'),
(11, 'Научная школа по математике', 'Лекции ведущих математиков о топологии, теории чисел и математическом моделировании.', '2026-10-20', '2027-01-15'),
(12, 'Итоговая конференция учебного года', 'Подведение итогов, награждение активных участников, планы на следующий год.', '2026-10-25', '2027-05-30'),
(16, 'Тест сортировки А', 'Первое мероприятие с одинаковой датой создания для проверки вторичной сортировки по id.', '2026-10-15', '2026-12-20'),
(17, 'Тест сортировки Б', 'Второе мероприятие с той же датой создания. Должно идти после первого при сортировке по дате.', '2026-10-15', '2026-12-21');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Анна', 'anna@example.test', '$2y$10$DSxZc9phA6MJRBpKubGLkecFh.u.3LOwifiYuX7LGN7VmS4kXE80O', 'admin', '2026-12-14 14:39:46'),
(2, 'Читатель', 'reader@example.test', '$2y$10$6tcpnLuLJU0VYWNpGvAh/.rjuezc6vvOFCf9zXnIjwsdGnSHA8JKu', 'user', '2026-12-14 14:55:07');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `events_title_unique` (`title`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
