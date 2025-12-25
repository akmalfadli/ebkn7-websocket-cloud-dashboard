<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useWebSocket } from '@/composables/useWebSocket'

const props = defineProps({
  session: { type: String, required: true }
})

const router = useRouter()
const { onMessage, offMessage, getXmlValue, getFirstGlog, getNextGlog } = useWebSocket()

const loading = ref(false)
const logs = ref([])
const filters = ref({
  userId: '',
  startDate: '',
  endDate: ''
})
const totalCount = ref(0)
const currentLogId = ref(0)
const hasMore = ref(true)

onMounted(() => {
  onMessage('GetFirstGlog', handleLogResponse)
  onMessage('GetNextGlog', handleLogResponse)
  onMessage('ErrorReport', (xml) => {
    loading.value = false
  })
})

onUnmounted(() => {
  offMessage('GetFirstGlog')
  offMessage('GetNextGlog')
  offMessage('ErrorReport')
})

const handleLogResponse = (xml) => {
  const result = getXmlValue(xml, 'Result')
  
  if (result === 'OK') {
    const log = {
      logId: parseInt(getXmlValue(xml, 'LogID') || '0'),
      time: formatTime(getXmlValue(xml, 'Time')),
      userId: getXmlValue(xml, 'UserID') || '',
      action: getXmlValue(xml, 'Action') || '',
      attendStat: getXmlValue(xml, 'AttendStat') || '',
      apStat: getXmlValue(xml, 'APStat') || '',
      jobCode: getXmlValue(xml, 'JobCode') || '',
      photo: getXmlValue(xml, 'Photo') || 'No',
      attendOnly: getXmlValue(xml, 'AttendOnly') === 'Yes',
      expired: getXmlValue(xml, 'Expired') === 'Yes',
      latitude: getXmlValue(xml, 'Latitude') || '',
      longitude: getXmlValue(xml, 'Longitude') || ''
    }
    
    logs.value.push(log)
    currentLogId.value = log.logId
    hasMore.value = true
    loading.value = false
  } else if (result === 'Fail') {
    hasMore.value = false
    loading.value = false
  }
}

const formatTime = (timeStr) => {
  if (!timeStr) return ''
  return timeStr.replace('-T', ' ').replace('Z', '')
}

const formatFilterTime = (dateStr) => {
  if (!dateStr) return ''
  const date = new Date(dateStr)
  return `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}-T${date.getHours()}:${date.getMinutes()}:00Z`
}

const loadLogs = () => {
  logs.value = []
  loading.value = true
  hasMore.value = true
  
  const filterData = {}
  if (filters.value.userId) {
    filterData.userId = filters.value.userId
  }
  if (filters.value.startDate) {
    filterData.startTime = formatFilterTime(filters.value.startDate)
  }
  if (filters.value.endDate) {
    filterData.endTime = formatFilterTime(filters.value.endDate)
  }
  
  getFirstGlog(props.session, filterData)
}

const loadMore = () => {
  if (!hasMore.value || loading.value) return
  loading.value = true
  getNextGlog(props.session, currentLogId.value + 1)
}

const goBack = () => {
  router.push('/devices')
}

const getActionIcon = (action) => {
  switch (action) {
    case 'FP': return '👆'
    case 'Face': return '😊'
    case 'Card': return '💳'
    case 'PWD': return '🔢'
    default: return '✓'
  }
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
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Time Logs</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Attendance records from device</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">User ID</label>
          <input 
            v-model="filters.userId"
            type="text"
            placeholder="Any"
            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Date</label>
          <input 
            v-model="filters.startDate"
            type="datetime-local"
            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">End Date</label>
          <input 
            v-model="filters.endDate"
            type="datetime-local"
            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
          />
        </div>
        <div class="flex items-end">
          <button 
            @click="loadLogs"
            :disabled="loading"
            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50"
          >
            <svg class="w-4 h-4" :class="{ 'animate-spin': loading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            Search
          </button>
        </div>
      </div>
    </div>

    <!-- Logs Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 dark:bg-gray-700">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Log ID</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Time</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">User ID</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Action</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Photo</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Location</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            <tr v-if="logs.length === 0 && !loading">
              <td colspan="7" class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">
                <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p>No time logs found. Click "Search" to load logs from device.</p>
              </td>
            </tr>
            <tr v-for="log in logs" :key="log.logId" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
              <td class="px-4 py-3 text-sm font-mono text-gray-900 dark:text-white">{{ log.logId }}</td>
              <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ log.time }}</td>
              <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ log.userId }}</td>
              <td class="px-4 py-3">
                <span class="inline-flex items-center gap-1 px-2 py-1 bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-400 text-xs font-medium rounded-full">
                  {{ getActionIcon(log.action) }} {{ log.action }}
                </span>
              </td>
              <td class="px-4 py-3">
                <div class="flex flex-col gap-1">
                  <span class="text-sm text-gray-700 dark:text-gray-300">{{ log.attendStat }}</span>
                  <span v-if="log.attendOnly" class="text-xs text-amber-600 dark:text-amber-400">Attend Only</span>
                  <span v-if="log.expired" class="text-xs text-red-600 dark:text-red-400">Expired</span>
                </div>
              </td>
              <td class="px-4 py-3">
                <span 
                  class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                  :class="log.photo === 'Yes' 
                    ? 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400' 
                    : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                >
                  {{ log.photo }}
                </span>
              </td>
              <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                <span v-if="log.latitude && log.longitude">
                  {{ log.latitude }}, {{ log.longitude }}
                </span>
                <span v-else>-</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Load More -->
      <div v-if="logs.length > 0" class="px-4 py-3 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Loaded {{ logs.length }} records
        </p>
        <button 
          v-if="hasMore"
          @click="loadMore"
          :disabled="loading"
          class="inline-flex items-center gap-2 px-4 py-2 text-sm text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 disabled:opacity-50"
        >
          {{ loading ? 'Loading...' : 'Load More' }}
          <svg v-if="!loading" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template>
