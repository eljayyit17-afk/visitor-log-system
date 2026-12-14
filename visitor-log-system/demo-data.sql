USE visitor_log;

-- Fictional portfolio-demo records only. Run after database.sql.
INSERT INTO visitors (full_name, company, phone, purpose, person_to_visit, check_in, check_out)
VALUES
  ('Avery Santos', 'Northstar Studio', '0900 000 0101', 'Portfolio review', 'Mia Reyes', NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 45 MINUTE),
  ('Jordan Lim', 'Cedar & Co.', '0900 000 0102', 'Project meeting', 'Noah Cruz', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 22 HOUR),
  ('Casey Rivera', 'Independent', '0900 000 0103', 'Document delivery', 'Mia Reyes', NOW() - INTERVAL 3 DAY, NULL);
