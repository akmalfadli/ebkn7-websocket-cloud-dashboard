<script setup>
import { onMounted, ref, computed } from 'vue'
import { useDeviceStore } from '@/stores/devices'
import { useWebSocket } from '@/composables/useWebSocket'

const deviceStore = useDeviceStore()
const { getDeviceEvents, clearDeviceEvents, isConnected } = useWebSocket()

const refreshing = ref(false)
const searchQuery = ref('')
const selectedType = ref('')

const eventTypes = ['TimeLog_v2', 'AdminLog_v2', 'KeepAlive']

const filteredEvents = computed(() => {
  let events = deviceStore.events
  
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    events = events.filter(e => 
      e.sn?.toLowerCase().includes(query) || 
      e.data?.toLowerCase().includes(query)
    )
  }
  
  if (selectedType.value) {
    events = events.filter(e => e.data?.includes(selectedType.value))
  }
  
  return events
})

onMounted(() => {
  if (isConnected.value) {
    refresh()
  }
})

const refresh = () => {
  refreshing.value = true
  getDeviceEvents()
  setTimeout(() => {
    refreshing.value = false
  }, 1000)
}

const clearAll = () => {
  if (confirm('Clear all device events?')) {
    clearDeviceEvents()
    deviceStore.clearEvents()
  }
}

const getEventType = (data) => {
  if (data?.includes('TimeLog')) return 'TimeLog'
  if (data?.includes('AdminLog')) return 'AdminLog'
  if (data?.includes('KeepAlive')) return 'KeepAlive'
  return 'Unknown'
}

const getEventColor = (data) => {
  const type = getEventType(data)
  switch (type) {
    case 'TimeLog': return 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400'
    case 'AdminLog': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400'
    case 'KeepAlive': return 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400'
    default: return 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400'
  }
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Device Events</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
          Real-time events from all connected devices
        </p>
      </div>
      <div class="flex gap-3">
        <button 
          @click="clearAll"
          class="inline-flex items-center gap-2 px-4 py-2 bg-red-100 dark:bg-red-900/50 text-red-700 dark:text-red-400 rounded-lg hover:bg-red-200 dark:hover:bg-red-900 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
          Clear All
        </button>
        <button 
          @click="refresh"
          :disabled="refreshing"
          class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50"
        >
          <svg 
            class="w-4 h-4" 
            :class="{ 'animate-spin': refreshing }"
            fill="none" 
            stroke="currentColor" 
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Refresh
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-wrap gap-4">
      <div class="flex-1 min-w-[200px]">
        <input 
          v-model="searchQuery"
          type="text"
          placeholder="Search events..."
          class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
        />
      </div>
      <select 
        v-model="selectedType"
        class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
      >
        <option value="">All Types</option>
        <option v-for="type in eventTypes" :key="type" :value="type">{{ type }}</option>
      </select>
    </div>

    <!-- Events List -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
      <div v-if="filteredEvents.length === 0" class="p-12 text-center">
        <svg class="w-16 h-16 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-white">No events</h3>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
          {{ searchQuery || selectedType ? 'No events match your filters' : 'No device events recorded yet' }}
        </p>
      </div>

      <div v-else class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[600px] overflow-y-auto scrollbar-thin">
        <div 
          v-for="(event, index) in filteredEvents" 
          :key="index"
          class="p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
        >
          <div class="flex items-start gap-4">
            <div class="flex-shrink-0">
              <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/50 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                </svg>
              </div>
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2 mb-1">
                <span class="font-medium text-gray-900 dark:text-white">{{ event.sn }}</span>
                <span :class="['px-2 py-0.5 text-xs font-medium rounded-full', getEventColor(event.data)]">
                  {{ getEventType(event.data) }}
                </span>
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400 break-all">{{ event.data }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Summary -->
      <div class="px-4 py-3 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Showing {{ filteredEvents.length }} of {{ deviceStore.events.length }} events
        </p>
      </div>
    </div>
  </div>
</template>
