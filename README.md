# Cockpit CMS Slack Logger

A simplified logging addon for Cockpit CMS that sends notifications to Slack when content is created, updated, or deleted.

## Features

- Real-time Slack notifications for CRUD operations
- Support for Collections, Singletons, Trees, and Assets
- User authentication logging
- Simple webhook-based integration
- Color-coded messages based on action type
- Test webhook functionality
- Docker-compatible

## Installation

1. Copy the `SlackLogger` folder to your Cockpit CMS `addons` directory
2. Access the Slack Logger settings at `/settings/slacklogger` in your Cockpit admin
3. Configure your Slack webhook URL
4. Enable the logger

## Slack Webhook Setup

1. Go to [Slack App Dashboard](https://api.slack.com/apps)
2. Create a new app or select existing one
3. Go to "Incoming Webhooks" and activate them
4. Click "Add New Webhook to Workspace"
5. Choose the channel and copy the webhook URL
6. Paste the URL in the SlackLogger settings

## Supported Events

- **Collections**: Entry create/update/delete, Collection create/update/delete
- **Singletons**: Data update/delete
- **Trees**: Item create/update/delete
- **Assets**: Upload/delete
- **Media**: Upload/delete files
- **Authentication**: User login/logout

## Configuration

Settings can be configured via the admin UI or by adding to `config/config.yaml`:

```yaml
slacklogger:
  enabled: true
  webhook_url: "https://hooks.slack.com/services/YOUR/WEBHOOK/URL"
  channel: "#general"  # Optional channel override
```

## Message Format

Messages include:
- Action performed (created, updated, deleted)
- User who performed the action
- Content type and name
- Timestamp
- Color coding (green for create, yellow for update, red for delete)

## Docker Compatibility

This addon is designed to work with Cockpit CMS running in Docker containers. No additional configuration is needed for Docker environments.