-- ---------------------------------------------------------------------
-- Optional: refreshed website copy (December 2026 redesign)
--
-- The homepage and About page text is stored in the `settings` table and
-- edited from Admin > Settings. This script swaps in the new, more
-- persuasive copy written for the redesign. It only changes text fields;
-- slider images, stats numbers, links you have set, and everything else stay.
--
-- BACK UP FIRST:  mysqldump <db> settings > settings_backup.sql
-- Then run:       mysql <db> < sql/copy_refresh_2026_12.sql
-- You can still edit any of this text afterwards in Admin > Settings.
-- ---------------------------------------------------------------------

-- Homepage intro, quick request card, services heading and call to action
UPDATE settings
SET value = JSON_SET(value,
  '$.hero.badge_text', 'ICT & digital studio · Mbarara, Uganda',
  '$.hero.title', 'Technology that wins you customers, not headaches.',
  '$.hero.subtitle', 'We design websites, build custom systems and keep your IT running, so you look world-class online and work faster offline. One accountable team, from first idea to everyday support.',
  '$.hero.btn1_text', 'Get a free consultation',
  '$.hero.btn1_link', 'contact.php',
  '$.hero.btn2_text', 'See our work',
  '$.hero.btn2_link', 'projects.php',
  '$.quick_request.title', 'Tell us what you need',
  '$.quick_request.subtitle', 'Free advice, no pressure. We usually reply on WhatsApp within a few hours.',
  '$.quick_request.consent_text', 'We only use your details to reply to your request.',
  '$.services_preview.title', 'Everything your business needs to grow online, under one roof.',
  '$.services_preview.subtitle', 'Pick one service or let us handle the lot. Either way you get one team that knows your business.',
  '$.services_preview.view_all_text', 'All services',
  '$.cta.title', 'Not sure where to start?',
  '$.cta.subtitle', 'Book a free 20-minute call. We will look at your business, tell you honestly what will make the biggest difference, and give you a clear quote. No jargon, no obligation.',
  '$.cta.btn_text', 'Book my free consultation',
  '$.cta.btn_link', 'contact.php'
),
updated_at = NOW()
WHERE `key` = 'home_settings' AND JSON_VALID(value);

-- Stats labels (numbers are left exactly as you set them)
UPDATE settings
SET value = JSON_SET(value,
  '$.stats[0].label', 'Projects delivered',
  '$.stats[1].label', 'Happy clients and partners',
  '$.stats[2].label', 'Years of hands-on experience',
  '$.stats[3].label', 'Technical support'
),
updated_at = NOW()
WHERE `key` = 'home_settings' AND JSON_VALID(value) AND JSON_LENGTH(value, '$.stats') >= 4;

-- Slider captions (images and links are not touched)
UPDATE settings
SET value = JSON_SET(value,
  '$.slider.slides[0].caption_title', 'Websites and systems built to grow your business',
  '$.slider.slides[0].caption_text', 'Fast, secure and easy to manage, from a simple company site to a complete business system.',
  '$.slider.slides[1].caption_title', 'Automate the busywork. Grow the business.',
  '$.slider.slides[1].caption_text', 'Replace paperwork and spreadsheets with smart tools that save hours every week and show you what is really happening.',
  '$.slider.slides[2].caption_title', 'A brand people trust at first glance',
  '$.slider.slides[2].caption_text', 'Logos, graphics and design that make you look as professional as you really are, everywhere your customers see you.',
  '$.slider.slides[3].caption_title', 'A partner long after launch day',
  '$.slider.slides[3].caption_text', 'Ongoing support, improvements and honest advice from real people who know your business.'
),
updated_at = NOW()
WHERE `key` = 'home_settings' AND JSON_VALID(value) AND JSON_LENGTH(value, '$.slider.slides') >= 4;

-- About page
UPDATE settings
SET value = JSON_SET(value,
  '$.hero_title', 'About Alma Tech Consults',
  '$.hero_subtitle', 'We help businesses build, fix and scale with technology.',
  '$.mission', 'To give every organisation we work with dependable technology that saves time, builds trust with customers and creates room to grow.',
  '$.vision', 'To be the technology partner businesses across Uganda and beyond recommend first, known for systems, websites and support that last.'
),
updated_at = NOW()
WHERE `key` = 'about_settings' AND JSON_VALID(value);
