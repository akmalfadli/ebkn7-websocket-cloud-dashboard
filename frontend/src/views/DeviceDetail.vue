<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useWebSocket } from '@/composables/useWebSocket'

const props = defineProps({
  session: { type: String, required: true }
})

const router = useRouter()
const { 
  onMessage, offMessage, getXmlValue, 
  getDeviceInfoAll, getDeviceStatusAll, setDeviceTime, enableDevice, lockControl, getLockStatus 
} = useWebSocket()

const loading = ref(true)
const deviceInfo = ref({})
const deviceStatus = ref({})
const lockStatus = ref('')
const result = ref('')

const lockModes = [
  { value: 1, label: 'Force Open' },
  { value: 2, label: 'Force Close' },
  { value: 3, label: 'Normal Open' },
  { value: 4, label: 'Auto Recover' },
  { value: 5, label: 'Restart' },
  { value: 6, label: 'Cancel Warning' }
]

const lockStatusLabels = ['Unknown', 'ForceOpen', 'ForceClose', 'NormalOpen', 'AutoRecover', 'Close', 'Watching close', 'IllegalOpen']

onMounted(() => {
  onMessage('GetDeviceInfoAll', (xml, rawData) => {
    parseDeviceInfoAll(rawData)
    loading.value = false
  })

  onMessage('GetDeviceStatusAll', (xml, rawData) => {
    parseDeviceStatusAll(rawData)
  })

  onMessage('SetTime', (xml) => {
    result.value = 'Time synchronized: ' + getXmlValue(xml, 'Result')
  })

  onMessage('EnableDevice', (xml) => {
    result.value = 'Device ' + (getXmlValue(xml, 'Result') === 'OK' ? 'updated' : 'failed')
  })

  onMessage('LockControlStatus', (xml) => {
    const mode = parseInt(getXmlValue(xml, 'Mode') || '0')
    lockStatus.value = lockStatusLabels[mode] || 'Unknown'
  })

  onMessage('LockControl', (xml) => {
    result.value = 'Lock control: ' + getXmlValue(xml, 'Result')
    getLockStatus(props.session)
  })

  onMessage('ErrorReport', (xml) => {
    result.value = 'Error: ' + getXmlValue(xml, 'Error')
    loading.value = false
  })

  getDeviceInfoAll(props.session)
  getDeviceStatusAll(props.session)
  getLockStatus(props.session)
})

onUnmounted(() => {
  offMessage('GetDeviceInfoAll')
  offMessage('GetDeviceStatusAll')
  offMessage('SetTime')
  offMessage('EnableDevice')
  offMessage('LockControlStatus')
  offMessage('LockControl')
  offMessage('ErrorReport')
})

const parseDeviceInfoAll = (rawData) => {
  const parser = new DOMParser()
  const xml = parser.parseFromString(rawData, 'text/xml')
  const params = xml.getElementsByTagName('Param')
  
  for (let i = 0; i < params.length; i++) {
    const name = getXmlValue(params[i], 'ParamName')
    const value = getXmlValue(params[i], 'Value')
    if (name) {
      deviceInfo.value[name] = value || ''
    }
  }
}

const parseDeviceStatusAll = (rawData) => {
  const parser = new DOMParser()
  const xml = parser.parseFromString(rawData, 'text/xml')
  const params = xml.getElementsByTagName('Param')
  
  for (let i = 0; i < params.length; i++) {
    const name = getXmlValue(params[i], 'ParamName')
    const value = getXmlValue(params[i], 'Value')
    if (name) {
      deviceStatus.value[name] = value || ''
    }
  }
}

const syncTime = () => {
  setDeviceTime(props.session)
}

const doEnableDevice = (enable) => {
  enableDevice(props.session, enable)
}

const doLockControl = (mode) => {
  lockControl(props.session, mode)
}

const goBack = () => {
  router.push('/devices')
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center gap-4">
      <button 
        @click="goBack"
        class="p-2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
      </button>
      <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Device Settings</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Session: {{ session.substring(0, 16) }}...</p>
      </div>
    </div>

    <!-- Result Alert -->
    <div v-if="result" class="p-4 bg-blue-50 dark:bg-blue-900/50 border border-blue-200 dark:border-blue-800 rounded-lg">
      <p class="text-sm text-blue-700 dark:text-blue-300">{{ result }}</p>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex items-center justify-center py-12">
      <svg class="w-8 h-8 text-blue-600 animate-spin" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
      </svg>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Quick Actions -->
      <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Quick Actions</h3>
        <div class="grid grid-cols-2 gap-3">
          <button 
            @click="syncTime"
            class="flex items-center justify-center gap-2 px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Sync Time
          </button>
          <button 
            @click="doEnableDevice(true)"
            class="flex items-center justify-center gap-2 px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            Enable
          </button>
          <button 
            @click="doEnableDevice(false)"
            class="flex items-center justify-center gap-2 px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
            Disable
          </button>
          <button 
            @click="() => { getDeviceInfoAll(session); getDeviceStatusAll(session); }"
            class="flex items-center justify-center gap-2 px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Refresh
          </button>
        </div>
      </div>

      <!-- Lock Control -->
      <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Lock Control</h3>
        <div class="mb-4">
          <span class="text-sm text-gray-500 dark:text-gray-400">Current Status: </span>
          <span class="font-medium text-gray-900 dark:text-white">{{ lockStatus || 'Unknown' }}</span>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <button 
            v-for="mode in lockModes"
            :key="mode.value"
            @click="doLockControl(mode.value)"
            class="px-3 py-2 text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
          >
            {{ mode.label }}
          </button>
        </div>
      </div>

      <!-- Device Status -->
      <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Device Status</h3>
        <div class="space-y-3">
          <div v-for="(value, key) in deviceStatus" :key="key" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ key }}</span>
            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ value }}</span>
          </div>
          <div v-if="Object.keys(deviceStatus).length === 0" class="text-center py-4 text-gray-500">
            No status data available
          </div>
        </div>
      </div>

      <!-- Device Info -->
      <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Device Information</h3>
        <div class="space-y-3 max-h-80 overflow-y-auto scrollbar-thin">
          <div v-for="(value, key) in deviceInfo" :key="key" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ key }}</span>
            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ value }}</span>
          </div>
          <div v-if="Object.keys(deviceInfo).length === 0" class="text-center py-4 text-gray-500">
            No device info available
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
