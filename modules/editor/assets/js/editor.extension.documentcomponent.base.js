import PQueue from 'p-queue';
import { TimeoutPromise } from './editor.timeoutpromise.js';
import { DocumentUri } from './editor.documenturi.js';
import { host as inspectorHost } from '../../../backend/vuecomponents/inspector/assets/js/classes/index.js';
import { modalUtils } from '../../../backend/vuecomponents/modal/assets/js/classes/index.js';

function patchDocumentMetadata(documentMetadata, responseMetadata) {
    if (!responseMetadata) {
        return;
    }

    Object.keys(responseMetadata).forEach((property) => {
        documentMetadata[property] = responseMetadata[property];
    });

    // Vue 3: Use delete operator
    delete documentMetadata.isNewDocument;
}

export const DocumentComponentBase = {
    mixins: [oc.vueHotkeyMixin],
    props: {
        componentData: Object
    },
    data: function () {
        const result = {
            initializing: true,
            processing: false,
            errorLoadingDocument: null,
            documentHeaderCollapsed: false,
            documentFullScreen: false,
            documentData: {},
            lastSavedDocumentData: {},
            documentMetadata: {},
            // Vue 3: Reactive mirror of componentData.key since componentData
            // is markRaw and its properties are not tracked by Vue reactivity
            documentKey: this.componentData.key,
            // Vue 3: Mark as raw to prevent reactivity breaking private class fields
            ajaxQueue: Vue.markRaw(new PQueue({ concurrency: 1 })),
            abortController: Vue.markRaw(new AbortController()),
            autoUpdateNavigatorNodeLabel: true,

            documentSavedMessage: $.oc.editor.getLangStr('editor::lang.common.document_saved'),
            documentReloadedMessage: $.oc.editor.getLangStr('editor::lang.common.document_reloaded'),
            documentDeletedMessage: $.oc.editor.getLangStr('editor::lang.common.document_deleted'),
            documentSettingsPopupTitle: $.oc.editor.getLangStr('editor::lang.common.document'),
            documentTitleProperty: 'title',

            componentHotkeys: {
                'shift+option+w': this.onCloseTabHotkey
            }
        };

        if (this.componentData.metadata) {
            result.documentMetadata = $.oc.vueUtils.getCleanObject(this.componentData.metadata);
        }

        if (this.componentData.document) {
            result.documentData = $.oc.vueUtils.getCleanObject(this.componentData.document);
        }

        return result;
    },

    computed: {
        isDocumentChanged: function computeIsDocumentChanged() {
            if (this.initializing) {
                return false;
            }

            if (this.isNewDocument) {
                return true;
            }

            const current = JSON.stringify(this.cleanDocumentData);
            const saved = JSON.stringify(this.lastSavedDocumentData);

            return current != saved;
        },

        cleanDocumentData: function computeCleanDocumentData() {
            return $.oc.vueUtils.getCleanObject(this.documentData);
        },

        documentNavigatorNode: function computeDocumentNavigatorNode() {
            return this.store.findNavigatorNode(this.documentUri);
        },

        namespace: function computeNamespace() {
            return this.componentData.namespace;
        },

        extension: function computeExtension() {
            return this.store.getExtension(this.namespace);
        },

        documentType: function computeDocumentType() {
            return this.componentData.documentType;
        },

        isNewDocument: function computeIsNewDocument() {
            if (this.documentMetadata.isNewDocument) {
                return true;
            }

            return false;
        },

        documentUriObj: function computeDocumentUriObj() {
            return new DocumentUri(this.namespace, this.documentType, this.documentKey);
        },

        documentUri: function computeDocumentUri() {
            return this.documentUriObj.uri;
        },

        store: function computeStore() {
            return $.oc.editor.store;
        },

        application: function computeApplication() {
            return $.oc.editor.application;
        },

        hasSettingsForm: function computeHasSettingsForm() {
            return this.extension.hasSettingFormFields(this.documentType);
        },

        editorUserData: function computeUserData() {
            return this.store.state.userData;
        },

        isDirectDocumentMode: function computeIsDirectDocumentMode() {
            return $.oc.editor.application.isDirectDocumentMode;
        },

        directDocumentIcon: function computeDirectDocumentIcon() {
            return this.isDirectDocumentMode ? this.componentData.tabIcon : null
        }
    },

    methods: {
        ajaxRequest: function ajaxRequest(handler, requestData) {
            const signal = this.abortController.signal;
            return this.ajaxQueue.add(
                () => $.oc.editor.application.ajaxRequest(handler, requestData, { signal }),
                { signal }
            );
        },

        trans: function trans(key) {
            return $.oc.editor.getLangStr(key);
        },

        updateTabLabel: function updateTabLabel(label) {
            this.store.tabManager.updateTabLabel(label, this.documentUri);
        },

        setTabHasChanges: function setTabHasChanges(hasChanges) {
            this.store.tabManager.setTabHasChanges(hasChanges, this.documentUri);
        },

        documentLoaded: function documentLoaded(data) {},

        documentCreated: function documentCreated() {},

        documentCreatedOrLoaded: function documentCreatedOrLoaded() {},

        documentSaved: function documentSaved(data, prevData) {},

        requestDocumentFromServer: async function requestDocumentFromServer(
            extraData,
            suppressGlobalDocumentError
        ) {
            try {
                const data = await this.loadDocument(
                    this.namespace,
                    {
                        type: this.documentType,
                        key: this.componentData.key
                    },
                    extraData,
                    suppressGlobalDocumentError
                );

                // loadDocument returns the error object on failure, check for valid response
                if (!data || data instanceof Error || data.document === undefined) {
                    // Error was already handled in loadDocument, just return
                    return data;
                }

                this.lastSavedDocumentData = $.oc.vueUtils.getCleanObject(data.document);
                this.documentData = data.document;
                this.documentMetadata = data.metadata;

                return data;
            }
            catch (error) {
                if (!suppressGlobalDocumentError) {
                    this.$emit('tabfatalerror');
                }
                console.error(error);
                return error;
            }
        },

        loadDocument: async function loadDocument(extension, documentData, extraData, suppressGlobalDocumentError) {
            const timeoutPromise = new TimeoutPromise();

            try {
                const data = await this.ajaxRequest('onCommand', {
                    extension: extension,
                    command: 'onOpenDocument',
                    documentData: documentData,
                    extraData: typeof extraData === 'object' ? extraData : {}
                });

                await timeoutPromise.make(data);

                this.initializing = false;
                this.processing = false;

                return data;
            }
            catch (error) {
                if (!suppressGlobalDocumentError) {
                    if (error.status === 0) {
                        this.errorLoadingDocument = 'Error connecting to the server.';
                    }
                    else {
                        this.errorLoadingDocument = $.oc.editor.page.getAjaxErrorMessage(error) || error.responseText;
                    }
                }
                this.initializing = false;
                this.processing = false;

                return error;
            }
        },

        getSaveDocumentData: function getSaveDocumentData(inspectorDocumentData) {
            throw new Error('getSaveDocumentData must be implemented in DocumentComponentBase descendants.');
        },

        getSaveEnvelope: function getSaveEnvelope(documentData) {
            return null;
        },

        getMainUiDocumentProperties: function getMainUiDocumentProperties() {
            throw new Error(
                'getMainUiDocumentProperties must be implemented in DocumentComponentBase descendants. This method must return a list of properties that can be edited without opening the Settings popup.'
            );
        },

        getConflictResolver: function getConflictResolver() {
            if (!this.$refs.conflictResolver) {
                throw new Error('conflictResolver reference must exist.');
            }

            return this.$refs.conflictResolver;
        },

        getDocumentSavedMessage: function getDocumentSavedMessage(responseData) {
            return this.documentSavedMessage;
        },

        saveDocument: async function saveDocument(force, inspectorDocumentData, extraData, noSavedMessage) {
            $(document).trigger('vue.beforeRequest');

            const documentData = this.getSaveDocumentData(inspectorDocumentData);
            const timeoutPromise = new TimeoutPromise();
            const lastSavedData = inspectorDocumentData ? inspectorDocumentData : this.documentData;
            const isNewDocument = this.documentMetadata.isNewDocument;
            const saveEnvelope = this.getSaveEnvelope(documentData);

            this.processing = true;

            try {
                const requestData = {
                    extension: this.namespace,
                    command: 'onSaveDocument',
                    documentData: documentData,
                    documentMetadata: this.documentMetadata,
                    documentForceSave: force ? 1 : 0,
                    extraData: typeof extraData === 'object' ? extraData : null
                };

                if (saveEnvelope) {
                    requestData.__ajax = saveEnvelope;
                }

                let data = await this.ajaxRequest('onCommand', requestData);

                await timeoutPromise.make(data);

                this.processing = false;
                if (data.mtimeMismatch) {
                    return this.handleDocumentTimeMismatch(inspectorDocumentData, extraData, noSavedMessage);
                }
                else {
                    patchDocumentMetadata(this.documentMetadata, data.metadata);

                    const prevDocumentData = this.lastSavedDocumentData;
                    this.lastSavedDocumentData = $.oc.vueUtils.getCleanObject(lastSavedData);

                    if (isNewDocument) {
                        // Compute the reveal URI from metadata since documentKey
                        // has not yet been updated (watcher runs asynchronously)
                        const revealUri = this.documentMetadata.uniqueKey
                            ? new DocumentUri(this.namespace, this.documentType, this.documentMetadata.uniqueKey).uri
                            : this.documentUri;

                        this.store.refreshExtensionNavigatorNodes(this.namespace, this.documentType).then(() => {
                            $.oc.editor.application.revealNavigatorNode(revealUri);
                        });
                    }

                    if (!noSavedMessage) {
                        oc.snackbar.show(this.getDocumentSavedMessage(data));
                    }

                    this.documentSaved(data, prevDocumentData);

                    $.oc.editor.application.postDirectDocumentSavedMessage();

                    return data;
                }
            } catch (error) {
                this.handleDocumentSaveError(error, inspectorDocumentData);
                throw error;
            }
        },

        handleDocumentTimeMismatch: async function handleDocumentTimeMismatch(inspectorDocumentData, extraData, noSavedMessage) {
            let resolution = null;

            try {
                resolution = await this.getConflictResolver().requestResolution();
            } catch (error) {
                return error;
            }

            if (resolution == 'save') {
                return this.saveDocument(true, inspectorDocumentData, extraData, noSavedMessage);
            }

            // Reloading the document
            //
            this.processing = true;
            const data = await this.requestDocumentFromServer();
            oc.snackbar.show(this.documentReloadedMessage);

            // The order of these hooks are important
            //
            this.documentCreatedOrLoaded();
            this.documentLoaded(data);
            return data;
        },

        shouldDisplayDocumentSaveErrorPopup: function shouldDisplayDocumentSaveErrorPopup(error) {
            return true;
        },

        handleDocumentSaveError: function handleDocumentSaveError(error, inspectorDocumentData) {
            this.processing = false;
            let errorText = error.responseText;

            if (error.responseJSON) {
                // String error message
                if (typeof error.responseJSON === 'string') {
                    errorText = error.responseJSON;
                }
                // Larajax response format
                else if (error.responseJSON.$env) {
                    const ajax = error.responseJSON.$env;

                    // Check for validation errors
                    if (ajax.invalid && Object.keys(ajax.invalid).length > 0) {
                        const keys = Object.keys(ajax.invalid);
                        const firstFieldName = keys[0];
                        const message = ajax.invalid[firstFieldName][0];

                        if (message) {
                            errorText = message;
                        }

                        if (
                            !inspectorDocumentData &&
                            firstFieldName &&
                            this.getMainUiDocumentProperties().indexOf(firstFieldName) === -1
                        ) {
                            this.openSettingsForm();
                        }
                    }
                    // Check for general error message
                    else if (ajax.message) {
                        errorText = ajax.message;
                    }
                }
            }

            if (!errorText && error.status === 0) {
                errorText = 'Error connecting to the server.';
            }

            if (this.shouldDisplayDocumentSaveErrorPopup(error)) {
                modalUtils.showAlert(
                    $.oc.editor.getLangStr('editor::lang.common.error_saving'),
                    errorText
                );
            }
        },

        closeDocumentTab: function closeDocumentTab(force) {
            if (force) {
                this.setTabHasChanges(false);
            }

            this.store.tabManager.closeTabByKey(this.documentUri);
        },

        deleteDocument: async function deleteDocument(extension) {
            try {
                await modalUtils.showConfirm(
                    $.oc.editor.getLangStr('backend::lang.form.delete'),
                    $.oc.editor.getLangStr('editor::lang.common.confirm_delete'),
                    {
                        isDanger: true,
                        buttonText: $.oc.editor.getLangStr('backend::lang.form.confirm')
                    }
                );
            } catch (error) {
                return error;
            }

            this.processing = true;

            try {
                const data = await this.ajaxRequest('onCommand', {
                    extension: this.namespace,
                    command: 'onDeleteDocument',
                    documentMetadata: this.documentMetadata
                });

                this.processing = false;
                this.closeDocumentTab(true);
                this.store.deleteNavigatorNode(this.documentUri);
                oc.snackbar.show(this.documentDeletedMessage);

                return data;
            } catch (error) {
                this.processing = false;

                $.oc.editor.page.showAjaxErrorAlert(
                    error,
                    $.oc.editor.getLangStr('editor::lang.common.error_deleting')
                );

                return error;
            }
        },

        openSettingsForm: function openSettingsForm() {
            const settingsFields = this.extension.getSettingsFormFields(this.documentType);

            inspectorHost
                .showModal(
                    this.documentSettingsPopupTitle,
                    this.documentData,
                    settingsFields,
                    'editor-document-settings',
                    {
                        buttonText: this.trans('editor::lang.common.apply_and_save'),
                        resizableWidth: true,
                        beforeApplyCallback: this.onBeforeSettingsInspectorApply
                    }
                )
                .then($.noop, $.noop);
        },

        updateNavigatorNodeUserData: function updateNavigatorNodeUserData(title) {},

        updateEditorUiForDocument: function updateEditorUiForDocument() {
            const title =
                this.documentData[this.documentTitleProperty].length > 0
                    ? this.documentData[this.documentTitleProperty]
                    : 'No name';
            this.updateTabLabel(title);

            if (this.documentNavigatorNode && this.documentMetadata.uniqueKey) {
                if (this.autoUpdateNavigatorNodeLabel) {
                    this.store.triggerDocumentNodesUpdatedEvent(this.documentUriObj);
                    this.documentNavigatorNode.label = title;
                }

                this.updateNavigatorNodeUserData(title);
            }

            // This propagates the new unique key to the
            // Navigator and Tabs. Since componentData is markRaw,
            // we must handle the key change explicitly here rather
            // than relying on a Vue watcher.
            //
            if (this.documentMetadata.uniqueKey && this.documentKey !== this.documentMetadata.uniqueKey) {
                const oldKey = this.documentKey;
                this.componentData.key = this.documentMetadata.uniqueKey;
                this.documentKey = this.documentMetadata.uniqueKey;

                const oldUri = new DocumentUri(this.namespace, this.documentType, oldKey).uri;
                const newUri = new DocumentUri(this.namespace, this.documentType, this.componentData.key).uri;
                const navigatorNode = this.store.findNavigatorNode(oldUri);

                if (navigatorNode) {
                    navigatorNode.uniqueKey = newUri;
                    $.oc.editor.application.navigatorNodeKeyChanged(oldUri, newUri);
                }

                this.store.tabManager.setTabKey(oldUri, newUri);
                this.$emit('tabkeychanged', oldUri, newUri);
            }
        },

        isDocumentTabVisible: function() {
            return $(this.$el).is(':visible');
        },

        canHandleHotkey: function () {
            return this.isDocumentTabVisible() && !$.oc.modalFocusManager.hasHotkeyBlockingAbove(null);
        },

        onBeforeSettingsInspectorApply: function onBeforeSettingsInspectorApply(inspectorDocumentData) {
            return this.saveDocument(false, inspectorDocumentData);
        },

        onParentTabClose: function onParentTabClose() {
            if (!this.isDocumentChanged || this.errorLoadingDocument) {
                return true;
            }

            return modalUtils.showConfirm(
                $.oc.editor.getLangStr('backend::lang.tabs.close'),
                $.oc.editor.getLangStr('backend::lang.form.confirm_tab_close'),
                {
                    isDanger: true,
                    buttonText: $.oc.editor.getLangStr('editor::lang.common.discard_changes')
                }
            );
        },

        onApplicationCommand: function onApplicationCommand(command, payload) {},

        handleBasicDocumentCommands: function handleBasicDocumentCommands(command, isHotkey) {
            if (isHotkey && (!this.isDocumentTabVisible() || $.oc.modalFocusManager.hasHotkeyBlockingAbove(null))) {
                return;
            }

            if (command == 'save') {
                this.saveDocument().then($.noop, $.noop);
            }

            if (command == 'delete') {
                this.deleteDocument(this.namespace);
            }

            if (command == 'settings') {
                this.openSettingsForm();
            }

            if (command == 'document:toggleToolbar') {
                this.documentHeaderCollapsed = !this.documentHeaderCollapsed;
            }

            if (command == 'document:toggleFullscreen') {
                this.documentFullScreen = !this.documentFullScreen;
            }
        },

        onCloseTabHotkey: function(ev) {
            ev.preventDefault();

            if (!this.isDocumentTabVisible() || $.oc.modalFocusManager.hasHotkeyBlockingAbove(null)) {
                return;
            }

            this.$emit('tabclose');
        },

        onDocumentCloseClick: function () {
            $.oc.editor.application.onCloseDirectDocumentClick();
        }
    },

    beforeUnmount: function onBeforeUnmount() {
        this.abortController.abort();
    },

    watch: {
        isDocumentChanged: {
            handler: function watchIsDocumentChanged(value) {
                this.setTabHasChanges(value);
            },
            immediate: true
        },

        lastSavedDocumentData: function watchSavedDocumentData(value) {
            this.updateEditorUiForDocument(value);
        },

        initializing: function onInitializingChanged(value) {
            if (!value) {
                Vue.nextTick(() => {
                    if (this.$refs.documentHeader) {
                        this.$refs.documentHeader.focusTitle();
                    }
                });
            }
        }
    },

    mounted: function onMounted() {
        if (!this.documentMetadata || !this.documentMetadata.isNewDocument) {
            this.requestDocumentFromServer().then((data) => {
                // The order of these hooks are important
                //
                this.documentCreatedOrLoaded();
                this.documentLoaded(data);
            }, $.noop);
        }
        else {
            this.initializing = false;
            // The order of these hooks are important
            //
            this.documentCreatedOrLoaded();
            this.documentCreated();
        }
    }
};
