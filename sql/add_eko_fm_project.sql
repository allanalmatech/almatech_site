-- Add EKO FM to Our Work. Safe to re-run; does not overwrite an existing entry.
INSERT INTO `projects`
    (`title`, `slug`, `short_desc`, `full_desc`, `category`, `project_url`, `status`, `is_featured`, `cover_image`)
SELECT
    'EKO FM 91.2',
    'eko-fm',
    'A radio website for EKO FM in Karamoja, Uganda, with live streaming, programme schedules, news, and events.',
    'EKO FM 91.2 is a radio station based in Kotido, Karamoja. The website gives listeners a place to tune in live, discover shows and dramas, follow local news and events, and contact the station about advertising and partnerships.',
    'Web Development',
    'https://ekoradio.fm/',
    'completed',
    0,
    'assets/img/portfolio-eko-fm.svg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `projects`
    WHERE `slug` = 'eko-fm'
       OR TRIM(TRAILING '/' FROM `project_url`) IN
           ('https://ekoradio.fm', 'https://www.ekoradio.fm', 'http://ekoradio.fm', 'http://www.ekoradio.fm')
);
