<?php

/**
 * @file
 * SlackLogger addon bootstrap implementation.
 */

$this->module('slacklogger')->extend([

  'enabled' => FALSE,

  'sendToSlack' => function($message, array $context = []) {
    error_log('SlackLogger sendToSlack called: ' . $message);
    error_log('SlackLogger enabled: ' . ($this->enabled ? 'true' : 'false'));
    error_log('SlackLogger webhook_url: ' . ($this->webhook_url ?? 'not set'));
    
    if (!$this->enabled || !isset($this->webhook_url) || empty($this->webhook_url)) {
      error_log('SlackLogger - sendToSlack aborted: not enabled or no webhook URL');
      return;
    }

    $user = $this->app->helper('auth')->getUser();
    $username = $user ? $user['user'] : 'System';
    
    error_log('SlackLogger - user: ' . $username);
    
    // Create Slack message payload
    $payload = [
      'text' => $message,
      'username' => 'Cockpit CMS',
      'icon_emoji' => ':gear:',
      'attachments' => [
        [
          'color' => $this->getColorByAction($message),
          'fields' => [
            [
              'title' => 'User',
              'value' => $username,
              'short' => true
            ],
            [
              'title' => 'Action',
              'value' => $this->extractAction($message),
              'short' => true
            ]
          ],
          'footer' => 'Cockpit CMS',
          'ts' => time()
        ]
      ]
    ];

    // Add context fields if available
    if (!empty($context)) {
      foreach ($context as $key => $value) {
        if ($key !== 'user' && !is_array($value)) {
          // Special handling for detailed fields
          $shortField = true;
          if (in_array($key, ['changes', 'content', 'details'])) {
            $shortField = false; // Make these fields full width
          }
          
          $payload['attachments'][0]['fields'][] = [
            'title' => ucfirst(str_replace('_', ' ', $key)),
            'value' => (string)$value,
            'short' => $shortField
          ];
        }
      }
    }

    error_log('SlackLogger - sending payload: ' . json_encode($payload));
    $this->sendWebhook($payload);
  },

  'sendWebhook' => function($payload) {
    $json = json_encode($payload);
    
    error_log('SlackLogger - webhook URL: ' . $this->webhook_url);
    error_log('SlackLogger - sending JSON: ' . $json);
    
    $ch = curl_init($this->webhook_url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($json)
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    error_log('SlackLogger - webhook response: ' . $result);
    error_log('SlackLogger - HTTP code: ' . $httpCode);
    if ($error) {
      error_log('SlackLogger - curl error: ' . $error);
    }
    
    return $result;
  },

  'getColorByAction' => function($message) {
    $message = strtolower($message);
    
    if (strpos($message, 'created') !== false || strpos($message, 'added') !== false) {
      return 'good'; // Green
    }
    if (strpos($message, 'updated') !== false || strpos($message, 'saved') !== false) {
      return 'warning'; // Orange/Yellow  
    }
    if (strpos($message, 'removed') !== false || strpos($message, 'deleted') !== false) {
      return 'danger'; // Red
    }
    
    return '#36a64f'; // Default green
  },

  'extractAction' => function($message) {
    $words = explode(' ', $message);
    return ucfirst(end($words)); // Last word usually contains the action
  },

  'saveSettings' => function ($settings) {
    $this->app->dataStorage->setKey('cockpit/options', 'slacklogger.settings', $settings);
    return $settings;
  },

  'getSettings' => function() {
    $defaults = [
      'enabled' => false,
      'webhook_url' => '',
      'channel' => '',
      'log_user_logins' => true,
      'monitored_collections' => (object)[]
    ];
    
    $settings = array_replace_recursive(
      $defaults,
      $this->app->dataStorage->getKey('cockpit/options', 'slacklogger.settings', []),
      $this->app['config']['slacklogger'] ?? []
    );

    return $settings;
  },

  'getItemChanges' => function($item, $modelData) {
    $changes = [];
    
    // Show modification time
    if (isset($item['_modified']) && $item['_modified']) {
      $changes[] = "⏰ Modified: " . date('Y-m-d H:i:s', $item['_modified']);
    }
    
    // Show all current field values (current state after update)
    $importantFields = ['title', 'name', 'content', 'text', 'description', 'status', 'published', 'active'];
    
    foreach ($item as $field => $value) {
      // Skip internal fields
      if (strpos($field, '_') === 0) continue;
      
      // Prioritize important fields or show all non-empty fields
      if (in_array($field, $importantFields) || (!empty($value) && count($changes) < 8)) {
        $displayValue = $this->formatFieldValue($value);
        $changes[] = "📝 " . ucfirst($field) . ": " . $displayValue;
      }
    }
    
    if (empty($changes)) {
      $changes[] = "Item updated (no field details available)";
    }
    
    return implode("\n", $changes);
  },

  'formatFieldValue' => function($value) {
    if (is_null($value)) {
      return "(empty)";
    }
    
    if (is_bool($value)) {
      return $value ? "true" : "false";
    }
    
    if (is_array($value) || is_object($value)) {
      $json = json_encode($value);
      return strlen($json) > 100 ? substr($json, 0, 100) . "..." : $json;
    }
    
    $stringValue = (string)$value;
    if (strlen($stringValue) > 100) {
      return substr($stringValue, 0, 100) . "...";
    }
    
    return $stringValue;
  },

  'getItemSummary' => function($item, $modelData) {
    $summary = [];
    
    // Show creation time
    if (isset($item['_created']) && $item['_created']) {
      $summary[] = "⏰ Created: " . date('Y-m-d H:i:s', $item['_created']);
    }
    
    // Show all field values for new items
    $importantFields = ['title', 'name', 'content', 'text', 'description', 'status', 'published', 'active'];
    
    foreach ($item as $field => $value) {
      // Skip internal fields except _id
      if (strpos($field, '_') === 0 && $field !== '_id') continue;
      
      // Show important fields or non-empty fields
      if (in_array($field, $importantFields) || (!empty($value) && count($summary) < 8)) {
        $displayValue = $this->formatFieldValue($value);
        $summary[] = "✨ " . ucfirst($field) . ": " . $displayValue;
      }
    }
    
    if (count($summary) <= 1) {
      $summary[] = "New item created";
    }
    
    return implode("\n", $summary);
  },

  'shouldMonitorCollection' => function($modelName) {
    $settings = $this->getSettings();
    $monitoredCollections = $settings['monitored_collections'];
    
    // Convert object to array for easier handling
    if (is_object($monitoredCollections)) {
      $monitoredCollections = (array)$monitoredCollections;
    }
    
    // If no collections are selected (empty or all false), monitor all
    if (empty($monitoredCollections)) {
      return true;
    }
    
    // Check if any collection is actually enabled
    $hasEnabledCollections = false;
    foreach ($monitoredCollections as $enabled) {
      if ($enabled) {
        $hasEnabledCollections = true;
        break;
      }
    }
    
    // If no collections are enabled, monitor all
    if (!$hasEnabledCollections) {
      return true;
    }
    
    // Check if this specific collection is enabled
    return isset($monitoredCollections[$modelName]) && $monitoredCollections[$modelName];
  },

]);

// Initialize SlackLogger immediately (not in event)
error_log('SlackLogger bootstrap.php loading');

// Load settings (config.yaml can override db settings)  
$settings = array_replace_recursive(
  $app->dataStorage->getKey('cockpit/options', 'slacklogger.settings', []),
  $app['config']['slacklogger'] ?? []
);

error_log('SlackLogger bootstrap - Settings loaded: ' . json_encode($settings));

// Also set the monitored collections for easy access
$this->module('slacklogger')->monitored_collections = $settings['monitored_collections'] ?? [];

// Stop here if no settings or not enabled
if (!isset($settings['enabled']) || !$settings['enabled']) {
  error_log('SlackLogger - Not enabled, skipping event loading');
} else {
  // Configure the module
  $this->module('slacklogger')->enabled = TRUE;
  $this->module('slacklogger')->webhook_url = $settings['webhook_url'] ?? '';

  error_log('SlackLogger - Module configured and enabled');

  // Load event listeners
  include_once __DIR__ . '/events.php';
  
  error_log('SlackLogger - Events loaded');
}

// Load admin related code
$this->on('app.admin.init', function() {
  include(__DIR__.'/admin.php');
});