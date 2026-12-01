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

-- More books (11–50): classics in the public domain, so the catalog has several pages
INSERT INTO authors (id,name,country) VALUES
(11,'Mark Twain','United States'),
(12,'Jules Verne','France'),
(13,'H. G. Wells','United Kingdom'),
(14,'Edgar Allan Poe','United States'),
(15,'Alexandre Dumas','France'),
(16,'Victor Hugo','France'),
(17,'Herman Melville','United States'),
(18,'Lewis Carroll','United Kingdom'),
(19,'Anton Chekhov','Russia'),
(20,'Nikolai Gogol','Russia'),
(21,'Ivan Turgenev','Russia'),
(22,'Alexander Pushkin','Russia'),
(23,'Emily Brontë','United Kingdom'),
(24,'Thomas Hardy','United Kingdom'),
(25,'Jack London','United States'),
(26,'F. Scott Fitzgerald','United States'),
(27,'Abai Kunanbayev','Kazakhstan'),
(28,'Gustave Flaubert','France'),
(29,'Mikhail Lermontov','Russia'),
(30,'Louisa May Alcott','United States'),
(31,'Wilkie Collins','United Kingdom'),
(32,'Daniel Defoe','United Kingdom'),
(33,'Jonathan Swift','Ireland'),
(34,'Miguel de Cervantes','Spain'),
(35,'Franz Kafka','Czechia');

INSERT INTO genres (id,name) VALUES (9,'Fantasy'),(10,'Satire'),(11,'Poetry');

INSERT INTO books (id,author_id,title,publish_year,pages,description,cover,has_paper,has_ebook,has_audio,copies,added_at) VALUES
(11,1,'Persuasion',1817,272,'Eight years after breaking off her engagement, Anne Elliot meets Captain Wentworth again and has to face what she gave up.','book-11.svg',1,1,0,2,'2026-08-01'),
(12,1,'Emma',1815,474,'A clever and confident young woman plays matchmaker for her friends and slowly realises how little she understands her own heart.','book-12.svg',1,1,1,1,'2026-08-03'),
(13,4,'The Hound of the Baskervilles',1902,256,'A legend of a demonic hound haunts the Baskerville family, and Sherlock Holmes is called to the foggy moors of Devon.','book-13.svg',1,1,1,4,'2026-08-06'),
(14,4,'A Study in Scarlet',1887,188,'The first meeting of Sherlock Holmes and Dr. Watson, and a murder in London whose roots lie far away in America.','book-14.svg',0,1,1,0,'2026-08-08'),
(15,5,'Oliver Twist',1838,608,'An orphan escapes a workhouse and falls into a gang of young pickpockets in the dark streets of London.','book-15.svg',1,1,0,2,'2026-08-11'),
(16,5,'A Tale of Two Cities',1859,489,'Lives in London and Paris become tied together during the French Revolution, when loyalty and sacrifice are put to the test.','book-16.svg',1,0,0,1,'2026-08-13'),
(17,6,'The Brothers Karamazov',1880,824,'Three brothers and their cruel father: a story of faith, doubt, freedom and a murder that divides the family.','book-17.svg',1,1,1,2,'2026-08-15'),
(18,6,'The Idiot',1869,656,'The kind and honest Prince Myshkin returns to Russia and finds that goodness can be dangerous in a world of money and pride.','book-18.svg',1,1,0,0,'2026-08-18'),
(19,7,'War and Peace',1869,1225,'Russian families live through the Napoleonic wars, searching for love, purpose and peace in a changing world.','book-19.svg',1,1,1,3,'2026-08-20'),
(20,7,'The Death of Ivan Ilyich',1886,114,'A successful judge falls ill and, facing death, looks back at a life that was correct but empty.','book-20.svg',0,1,1,0,'2026-08-23'),
(21,10,'Strange Case of Dr Jekyll and Mr Hyde',1886,144,'A respected London doctor experiments with a potion that releases the darkest side of his personality.','book-21.svg',1,1,1,2,'2026-08-25'),
(22,11,'Adventures of Huckleberry Finn',1884,366,'Huck runs away from home and travels down the Mississippi on a raft with Jim, a man escaping slavery.','book-22.svg',1,1,1,3,'2026-08-27'),
(23,11,'The Adventures of Tom Sawyer',1876,274,'A mischievous boy in a small town on the Mississippi finds adventure, treasure and trouble.','book-23.svg',1,1,0,2,'2026-08-30'),
(24,12,'Twenty Thousand Leagues Under the Seas',1870,426,'A professor and his companions become prisoners on the submarine Nautilus of the mysterious Captain Nemo.','book-24.svg',1,1,1,2,'2026-09-01'),
(25,12,'Around the World in Eighty Days',1872,256,'The precise Englishman Phileas Fogg bets his fortune that he can travel around the world in just eighty days.','book-25.svg',1,1,1,3,'2026-09-04'),
(26,13,'The Time Machine',1895,118,'An inventor travels to the year 802,701 and discovers what has become of humanity.','book-26.svg',1,1,0,1,'2026-09-06'),
(27,13,'The War of the Worlds',1898,192,'Martians land in England and attack with heat rays and fighting machines, and nobody seems able to stop them.','book-27.svg',1,1,1,2,'2026-09-08'),
(28,14,'The Tell-Tale Heart and Other Stories',1843,240,'Dark short stories about guilt, madness and fear, including The Tell-Tale Heart and The Fall of the House of Usher.','book-28.svg',0,1,1,0,'2026-09-11'),
(29,15,'The Count of Monte Cristo',1844,1276,'Betrayed and imprisoned for years, Edmond Dantès escapes, finds a hidden treasure and plans his revenge.','book-29.svg',1,1,1,2,'2026-09-13'),
(30,15,'The Three Musketeers',1844,700,'Young d''Artagnan comes to Paris and joins Athos, Porthos and Aramis in adventures, duels and court intrigues.','book-30.svg',1,1,0,1,'2026-09-16'),
(31,16,'Les Misérables',1862,1463,'The former convict Jean Valjean tries to build an honest life while the inspector Javert hunts him across France.','book-31.svg',1,1,1,1,'2026-09-18'),
(32,17,'Moby-Dick',1851,635,'Captain Ahab leads the crew of the Pequod on an obsessive hunt for the great white whale.','book-32.svg',1,1,0,1,'2026-09-20'),
(33,18,'Alice''s Adventures in Wonderland',1865,192,'Alice follows a white rabbit down a hole into a strange world of talking animals, riddles and nonsense.','book-33.svg',1,1,1,3,'2026-09-23'),
(34,19,'The Cherry Orchard',1904,96,'An aristocratic family returns to its estate, which must be sold, and cannot accept that the old life is over.','book-34.svg',1,1,0,2,'2026-09-25'),
(35,20,'Dead Souls',1842,432,'The mysterious Chichikov travels across Russia buying the names of dead serfs in a sharp satire on provincial life.','book-35.svg',1,0,0,1,'2026-09-28'),
(36,21,'Fathers and Sons',1862,244,'The young nihilist Bazarov rejects every tradition and clashes with the older generation.','book-36.svg',1,1,0,0,'2026-09-30'),
(37,22,'Eugene Onegin',1833,240,'A novel in verse about a bored young aristocrat who rejects the love of Tatiana and regrets it too late.','book-37.svg',1,1,1,2,'2026-10-02'),
(38,23,'Wuthering Heights',1847,416,'The wild love between Heathcliff and Catherine destroys two families on the Yorkshire moors.','book-38.svg',1,1,1,2,'2026-10-05'),
(39,24,'Tess of the d''Urbervilles',1891,518,'A young country woman struggles against fate and the double standards of Victorian society.','book-39.svg',0,1,0,0,'2026-10-07'),
(40,25,'The Call of the Wild',1903,172,'The dog Buck is stolen from his home and taken to the Yukon, where he must learn the law of the wild.','book-40.svg',1,1,1,3,'2026-10-10'),
(41,26,'The Great Gatsby',1925,180,'Mysterious millionaire Jay Gatsby throws grand parties on Long Island, hoping to win back the woman he loves.','book-41.svg',1,1,1,2,'2026-10-12'),
(42,27,'Book of Words',1909,160,'Forty-five short philosophical essays by the great Kazakh poet about education, work, honesty and the future of his people.','book-42.svg',1,1,1,4,'2026-10-14'),
(43,28,'Madame Bovary',1857,384,'Bored with provincial life, Emma Bovary looks for the passion she read about in novels, with tragic results.','book-43.svg',1,1,0,1,'2026-10-17'),
(44,29,'A Hero of Our Time',1840,208,'The story of Pechorin, a clever and cold young officer in the Caucasus who brings misfortune to everyone around him.','book-44.svg',1,1,1,2,'2026-10-19'),
(45,30,'Little Women',1868,449,'Four sisters, Meg, Jo, Beth and Amy, grow up during the American Civil War and follow very different dreams.','book-45.svg',1,1,1,2,'2026-10-22'),
(46,31,'The Moonstone',1868,528,'A precious Indian diamond disappears on the night of a birthday party, and several narrators try to solve the mystery.','book-46.svg',1,1,0,1,'2026-10-24'),
(47,32,'Robinson Crusoe',1719,320,'After a shipwreck, a sailor survives alone for years on a desert island and builds a new life there.','book-47.svg',1,1,1,3,'2026-10-26'),
(48,33,'Gulliver''s Travels',1726,306,'The ship''s surgeon Lemuel Gulliver visits lands of tiny people, giants and talking horses in a satire on human nature.','book-48.svg',1,1,0,2,'2026-10-29'),
(49,34,'Don Quixote',1605,1072,'An old gentleman who has read too many books about knights sets out with his squire Sancho Panza to fight injustice.','book-49.svg',1,1,1,1,'2026-10-31'),
(50,35,'The Metamorphosis',1915,104,'Gregor Samsa wakes up one morning transformed into a giant insect, and his family has to decide what to do with him.','book-50.svg',0,1,1,0,'2026-11-03');

INSERT INTO book_genres (book_id,genre_id) VALUES (11,1),(11,2),(12,1),(12,2),(13,5),(13,1),(14,5),(14,7),(15,1),(15,6),(15,7),(16,1),(16,6),(17,1),(17,6),(17,7),(18,1),(18,6),(19,1),(19,6),(20,1),(20,6),(21,1),(21,3),(22,1),(22,8),(23,1),(23,8),(24,4),(24,8),(25,8),(26,4),(27,4),(27,3),(28,3),(28,1),(29,1),(29,8),(30,8),(30,1),(31,1),(31,6),(32,1),(32,8),(33,9),(33,1),(34,6),(35,10),(35,1),(36,1),(36,6),(37,11),(37,2),(38,1),(38,2),(38,6),(39,1),(39,6),(40,8),(41,1),(41,6),(42,1),(43,1),(43,6),(44,1),(44,8),(45,1),(45,6),(46,5),(46,1),(47,8),(47,1),(48,10),(48,8),(49,1),(49,10),(49,8),(50,6),(50,9);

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
