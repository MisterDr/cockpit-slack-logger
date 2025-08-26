<?php

namespace SlackLogger\Controller;

use App\Controller\App;

class Admin extends App {

    public function index() {

        $settings = $this->module('slacklogger')->getSettings();
        
        // Get all available collections and singletons
        $collections = [];
        
        // Get Content collections
        if ($this->module('content')) {
            $contentModels = $this->module('content')->models();
            foreach ($contentModels as $name => $model) {
                $collections[] = [
                    'name' => $name,
                    'label' => $model['label'] ?? $name,
                    'type' => 'content',
                    'icon' => 'storage'
                ];
            }
        }
        
        // Sort collections by label
        usort($collections, function($a, $b) {
            return strcasecmp($a['label'], $b['label']);
        });

        return $this->render('slacklogger:views/settings/index.php', compact('settings', 'collections'));
    }

    public function save() {

        $settings = $this->param('settings');
        
        // Debug logging
        error_log('SlackLogger save() called');
        error_log('Raw input: ' . file_get_contents('php://input'));
        error_log('POST data: ' . json_encode($_POST));
        error_log('Settings param: ' . json_encode($settings));
        
        if (!$settings) {
            return $this->stop(['error' => 'Settings data is missing'], 400);
        }

        // Validate webhook URL
        if (isset($settings['webhook_url']) && !empty($settings['webhook_url'])) {
            if (!filter_var($settings['webhook_url'], FILTER_VALIDATE_URL)) {
                return $this->stop(['error' => 'Invalid webhook URL'], 400);
            }
            if (strpos($settings['webhook_url'], 'hooks.slack.com') === false) {
                return $this->stop(['error' => 'Please provide a valid Slack webhook URL'], 400);
            }
        }

        $result = $this->module('slacklogger')->saveSettings($settings);
        
        if ($result) {
            return ['success' => true, 'settings' => $result];
        }

        return $this->stop(['error' => 'Failed to save settings'], 500);
    }

    public function test() {
        
        $webhook_url = $this->param('webhook_url');
        
        if (!$webhook_url) {
            return $this->stop(['error' => 'Webhook URL is required'], 400);
        }

        // Temporarily set webhook URL for test
        $this->module('slacklogger')->webhook_url = $webhook_url;
        $this->module('slacklogger')->enabled = true;

        // Send test message
        $this->module('slacklogger')->sendToSlack('Test message from Cockpit CMS', [
            'test' => 'true',
            'action' => 'test'
        ]);

        return ['success' => true, 'message' => 'Test message sent to Slack'];
    }
}