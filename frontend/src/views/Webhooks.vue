<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useWebSocket } from '@/composables/useWebSocket'

const { 
  onMessage, offMessage, getXmlValue, getXmlElements,
  getWebhooks, createWebhook, updateWebhook, deleteWebhook, getWebhookLogs, testWebhook 
} = useWebSocket()

const webhooks = ref([])
const logs = ref([])
const loading = ref(false)
const result = ref('')
const showModal = ref(false)
const showLogsModal = ref(false)
const editingWebhook = ref(null)
const testResult = ref(null)

const eventTypes = [
  { value: 'TimeLog_v2', label: 'Time Log (Attendance)' },
  { value: 'AdminLog_v2', label: 'Admin Log (User Changes)' },
  { value: 'KeepAlive', label: 'Keep Alive (Heartbeat)' },
  { value: 'DeviceOnline', label: 'Device Online' },
  { value: 'DeviceOffline', label: 'Device Offline' }
]

const methods = ['POST', 'GET', 'PUT', 'PATCH']

const formData = ref({
  name: '',
  url: '',
  method: 'POST',
  headers: '{}',
  payloadTemplate: '',
  secretKey: '',
  isActive: true,
  retryCount: 3,
  timeout: 30,
  eventTypes: []
})

onMounted(() => {
  onMessage('browserGetWebhooks', handleGetWebhooks)
  onMessage('browserCreateWebhook', handleCreateWebhook)
  onMessage('browserUpdateWebhook', handleUpdateWebhook)
  onMessage('browserDeleteWebhook', handleDeleteWebhook)
  onMessage('browserGetWebhookLogs', handleGetLogs)
  onMessage('browserTestWebhook', handleTestWebhook)
  
  loadWebhooks()
})

onUnmounted(() => {
  offMessage('browserGetWebhooks')
  offMessage('browserCreateWebhook')
  offMessage('browserUpdateWebhook')
  offMessage('browserDeleteWebhook')
  offMessage('browserGetWebhookLogs')
  offMessage('browserTestWebhook')
})

const handleGetWebhooks = (xml) => {
  const webhookElements = getXmlElements(xml, 'Webhook')
  webhooks.value = webhookElements.map(el => {
    const triggers = getXmlElements(el, 'Trigger').map(tr => ({
      id: getXmlValue(tr, 'TriggerId'),
      eventType: getXmlValue(tr, 'EventType'),
      filterConditions: JSON.parse(getXmlValue(tr, 'FilterConditions') || '{}'),
      isActive: getXmlValue(tr, 'TriggerActive') === '1'
    }))

    return {
      id: getXmlValue(el, 'Id'),
      name: getXmlValue(el, 'Name'),
      url: getXmlValue(el, 'Url'),
      method: getXmlValue(el, 'Method'),
      headers: JSON.parse(getXmlValue(el, 'Headers') || '{}'),
      payloadTemplate: JSON.parse(getXmlValue(el, 'PayloadTemplate') || '{}'),
      secretKey: getXmlValue(el, 'SecretKey'),
      isActive: getXmlValue(el, 'IsActive') === '1',
      retryCount: parseInt(getXmlValue(el, 'RetryCount') || '3'),
      timeout: parseInt(getXmlValue(el, 'Timeout') || '30'),
      createdAt: getXmlValue(el, 'CreatedAt'),
      triggers
    }
  })
  loading.value = false
}

const handleCreateWebhook = (xml) => {
  const res = getXmlValue(xml, 'Result')
  if (res === 'OK') {
    result.value = 'Webhook created successfully'
    showModal.value = false
    resetForm()
    loadWebhooks()
  } else {
    result.value = 'Error: ' + (getXmlValue(xml, 'Error') || 'Failed to create webhook')
  }
}

const handleUpdateWebhook = (xml) => {
  const res = getXmlValue(xml, 'Result')
  if (res === 'OK') {
    result.value = 'Webhook updated successfully'
    showModal.value = false
    loadWebhooks()
  } else {
    result.value = 'Error: ' + (getXmlValue(xml, 'Error') || 'Failed to update webhook')
  }
}

const handleDeleteWebhook = (xml) => {
  const res = getXmlValue(xml, 'Result')
  if (res === 'OK') {
    result.value = 'Webhook deleted successfully'
    loadWebhooks()
  } else {
    result.value = 'Error: ' + (getXmlValue(xml, 'Error') || 'Failed to delete webhook')
  }
}

const handleGetLogs = (xml) => {
  const logElements = getXmlElements(xml, 'Log')
  logs.value = logElements.map(el => ({
    id: getXmlValue(el, 'LogId'),
    webhookId: getXmlValue(el, 'WebhookId'),
    eventType: getXmlValue(el, 'EventType'),
    requestUrl: getXmlValue(el, 'RequestUrl'),
    requestMethod: getXmlValue(el, 'RequestMethod'),
    responseStatus: getXmlValue(el, 'ResponseStatus'),
    executionTimeMs: getXmlValue(el, 'ExecutionTimeMs'),
    success: getXmlValue(el, 'Success') === '1',
    errorMessage: getXmlValue(el, 'ErrorMessage'),
    retryAttempt: getXmlValue(el, 'RetryAttempt'),
    createdAt: getXmlValue(el, 'CreatedAt')
  }))
  showLogsModal.value = true
}

const handleTestWebhook = (xml) => {
  testResult.value = {
    success: getXmlValue(xml, 'Success') === '1',
    statusCode: getXmlValue(xml, 'StatusCode'),
    responseBody: getXmlValue(xml, 'ResponseBody'),
    errorMessage: getXmlValue(xml, 'ErrorMessage')
  }
}

const loadWebhooks = () => {
  loading.value = true
  getWebhooks()
}

const openAddModal = () => {
  editingWebhook.value = null
  resetForm()
  showModal.value = true
}

const openEditModal = (webhook) => {
  editingWebhook.value = webhook
  formData.value = {
    name: webhook.name,
    url: webhook.url,
    method: webhook.method,
    headers: JSON.stringify(webhook.headers, null, 2),
    payloadTemplate: JSON.stringify(webhook.payloadTemplate, null, 2),
    secretKey: webhook.secretKey || '',
    isActive: webhook.isActive,
    retryCount: webhook.retryCount,
    timeout: webhook.timeout,
    eventTypes: webhook.triggers.map(t => t.eventType)
  }
  showModal.value = true
}

const resetForm = () => {
  formData.value = {
    name: '',
    url: '',
    method: 'POST',
    headers: '{}',
    payloadTemplate: '',
    secretKey: '',
    isActive: true,
    retryCount: 3,
    timeout: 30,
    eventTypes: []
  }
  testResult.value = null
}

const saveWebhook = () => {
  if (!formData.value.name || !formData.value.url) {
    result.value = 'Name and URL are required'
    return
  }

  try {
    const data = {
      name: formData.value.name,
      url: formData.value.url,
      method: formData.value.method,
      headers: formData.value.headers ? JSON.parse(formData.value.headers) : {},
      payloadTemplate: formData.value.payloadTemplate ? JSON.parse(formData.value.payloadTemplate) : {},
      secretKey: formData.value.secretKey,
      isActive: formData.value.isActive,
      retryCount: formData.value.retryCount,
      timeout: formData.value.timeout,
      eventTypes: formData.value.eventTypes
    }

    if (editingWebhook.value) {
      updateWebhook(editingWebhook.value.id, data)
    } else {
      createWebhook(data)
    }
  } catch (e) {
    result.value = 'Invalid JSON in headers or payload template'
  }
}

const confirmDelete = (webhook) => {
  if (confirm(`Delete webhook "${webhook.name}"?`)) {
    deleteWebhook(webhook.id)
  }
}

const viewLogs = (webhook) => {
  logs.value = []
  getWebhookLogs(webhook.id, 50)
}

const doTestWebhook = (webhook) => {
  testResult.value = null
  testWebhook(webhook.id)
}

const toggleActive = (webhook) => {
  updateWebhook(webhook.id, { isActive: !webhook.isActive })
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Webhooks</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
          Configure webhooks to trigger on device events
        </p>
      </div>
      <div class="flex gap-3">
        <button 
          @click="loadWebhooks"
          :disabled="loading"
          class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
        >
          <svg class="w-4 h-4" :class="{ 'animate-spin': loading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Refresh
        </button>
        <button 
          @click="openAddModal"
          class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Add Webhook
        </button>
      </div>
    </div>

    <!-- Result Alert -->
    <div v-if="result" class="p-4 bg-blue-50 dark:bg-blue-900/50 border border-blue-200 dark:border-blue-800 rounded-lg flex justify-between items-center">
      <p class="text-sm text-blue-700 dark:text-blue-300">{{ result }}</p>
      <button @click="result = ''" class="text-blue-500 hover:text-blue-700">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Webhooks List -->
    <div class="space-y-4">
      <div v-if="webhooks.length === 0 && !loading" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-12 text-center">
        <svg class="w-16 h-16 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
        </svg>
        <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-white">No webhooks configured</h3>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Create a webhook to receive event notifications</p>
      </div>

      <div 
        v-for="webhook in webhooks" 
        :key="webhook.id"
        class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
      >
        <div class="p-6">
          <div class="flex items-start justify-between">
            <div class="flex items-center gap-4">
              <div 
                class="w-12 h-12 rounded-xl flex items-center justify-center"
                :class="webhook.isActive ? 'bg-green-100 dark:bg-green-900/50' : 'bg-gray-100 dark:bg-gray-700'"
              >
                <svg class="w-6 h-6" :class="webhook.isActive ? 'text-green-600 dark:text-green-400' : 'text-gray-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
              </div>
              <div>
                <h3 class="font-semibold text-gray-900 dark:text-white">{{ webhook.name }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-mono">{{ webhook.url }}</p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <span 
                class="px-2.5 py-1 text-xs font-medium rounded-full"
                :class="webhook.isActive 
                  ? 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400' 
                  : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
              >
                {{ webhook.isActive ? 'Active' : 'Inactive' }}
              </span>
              <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400">
                {{ webhook.method }}
              </span>
            </div>
          </div>

          <!-- Triggers -->
          <div class="mt-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-2">Triggers</p>
            <div class="flex flex-wrap gap-2">
              <span 
                v-for="trigger in webhook.triggers" 
                :key="trigger.id"
                class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-400"
              >
                {{ trigger.eventType }}
              </span>
              <span v-if="webhook.triggers.length === 0" class="text-xs text-gray-400">No triggers configured</span>
            </div>
          </div>

          <!-- Actions -->
          <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700 flex flex-wrap gap-2">
            <button 
              @click="toggleActive(webhook)"
              class="px-3 py-1.5 text-sm rounded-lg transition-colors"
              :class="webhook.isActive 
                ? 'bg-amber-100 text-amber-700 hover:bg-amber-200 dark:bg-amber-900/50 dark:text-amber-400' 
                : 'bg-green-100 text-green-700 hover:bg-green-200 dark:bg-green-900/50 dark:text-green-400'"
            >
              {{ webhook.isActive ? 'Disable' : 'Enable' }}
            </button>
            <button 
              @click="doTestWebhook(webhook)"
              class="px-3 py-1.5 text-sm bg-blue-100 text-blue-700 hover:bg-blue-200 dark:bg-blue-900/50 dark:text-blue-400 rounded-lg transition-colors"
            >
              Test
            </button>
            <button 
              @click="viewLogs(webhook)"
              class="px-3 py-1.5 text-sm bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 rounded-lg transition-colors"
            >
              View Logs
            </button>
            <button 
              @click="openEditModal(webhook)"
              class="px-3 py-1.5 text-sm bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 rounded-lg transition-colors"
            >
              Edit
            </button>
            <button 
              @click="confirmDelete(webhook)"
              class="px-3 py-1.5 text-sm bg-red-100 text-red-700 hover:bg-red-200 dark:bg-red-900/50 dark:text-red-400 rounded-lg transition-colors"
            >
              Delete
            </button>
          </div>

          <!-- Test Result -->
          <div v-if="testResult" class="mt-4 p-3 rounded-lg" :class="testResult.success ? 'bg-green-50 dark:bg-green-900/30' : 'bg-red-50 dark:bg-red-900/30'">
            <p class="text-sm font-medium" :class="testResult.success ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400'">
              Test {{ testResult.success ? 'Successful' : 'Failed' }} - Status: {{ testResult.statusCode }}
            </p>
            <p v-if="testResult.errorMessage" class="text-xs text-red-600 dark:text-red-400 mt-1">{{ testResult.errorMessage }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-black/50" @click="showModal = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
            {{ editingWebhook ? 'Edit Webhook' : 'Create Webhook' }}
          </h3>
          
          <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label>
                <input 
                  v-model="formData.name"
                  type="text"
                  placeholder="My Webhook"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Method</label>
                <select 
                  v-model="formData.method"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                >
                  <option v-for="m in methods" :key="m" :value="m">{{ m }}</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">URL *</label>
              <input 
                v-model="formData.url"
                type="url"
                placeholder="https://your-server.com/webhook"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Event Triggers</label>
              <div class="flex flex-wrap gap-2">
                <label 
                  v-for="event in eventTypes" 
                  :key="event.value"
                  class="inline-flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer transition-colors"
                  :class="formData.eventTypes.includes(event.value) 
                    ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30' 
                    : 'border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'"
                >
                  <input 
                    type="checkbox"
                    :value="event.value"
                    v-model="formData.eventTypes"
                    class="w-4 h-4 text-blue-600 rounded"
                  />
                  <span class="text-sm text-gray-700 dark:text-gray-300">{{ event.label }}</span>
                </label>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Headers (JSON)</label>
              <textarea 
                v-model="formData.headers"
                rows="3"
                placeholder='{"Authorization": "Bearer xxx"}'
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white font-mono text-sm focus:ring-2 focus:ring-blue-500"
              ></textarea>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Payload Template (JSON)
                <span class="font-normal text-gray-500">- Use {{field}} for placeholders</span>
              </label>
              <textarea 
                v-model="formData.payloadTemplate"
                rows="4"
                placeholder='{"user": "{{user_id}}", "time": "{{time}}", "device": "{{device_sn}}"}'
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white font-mono text-sm focus:ring-2 focus:ring-blue-500"
              ></textarea>
              <p class="mt-1 text-xs text-gray-500">Available: device_sn, event, time, user_id, action, attend_stat, log_id, etc.</p>
            </div>

            <div class="grid grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Secret Key</label>
                <input 
                  v-model="formData.secretKey"
                  type="text"
                  placeholder="For HMAC signature"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Retry Count</label>
                <input 
                  v-model.number="formData.retryCount"
                  type="number"
                  min="0"
                  max="10"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Timeout (s)</label>
                <input 
                  v-model.number="formData.timeout"
                  type="number"
                  min="5"
                  max="120"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                />
              </div>
            </div>

            <div class="flex items-center gap-2">
              <input 
                v-model="formData.isActive"
                type="checkbox"
                id="isActive"
                class="w-4 h-4 text-blue-600 rounded border-gray-300"
              />
              <label for="isActive" class="text-sm text-gray-700 dark:text-gray-300">Active</label>
            </div>
          </div>

          <div class="mt-6 flex gap-3 justify-end">
            <button 
              @click="showModal = false"
              class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600"
            >
              Cancel
            </button>
            <button 
              @click="saveWebhook"
              class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
            >
              {{ editingWebhook ? 'Update' : 'Create' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Logs Modal -->
    <div v-if="showLogsModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-black/50" @click="showLogsModal = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-4xl p-6 max-h-[90vh] overflow-y-auto">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Webhook Logs</h3>
            <button @click="showLogsModal = false" class="text-gray-500 hover:text-gray-700">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full">
              <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                  <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Time</th>
                  <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Event</th>
                  <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Status</th>
                  <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Time (ms)</th>
                  <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Result</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-if="logs.length === 0">
                  <td colspan="5" class="px-3 py-8 text-center text-gray-500">No logs found</td>
                </tr>
                <tr v-for="log in logs" :key="log.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                  <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ log.createdAt }}</td>
                  <td class="px-3 py-2 text-sm text-gray-700 dark:text-gray-300">{{ log.eventType }}</td>
                  <td class="px-3 py-2 text-sm">
                    <span class="px-2 py-0.5 text-xs font-medium rounded-full" :class="log.responseStatus >= 200 && log.responseStatus < 300 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
                      {{ log.responseStatus }}
                    </span>
                  </td>
                  <td class="px-3 py-2 text-sm text-gray-700 dark:text-gray-300">{{ log.executionTimeMs }}</td>
                  <td class="px-3 py-2">
                    <span 
                      class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium rounded-full"
                      :class="log.success ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                    >
                      {{ log.success ? 'Success' : 'Failed' }}
                    </span>
                    <span v-if="log.retryAttempt > 0" class="ml-1 text-xs text-gray-500">(retry {{ log.retryAttempt }})</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
