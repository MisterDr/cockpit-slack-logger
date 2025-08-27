<?php

/**
 * @file
 * SlackLogger event handlers for CRUD operations.
 */

error_log('SlackLogger events.php loaded');

// Content item operations (Collections, Singletons, etc.)
$app->on('content.item.save', function ($modelName, $item, $isUpdate, $collection) use ($app) {
  error_log('SlackLogger - content.item.save triggered: ' . $modelName);
  
  // Check if we should monitor this collection
  if (!$app->module('slacklogger')->shouldMonitorCollection($modelName)) {
    error_log('SlackLogger - skipping ' . $modelName . ' (not in monitored collections)');
    return;
  }
  
  $action = $isUpdate ? 'updated' : 'created';
  
  // Handle different parameter types
  if (is_array($collection) && isset($collection['type'])) {
    $type = $collection['type'];
  } else {
    $type = 'Content';
  }
  
  // Get the collection/model definition to understand the fields
  $modelData = null;
  try {
    if ($type === 'Content') {
      $modelData = $app->module('content')->model($modelName);
    }
  } catch (Exception $e) {
    error_log('SlackLogger - could not load model: ' . $e->getMessage());
  }
  
  // Create detailed message based on action
  if ($isUpdate && $modelData) {
    // For updates, show what changed
    $changes = $app->module('slacklogger')->getItemChanges($item, $modelData);
    $message = "📝 {$type} '{$modelName}' updated";
    $context = [
      'type' => $type,
      'model' => $modelName,
      'item_id' => $item['_id'] ?? 'unknown',
      'action' => $action,
      'changes' => $changes
    ];
  } else {
    // For new items, show the created content details
    $summary = $app->module('slacklogger')->getItemSummary($item, $modelData);
    $message = "✨ {$type} '{$modelName}' created";
    $context = [
      'type' => $type,
      'model' => $modelName,
      'item_id' => $item['_id'] ?? 'unknown',
      'action' => $action,
      'content' => $summary
    ];
  }
  
  $app->module('slacklogger')->sendToSlack($message, $context);
});

$app->on('content.item.remove', function ($modelName, $item, $collection) use ($app) {
  error_log('SlackLogger - content.item.remove triggered: ' . $modelName);
  
  // Check if we should monitor this collection
  if (!$app->module('slacklogger')->shouldMonitorCollection($modelName)) {
    error_log('SlackLogger - skipping ' . $modelName . ' (not in monitored collections)');
    return;
  }
  
  // Handle different parameter types
  if (is_array($collection) && isset($collection['type'])) {
    $type = $collection['type'];
  } else {
    $type = 'Content';
  }
  
  // Show some details about what was deleted
  $deletedSummary = [];
  $keyFields = ['title', 'name'];
  foreach ($keyFields as $field) {
    if (isset($item[$field])) {
      $value = is_string($item[$field]) ? $item[$field] : json_encode($item[$field]);
      if (strlen($value) > 50) {
        $value = substr($value, 0, 50) . '...';
      }
      $deletedSummary[] = ucfirst($field) . ": " . $value;
    }
  }
  
  $message = "🗑️ {$type} '{$modelName}' deleted";
  $app->module('slacklogger')->sendToSlack($message, [
    'type' => $type,
    'model' => $modelName,
    'item_id' => $item['_id'] ?? 'unknown',
    'action' => 'deleted',
    'details' => implode("\n", $deletedSummary)
  ]);
});

// Additional events can be added here as needed
// For now we focus on the main content operations that work

// User authentication events
$app->on('app.user.login', function ($user) use ($app) {
  error_log('SlackLogger - app.user.login triggered');
  
  // Check if user login logging is enabled
  $settings = $app->module('slacklogger')->getSettings();
  if (!isset($settings['log_user_logins']) || !$settings['log_user_logins']) {
    error_log('SlackLogger - user login logging is disabled');
    return;
  }
  
  $message = "👤 User logged in";
  $app->module('slacklogger')->sendToSlack($message, [
    'user' => $user['user'] ?? $user['name'] ?? 'Unknown',
    'action' => 'login'
  ]);
});