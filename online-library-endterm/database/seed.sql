-- Online Library — test data. Import AFTER schema.sql.
-- Demo accounts: admin@library.kz / admin123 (admin), demo@library.kz / demo1234 (reader); other readers use demo1234 too.
USE online_library;
SET NAMES utf8mb4;

INSERT INTO roles (id,name) VALUES (1,'admin'),(2,'user');

INSERT INTO users (id,role_id,first_name,last_name,email,password_hash,phone,dob,created_at) VALUES
(1,1,'Admin','Librarian','admin@library.kz','$2y$10$7XEeIWrhoJS5iVXPwrhziOuLq5iG2crqC3/Grie0x8ci9plOR1rnS',NULL,NULL,'2026-09-01 09:00:00'),
(2,2,'Demo','Reader','demo@library.kz','$2y$10$Rtz5S6yQmqbK/TgsSGXk7eMA67IEikDFrR1uxqY.9rryFltT.pKxW','+7 700 000 00 00','2004-05-17','2026-09-15 10:30:00'),
(3,2,'Aigerim','Sadykova','aigerim@library.kz','$2y$10$QQHHs8cHsDcPg.zuY4Bu.eFdg3S0Kbsj8ST8d6t3/7C2FTYi8pff.','+7 701 111 22 33','2003-11-02','2026-09-18 12:10:00'),
(4,2,'Bekzat','Nurlanov','bekzat@library.kz','$2y$10$thIzdsByteLY1YgI.h6pUewKROCE9POAxHq/ixn9SoBhoChH2Aeia',NULL,'2002-03-25','2026-09-25 15:45:00'),
(5,2,'Dana','Kassymova','dana@library.kz','$2y$10$zMxiGbcpR11zt6GjtGvOMOjkDumrqBfv3lAV24tEz89vSZEOIsLxW','+7 702 333 44 55','2005-07-09','2026-10-03 11:20:00'),
(6,2,'Aidar','Omarov','aidar@library.kz','$2y$10$2Yx.EoqhKeyQFJyc/HonQu8jQYXtX2dVKkLXiPD5GOXbPwsYBEjw6',NULL,NULL,'2026-10-20 18:05:00');

INSERT INTO authors (id,name,country) VALUES
(1,'Jane Austen','United Kingdom'),
(2,'Bram Stoker','Ireland'),
(3,'Mary Shelley','United Kingdom'),
(4,'Arthur Conan Doyle','United Kingdom'),
(5,'Charles Dickens','United Kingdom'),
(6,'Fyodor Dostoevsky','Russia'),
(7,'Leo Tolstoy','Russia'),
(8,'Oscar Wilde','Ireland'),
(9,'Charlotte Brontë','United Kingdom'),
(10,'Robert Louis Stevenson','United Kingdom');

INSERT INTO genres (id,name) VALUES (1,'Classic'),(2,'Romance'),(3,'Horror'),(4,'Sci-Fi'),(5,'Detective'),(6,'Drama'),(7,'Crime'),(8,'Adventure');

INSERT INTO books (id,author_id,title,publish_year,pages,description,cover,has_paper,has_ebook,has_audio,copies,added_at) VALUES
(1,1,'Pride and Prejudice',1813,432,'Elizabeth Bennet has to deal with family pressure, social expectations and her complicated feelings for the proud Mr. Darcy.','book-1.svg',1,1,1,3,'2026-08-12'),
(2,2,'Dracula',1897,418,'Told through letters and diary entries, the story follows a group of friends who face Count Dracula as he moves from Transylvania to England.','book-2.svg',1,1,1,2,'2026-08-20'),
(3,3,'Frankenstein',1818,280,'A young scientist brings a living creature to life and then has to face the consequences of his ambition.','book-3.svg',0,1,0,0,'2026-08-25'),
(4,4,'The Adventures of Sherlock Holmes',1892,307,'Twelve short stories in which the detective Sherlock Holmes and Dr. Watson solve puzzling cases in London and beyond.','book-4.svg',1,1,1,3,'2026-09-01'),
(5,5,'Great Expectations',1861,544,'The orphan Pip receives a mysterious fortune and learns what ambition, loyalty and social class really cost.','book-5.svg',1,0,0,0,'2026-09-05'),
(6,6,'Crime and Punishment',1866,551,'A poor student in St. Petersburg commits a crime and is tormented by guilt while an investigator slowly closes in.','book-6.svg',1,1,1,2,'2026-09-10'),
(7,7,'Anna Karenina',1878,864,'A married woman falls in love with Count Vronsky, while the landowner Levin looks for the meaning of life on his estate.','book-7.svg',1,1,1,1,'2026-09-14'),
(8,8,'The Picture of Dorian Gray',1891,254,'A beautiful young man stays unchanged while his portrait absorbs the marks of every choice he makes.','book-8.svg',0,1,1,0,'2026-09-18'),
(9,9,'Jane Eyre',1847,500,'An orphaned governess takes a job at Thornfield Hall and has to decide what independence and love mean to her.','book-9.svg',1,1,0,2,'2026-09-22'),
(10,10,'Treasure Island',1883,292,'Young Jim Hawkins joins a sea voyage to find buried pirate treasure and meets the cunning Long John Silver.','book-10.svg',1,1,1,3,'2026-10-02');

INSERT INTO book_genres (book_id,genre_id) VALUES (1,1),(1,2),(2,1),(2,3),(3,1),(3,3),(3,4),(4,5),(4,1),(5,1),(5,6),(6,1),(6,6),(6,7),(7,1),(7,2),(7,6),(8,1),(8,3),(8,6),(9,1),(9,2),(9,6),(10,1),(10,8);

INSERT INTO booking_statuses (id,name,holds_copy) VALUES (1,'Pending',1),(2,'Confirmed',1),(3,'Borrowed',1),(4,'Returned',0),(5,'Cancelled',0);

INSERT INTO bookings (id,user_id,book_id,status_id,format,type,start_date,days,return_date,pickup_time,note,copy_held,created_at) VALUES
(10234,2,1,3,'paper','borrow','2026-10-05',14,'2026-10-19','10:00:00','',1,'2026-10-05 12:00:00'),
(10235,2,4,1,'ebook','reserve','2026-10-12',14,'2026-10-26',NULL,'',0,'2026-10-09 12:00:00'),
(10236,3,5,3,'paper','borrow','2026-11-10',14,'2026-11-24','11:00:00','',1,'2026-11-10 12:00:00'),
(10237,4,5,2,'paper','borrow','2026-11-25',14,'2026-12-09','12:00:00','',1,'2026-11-25 12:00:00'),
(10238,3,6,4,'paper','borrow','2026-09-12',14,'2026-09-26','14:00:00','',0,'2026-09-12 12:00:00'),
(10239,4,2,4,'ebook','borrow','2026-09-20',7,'2026-09-27',NULL,'',0,'2026-09-20 12:00:00'),
(10240,5,7,1,'paper','reserve','2026-11-28',21,'2026-12-19','15:00:00','',1,'2026-11-25 12:00:00'),
(10241,5,10,4,'ebook','borrow','2026-10-18',14,'2026-11-01',NULL,'',0,'2026-10-18 12:00:00'),
(10242,6,6,3,'paper','borrow','2026-11-20',14,'2026-12-04','16:00:00','',1,'2026-11-20 12:00:00'),
(10243,6,1,4,'ebook','borrow','2026-08-30',7,'2026-09-06',NULL,'',0,'2026-08-30 12:00:00'),
(10244,3,4,4,'paper','borrow','2026-10-25',14,'2026-11-08','10:00:00','',0,'2026-10-25 12:00:00'),
(10245,4,9,5,'ebook','reserve','2026-11-05',14,'2026-11-19',NULL,'',0,'2026-11-02 12:00:00'),
(10246,2,8,2,'ebook','borrow','2026-11-15',14,'2026-11-29',NULL,'',0,'2026-11-15 12:00:00'),
(10247,5,3,4,'ebook','borrow','2026-09-03',14,'2026-09-17',NULL,'',0,'2026-09-03 12:00:00'),
(10248,3,10,4,'paper','borrow','2026-11-02',14,'2026-11-16','13:00:00','',0,'2026-11-02 12:00:00'),
(10249,6,4,1,'paper','reserve','2026-11-30',14,'2026-12-14','17:00:00','',1,'2026-11-27 12:00:00');

INSERT INTO reviews (book_id,user_id,rating,comment,created_at) VALUES
(1,2,5,'Great edition. The loan period of two weeks was enough for me to finish it.','2026-09-17 12:00:00'),
(1,3,4,'Easy to find in the catalog and quick to reserve. A classic that still reads well.','2026-09-28 12:00:00'),
(1,6,5,'Witty and warm. I read it in one weekend.','2026-10-30 12:00:00'),
(2,4,4,'Atmospheric. The letters and diaries make it feel real.','2026-10-01 12:00:00'),
(2,5,4,'Slow start, but the second half is gripping.','2026-10-12 12:00:00'),
(3,5,4,'Short and thought-provoking, much deeper than the movies.','2026-09-20 12:00:00'),
(3,2,4,'The e-book version was available right away.','2026-10-05 12:00:00'),
(4,3,5,'Perfect for a short break between lectures. Every story is a small puzzle.','2026-10-15 12:00:00'),
(4,2,5,'Holmes never gets old.','2026-10-20 12:00:00'),
(4,6,4,'Good pace, clever endings.','2026-11-02 12:00:00'),
(5,3,3,'Good story, but the paper copy had to be reserved a few days in advance.','2026-09-02 12:00:00'),
(5,4,4,'Dickens at his best, although long.','2026-11-27 12:00:00'),
(6,3,5,'Heavy but unforgettable. The psychological tension is amazing.','2026-10-08 12:00:00'),
(6,6,5,'A must-read. I could not put it down.','2026-11-25 12:00:00'),
(6,4,4,'Deep and difficult at the same time.','2026-10-10 12:00:00'),
(7,5,4,'Beautiful language and a very human story.','2026-11-29 12:00:00'),
(7,2,5,'Long, but every chapter is worth it.','2026-10-22 12:00:00'),
(8,2,4,'Short and sharp. The ending surprised me.','2026-11-20 12:00:00'),
(8,5,5,'My favourite of the semester.','2026-10-27 12:00:00'),
(9,4,4,'A strong heroine and a gothic atmosphere.','2026-11-10 12:00:00'),
(9,3,5,'Loved Jane. Quick to borrow as an e-book.','2026-10-30 12:00:00'),
(10,5,4,'A fun adventure, good for a quick read.','2026-10-25 12:00:00'),
(10,3,4,'The loan period was just right.','2026-11-16 12:00:00'),
(10,6,3,'Entertaining, a bit predictable.','2026-11-22 12:00:00');

INSERT INTO activity_log (user_id,action,details,ip,created_at) VALUES (1,'seed','Initial test data imported','127.0.0.1','2026-09-01 09:00:00');
