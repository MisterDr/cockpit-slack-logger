<?php

/**
 * @file
 * SlackLogger admin interface.
 */

// Bind admin routes
$this->bindClass('SlackLogger\\Controller\\Admin', '/slacklogger');

// Add to Settings page
$this->on('app.settings.collect', function($settings) {
    
    // Add to System group
    if (!isset($settings['System'])) {
        $settings['System'] = [];
    }
    
    $settings['System'][] = [
        'icon' => 'slacklogger:icon.svg',
        'route' => '/slacklogger',
        'label' => 'Slack Logger',
        'permission' => null
    ];
});