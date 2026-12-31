<?php
declare(strict_types=1);

function privacy_policy_default(): array
{
    return [
        'title' => 'Privacy Policy',
        'slug' => 'privacy-policy',
        'meta_title' => 'Privacy Policy | Alma Tech Consults',
        'meta_description' => 'Learn how Alma Tech Consults collects, uses, shares, and protects personal information when you use our website and services.',
        'status' => 'published',
        'content' => <<<'HTML'
<p class="text-muted">Last updated: 31 December 2026</p>
<p>Alma Tech Consults Uganda Limited ("Alma Tech Consults", "we", "us") respects your privacy. This policy explains how we handle personal information when you visit our website, contact us, request a product, use our shop, or engage our services. It applies to this website, not to third-party sites or products that have their own privacy policies.</p>

<h2 class="h4 mt-4">1. Information we collect</h2>
<ul>
  <li><strong>Information you provide:</strong> your name, email address, phone number, organisation, enquiry details, product or service requests, and any files or messages you choose to send us.</li>
  <li><strong>Website and shop activity:</strong> pages and products viewed, search terms, ratings, approximate location derived from your IP address, browser and device information, and technical logs used to operate and protect the site.</li>
  <li><strong>Communications:</strong> correspondence with us by email, phone, WhatsApp, or live chat, including the details needed to respond to your request.</li>
</ul>
<p>Please do not send sensitive personal information unless we specifically ask for it and explain why it is needed.</p>

<h2 class="h4 mt-4">2. How we use information</h2>
<p>We use information to respond to enquiries and quotations; process product requests and provide services; communicate about your request or project; maintain and improve our website and shop; understand usage and measure performance; prevent spam, fraud, and misuse; and comply with applicable legal obligations. Where the law requires consent for a particular use, we will seek it. We do not sell your personal information.</p>

<h2 class="h4 mt-4">3. Cookies and similar technologies</h2>
<p>We use essential cookies and local storage for functions such as login sessions, security checks, and accessibility preferences. If analytics or other optional tools are enabled, they may use cookies or similar technologies to understand site usage. You can control cookies through your browser settings; disabling essential cookies may affect site features. Third-party tools may apply their own cookie practices.</p>

<h2 class="h4 mt-4">4. When information is shared</h2>
<p>We share information only as needed with hosting, email, security, analytics, and support providers that help us run the site and deliver our services; with delivery or service partners when needed to fulfil your request; or when required by law or to protect the rights and safety of our users and business. Our website may use Google reCAPTCHA for form protection, Google Maps for location information, and Tawk.to for live chat. If you choose to contact us through WhatsApp or follow external links, those services receive information under their own policies. Product catalogue information may be synchronised with our Business Manager system; your contact-form details are not part of that catalogue sync.</p>

<h2 class="h4 mt-4">5. Storage, security, and retention</h2>
<p>We use reasonable technical and organisational safeguards to protect information from unauthorised access, loss, or misuse. No internet service can guarantee absolute security. We keep information for as long as reasonably necessary to answer requests, provide services, maintain business records, resolve disputes, and meet legal requirements, then delete or anonymise it when no longer needed. Service providers may process data outside Uganda, subject to applicable safeguards and legal requirements.</p>

<h2 class="h4 mt-4">6. Your choices and rights</h2>
<p>Subject to applicable law, you may ask to access, correct, or delete your personal information, object to or restrict certain processing, or withdraw consent where processing depends on it. You may also contact us with a privacy concern or complaint. To make a request, email <a href="mailto:info@almatechconsults.com">info@almatechconsults.com</a>. We may need to verify your identity before responding.</p>

<h2 class="h4 mt-4">7. Children and external websites</h2>
<p>This website is not directed at children, and we do not knowingly collect personal information from children through it. Links to third-party websites are provided for convenience; we are not responsible for their privacy practices.</p>

<h2 class="h4 mt-4">8. Changes and contact</h2>
<p>We may update this policy as our services or legal requirements change. The updated version will appear here with a revised date. For questions about this policy or how we handle information, contact Alma Tech Consults Uganda Limited at <a href="mailto:info@almatechconsults.com">info@almatechconsults.com</a> or through our <a href="contact">contact page</a>. We are based in Mbarara, Uganda.</p>
HTML,
    ];
}

function privacy_policy_load(mysqli $db): ?array
{
    $stmt = $db->prepare('SELECT title, slug, content, meta_title, meta_description, status, updated_at FROM pages WHERE slug = ? LIMIT 1');
    if (!$stmt) {
        throw new RuntimeException('Could not load the privacy policy.');
    }

    $slug = 'privacy-policy';
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $stmt->bind_result($title, $slug, $content, $metaTitle, $metaDescription, $status, $updatedAt);
    $found = $stmt->fetch();
    $stmt->close();

    return $found ? [
        'title' => $title,
        'slug' => $slug,
        'content' => $content,
        'meta_title' => $metaTitle,
        'meta_description' => $metaDescription,
        'status' => $status,
        'updated_at' => $updatedAt,
    ] : null;
}
