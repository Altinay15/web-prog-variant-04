-- phpMyAdmin SQL Dump
-- version 5.0.4
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 15 2026 г., 16:25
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
-- База данных: `variant_04`
--

-- --------------------------------------------------------

--
-- Структура таблицы `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `working_hours` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `contacts`
--

INSERT INTO `contacts` (`id`, `name`, `email`, `address`, `working_hours`) VALUES
(1, 'Редакция научных новостей', 'editorial@example.test', 'Учебный корпус, кабинет 205', 'Пн–Пт 09:00–16:00'),
(2, 'Организационный комитет конференций', 'orgcom@example.test', 'Учебный корпус, кабинет 112', 'Вт–Чт 10:00–15:00');

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `level` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `created_at`, `level`) VALUES
(1, 'Студенческая конференция по прикладной математике ', 'В аудитории 304 прошёл отбор докладов по численным методам и моделированию.', '2026-10-12 05:00:00', 'Колледж'),
(2, 'Городской хакатон «Цифровой квартал»', 'Команды представили прототипы сервисов для городского транспорта и ЖКХ.', '2026-10-12 09:30:00', 'Город'),
(3, 'Региональный форум молодых исследователей', 'Открыт приём тезисов по направлениям энергетики, экологии и робототехники.', '2026-10-14 04:00:00', 'Регион'),
(4, 'Заметка про тег <code> и экранирование вывода', 'Проверка безопасного вывода строки с HTML-фрагментом <script>alert(\"xss\")</script> и тегом <b>жирный</b>.', '2026-10-14 11:00:00', 'Колледж'),
(5, 'Итоги конкурса «Лучший студенческий проект»', 'Жюри отметило работы по анализу данных и автоматизации учебных расписаний.', '2026-10-15 06:20:00', 'Колледж'),
(6, 'Круглый стол «Зелёная энергетика города»', 'Эксперты обсудили внедрение солнечных панелей и энергосберегающих систем.', '2026-10-16 08:00:00', 'Город'),
(7, 'Отчёт лаборатории «Умные сенсоры»', 'Собраны первые данные с датчиков влажности и температуры за осенний семестр.', '2026-10-18 10:10:00', 'Колледж'),
(8, 'Региональная олимпиада по программированию и алгоритмам', 'Участникам предложили 8 задач на графы, динамическое программирование и структуры данных.', '2026-10-19 05:15:00', 'Регион'),
(9, 'Публичная лекция «Как устроены поисковые индексы»', 'Разобрали разбор текста, ранжирование и работу кэша на практических примерах.', '2026-10-19 12:00:00', 'Город'),
(10, 'Сборник тезисов «Наука и практика» — выпуск № 4', 'В сборник вошли статьи студентов и преподавателей с кавычками «ёлочки» и \"двойными\" кавычками.', '2026-10-21 07:00:00', 'Регион'),
(11, 'Семинар по безопасности веб-приложений', 'Обсудили SQL-инъекции, CSRF-токены и корректную валидацию входящих данных.', '2026-10-22 09:00:00', 'Город'),
(12, 'Региональный грантовый конкурс для молодых учёных', 'Поддержка прикладных разработок и исследований с готовым прототипом или расчётами.', '2026-10-24 04:30:00', 'Регион');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
