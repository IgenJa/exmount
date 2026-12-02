<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
$admin = require_admin();

action_guard(static function () use ($admin): void {
    $keys = [
        'hero_kicker', 'hero_title', 'hero_text', 'intro_title', 'intro_text',
        'benefit_1_title', 'benefit_1_text', 'benefit_2_title', 'benefit_2_text',
        'benefit_3_title', 'benefit_3_text', 'benefit_4_title', 'benefit_4_text',
        'cta_trainings', 'cta_register', 'cta_programs', 'cta_about', 'cta_contact',
        'about_title', 'about_intro', 'about_mission_title', 'about_mission',
        'about_philosophy_title', 'about_philosophy', 'footer_text', 'privacy_policy',
        'contact_address', 'contact_phone', 'contact_email', 'contact_hours',
        'meta_home_title', 'meta_home_description', 'meta_trainings_title', 'meta_trainings_description',
        'meta_pricing_title', 'meta_pricing_description', 'meta_about_title', 'meta_about_description',
        'meta_faq_title', 'meta_faq_description', 'meta_contact_title', 'meta_contact_description',
        'meta_privacy_title', 'meta_privacy_description',
    ];
    foreach ($keys as $key) {
        if (array_key_exists($key, $_POST)) {
            save_content($key, post_string($key, 20000));
        }
    }
    foreach (['social_facebook', 'social_instagram', 'social_youtube', 'social_tiktok'] as $key) {
        if (array_key_exists($key, $_POST)) {
            save_content($key, https_url_or_empty(post_string($key, 300)));
        }
    }
    if (array_key_exists('map_embed_url', $_POST)) {
        $map = trim((string) $_POST['map_embed_url']);
        if (!map_embed_is_safe($map)) {
            throw new AppException('A térkép címe csak OpenStreetMap vagy Google Maps https hivatkozás lehet.');
        }
        save_content('map_embed_url', $map);
    }
    if (!empty($_FILES['hero_image']['name'])) {
        $old = content('hero_image');
        $path = store_upload($_FILES['hero_image'], 'content');
        delete_managed_upload($old);
        save_content('hero_image', $path);
    }
    log_activity('content_saved', 'Weboldal tartalma módosítva.', (int) $admin['id'], 'admin', 'content', null);
    flash('success', 'A weboldal tartalma mentésre került.');
    redirect('admin/tartalom.php');
}, 'admin/tartalom.php');
