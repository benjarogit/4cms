SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO';
INSERT INTO gallery_categories (cat_id, cat_name, cat_description)
    VALUES (9, 'Reisen', 'Fotos aus Köln und 日本');
INSERT INTO gallery_users (user_id, user_level, user_name, user_email)
    VALUES (0, 1, 'Márta', 'marta@example.invalid');
UPDATE gallery_users SET user_name='Beispieladmin' WHERE user_id=1;
INSERT INTO gallery_images (image_id, cat_id, user_id, image_name, image_description, image_keywords,
                            image_media_file, image_thumb_file, image_votes, image_rating, image_hits)
    VALUES (15, 9, 0, 'Größe', 'Motive in Köln', 'reisen', 'koeln.png', 'koeln-thumb.png', 5, 4.20, 4294967295);
ALTER TABLE gallery_images AUTO_INCREMENT = 1200;
INSERT INTO gallery_images_temp (image_id, cat_id, image_description, image_keywords, image_media_file, image_thumb_file)
    VALUES (36, 9, 'Warteschlange', '', 'pending.png', 'pending-thumb.png');
INSERT INTO gallery_comments (comment_id, image_id, user_id, comment_text)
    VALUES (18, 15, -1, 'Schöne Grüße');
INSERT INTO gallery_groups (group_id, group_name) VALUES (11, 'Redaktion');
INSERT INTO gallery_groupaccess (group_id, cat_id, auth_viewcat) VALUES (11, 9, 1);
INSERT INTO gallery_groupmatch (group_id, user_id) VALUES (11, 0), (11, 0);
INSERT INTO gallery_lightboxes (lightbox_id, user_id, lightbox_image_ids) VALUES ('album', 0, '15');
INSERT INTO gallery_postcards (postcard_id, image_id, postcard_message) VALUES ('gruss', 15, 'Viele Grüße!');
INSERT INTO gallery_sessions (session_id, session_user_id, session_ip) VALUES ('fixture-session', 0, '127.0.0.1');
INSERT INTO gallery_sessionvars (session_id, sessionvars_name, sessionvars_value)
    VALUES ('fixture-session', 'long', CONCAT(REPEAT('x', 5000), 'Z')),
           ('fixture-session', 'long', CONCAT(REPEAT('x', 5000), 'A')),
           ('fixture-session', 'empty', ''), ('fixture-session', 'empty', NULL);
UPDATE gallery_settings SET setting_value='Reisegalerie' WHERE setting_name='site_name';
INSERT INTO gallery_wordlist (word_text, word_id) VALUES ('Reise', 20);
INSERT INTO gallery_wordmatch (image_id, word_id, name_match) VALUES (15, 20, 1);
