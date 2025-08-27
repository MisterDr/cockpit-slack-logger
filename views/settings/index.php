<kiss-container class="kiss-margin-small" size="small">

    <ul class="kiss-breadcrumbs">
        <li><a href="<?= $this->route('/system') ?>"><?= t('Settings') ?></a></li>
        <li><?= t('Slack Logger') ?></li>
    </ul>

    <vue-view>
        <template>

            <div class="kiss-margin-large-bottom">
                <div class="kiss-size-4 kiss-text-bold kiss-margin-small-bottom"><?= t('Slack Logger') ?></div>
                <div class="kiss-color-muted"><?= t('Send real-time notifications to Slack when content is created, updated, or deleted') ?></div>
            </div>

            <form class="kiss-margin" :class="{'kiss-disabled':saving}" @submit.prevent="save">

                <kiss-card class="kiss-padding-large" theme="contrast bordered">
                    
                    <div class="kiss-margin">
                        <label><?= t('Enable Slack Logger') ?></label>
                        <field-boolean v-model="settings.enabled"></field-boolean>
                    </div>

                    <div v-if="settings.enabled" class="kiss-margin">
                        <label><?= t('Slack Webhook URL') ?></label>
                        <input class="kiss-input" type="url" v-model="settings.webhook_url" placeholder="https://hooks.slack.com/services/..." />
                        <div class="kiss-color-muted kiss-size-small kiss-margin-small-top">
                            <?= t('Get your webhook URL from') ?> <a href="https://api.slack.com/apps" target="_blank" class="kiss-link"><?= t('Slack App Dashboard') ?></a> → <?= t('Your App') ?> → <?= t('Incoming Webhooks') ?>
                        </div>
                    </div>

                    <div v-if="settings.enabled" class="kiss-margin">
                        <label><?= t('Channel Override') ?></label>
                        <input class="kiss-input" type="text" v-model="settings.channel" placeholder="#general" />
                        <div class="kiss-color-muted kiss-size-small kiss-margin-small-top">
                            <?= t('Optional: Override default channel (include # for channels or @ for users)') ?>
                        </div>
                    </div>

                    <div v-if="settings.enabled" class="kiss-margin">
                        <label><?= t('Log User Logins') ?></label>
                        <field-boolean v-model="settings.log_user_logins"></field-boolean>
                        <div class="kiss-color-muted kiss-size-small kiss-margin-small-top">
                            <?= t('Send notifications to Slack when users log in') ?>
                        </div>
                    </div>

                    <div v-if="settings.enabled" class="kiss-margin">
                        <label><?= t('Monitor Collections') ?></label>
                        <div class="kiss-color-muted kiss-size-small kiss-margin-small-bottom">
                            <?= t('Select which collections/singletons to monitor. Leave empty to monitor all.') ?>
                        </div>
                        
                        <div v-if="collections.length > 0" class="kiss-margin-small-top">
                            <div v-for="collection in collections" :key="collection.name" class="kiss-margin-small">
                                <field-boolean 
                                    v-model="settings.monitored_collections[collection.name]"
                                    class="kiss-display-inline kiss-margin-small-right">
                                </field-boolean>
                                <label class="kiss-display-inline kiss-margin-small-left">
                                    <icon class="kiss-margin-small-right">{{ collection.icon }}</icon>
                                    {{ collection.label }} ({{ collection.name }})
                                </label>
                            </div>
                        </div>
                        
                        <div v-if="collections.length === 0" class="kiss-color-muted kiss-text-center kiss-padding">
                            <?= t('Loading collections...') ?>
                        </div>
                    </div>

                    <div v-if="settings.enabled && settings.webhook_url" class="kiss-margin">
                        <button type="button" class="kiss-button kiss-button-primary" @click="testWebhook">
                            <?= t('Test Webhook') ?>
                        </button>
                    </div>

                </kiss-card>

                <div class="kiss-margin-top kiss-flex kiss-flex-middle">
                    <button type="submit" class="kiss-button kiss-button-primary" :disabled="saving">
                        <?= t('Save') ?>
                    </button>
                    <a class="kiss-button kiss-margin-left" href="<?= $this->route('/system') ?>"><?= t('Cancel') ?></a>
                </div>

            </form>

        </template>

        <script type="module">

            export default {

                data() {
                    return {
                        settings: Object.assign({
                            enabled: false,
                            webhook_url: '',
                            channel: '',
                            log_user_logins: true,
                            monitored_collections: {}
                        }, <?= json_encode($settings, JSON_NUMERIC_CHECK) ?> || {}),
                        collections: <?= json_encode($collections ?? [], JSON_NUMERIC_CHECK) ?>,
                        saving: false
                    }
                },

                mounted() {
                    // Ensure monitored_collections is an object, not array
                    if (Array.isArray(this.settings.monitored_collections)) {
                        this.settings.monitored_collections = {};
                    }
                    
                    // Initialize all collections as false if not set
                    const monitoredCollections = {...this.settings.monitored_collections};
                    this.collections.forEach(collection => {
                        if (monitoredCollections[collection.name] === undefined) {
                            monitoredCollections[collection.name] = false;
                        }
                    });
                    this.settings.monitored_collections = monitoredCollections;
                },

                methods: {

                    save() {
                        this.saving = true;
                        
                        console.log('Vue settings object:', this.settings);
                        console.log('Monitored collections:', this.settings.monitored_collections);
                        console.log('Sending payload:', {settings: this.settings});

                        this.$request('/slacklogger/save', {settings: this.settings}).then((data) => {
                            
                            if (data && data.settings) {
                                this.$notify("<?= t('Settings saved') ?>", "success");
                                this.settings = data.settings;
                            }

                        }).catch((error) => {
                            this.$notify(error.message || "<?= t('Failed to save settings') ?>", "danger");
                        }).finally(() => {
                            this.saving = false;
                        });
                    },

                    testWebhook() {
                        
                        if (!this.settings.webhook_url) {
                            this.$notify("<?= t('Please enter a webhook URL first') ?>", "danger");
                            return;
                        }

                        this.$notify("<?= t('Sending test message...') ?>", "info");

                        this.$request('/slacklogger/test', {webhook_url: this.settings.webhook_url}).then((data) => {
                            this.$notify("<?= t('Test message sent successfully!') ?>", "success");
                        }).catch((error) => {
                            this.$notify(error.message || "<?= t('Failed to send test message') ?>", "danger");
                        });
                    }
                }
            }

        </script>

    </vue-view>

</kiss-container>