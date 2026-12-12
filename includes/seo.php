<?php
declare(strict_types=1);

/** Plain, readable snippets; escape only when writing HTML attributes. */
function seo_snippet(string $text, int $limit = 160): string
{
    $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $text) ?? '';
    $text = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($chars) <= $limit) return $text;
    $chunk = implode('', array_slice($chars, 0, $limit - 1));
    $space = strrpos($chunk, ' ');
    return rtrim($space === false ? $chunk : substr($chunk, 0, $space), ' ,;:-') . '…';
}

/** Defaults for public landing pages. Detail pages supply their own content. */
function seo_page_defaults(string $route): array
{
    $pages = [
        'index.php' => ['Web Design, IT Support & Business Software in Uganda', 'Grow your business with websites, custom software, branding and IT support from Alma Tech Consults in Mbarara, Uganda. Tell us what you want to achieve.'],
        'about.php' => ['Technology Help for Your Business in Uganda', 'Meet Alma Tech Consults in Mbarara, Uganda. Discover how our web design, software, branding and IT support can help your business work smarter and grow.'],
        'services.php' => ['Web Design, Software, Branding & IT Services', 'Need a website, business software, a stronger brand or IT support? Explore Alma Tech services in Uganda and request a quote tailored to your goals.'],
        'projects.php' => ['Website, Software & Design Projects', 'Explore Alma Tech website, software and design projects. Find ideas for your next business upgrade and talk to us about building a solution that fits.'],
        'blog.php' => ['Practical Tech & Digital Marketing Advice', 'Get practical advice on websites, business technology, branding and digital marketing. Explore Alma Tech guides to make informed decisions for your business.'],
        'contact.php' => ['Get Help with Your Website, Software or IT', 'Tell Alma Tech Consults what your business needs. Contact our team in Mbarara, Uganda for web design, software, branding, IT support or a project quote.'],
        'team.php' => ['Meet Your Technology & Design Team', 'Meet the people behind Alma Tech Consults and discover the skills that can help you build a website, improve your brand and solve business technology challenges.'],
        'testimonials.php' => ['Client Experiences with Alma Tech Consults', 'Read client experiences with Alma Tech Consults. Learn about our work and discuss how we can help with your website, branding or business technology needs.'],
        'shop/index.php' => ['Shop Laptops, Gadgets & Tech Accessories in Uganda', 'Find laptops, gadgets, networking devices and tech accessories at Alma Tech Shop. Compare prices, explore product details and order directly on WhatsApp.'],
        'shop/search.php' => ['Find Laptops, Gadgets & Accessories', 'Search Alma Tech Shop for laptops, gadgets and accessories. Compare product details and prices to find the right tech for your work, home or everyday needs.'],
        'shop/request.php' => ['Request a Gadget or Tech Accessory', 'Cannot find the gadget you need? Send Alma Tech a product request with the details or a photo, and let our team help you source the right item.'],
    ];
    $entry = $pages[$route] ?? ['Web, Software & IT Help in Uganda', 'Build your online presence, simplify business tasks and find useful technology with Alma Tech Consults. Explore our services, projects and gadget shop.'];
    return ['title' => $entry[0] . ' | Alma Tech Consults', 'description' => $entry[1]];
}
