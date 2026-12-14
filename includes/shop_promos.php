<?php
declare(strict_types=1);

function shop_promotion_slides(): array
{
    $slides = json_decode(setting('shop_promos', '[]'), true);
    $slides = is_array($slides) ? array_values(array_filter($slides, 'is_array')) : [];
    return $slides ?: [
        ['eyebrow' => 'Alma Tech Shop', 'title' => 'Tech that fits your everyday life', 'text' => 'Browse practical gadgets, accessories, and home tech, then order directly on WhatsApp.', 'link_label' => 'Explore products', 'link_url' => '/shop/', 'image' => ''],
        ['eyebrow' => 'Need something specific?', 'title' => 'Tell us what you are looking for', 'text' => 'Cannot see it in the catalogue? Send a request and our team will help you source it.', 'link_label' => 'Request a gadget', 'link_url' => '/shop/request', 'image' => ''],
    ];
}
