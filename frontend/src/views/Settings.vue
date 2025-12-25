<script setup>
import { ref } from 'vue'
import { useWebSocket } from '@/composables/useWebSocket'

const { isConnected, connect, disconnect } = useWebSocket()

const settings = ref({
  wsHost: window.location.hostname,
  wsPort: 8080,
  useWSS: false,
  autoReconnect: true,
  darkMode: false
})

const saveSettings = () => {
  localStorage.setItem('wsSettings', JSON.stringify(settings.value))
  alert('Settings saved!')
}

const toggleConnection = () => {
  if (isConnected.value) {
    disconnect()
  } else {
    connect()
  }
}
</script>

<template>
  <div class="max-w-2xl space-y-6">
    <div>
      <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Settings</h2>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
        Configure WebSocket connection and application preferences
      </p>
    </div>

    <!-- Connection Settings -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
      <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Connection Settings</h3>
      
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">WebSocket Host</label>
          <input 
            v-model="settings.wsHost"
            type="text"
            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
          />
        </div>
        
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">WebSocket Port</label>
          <input 
            v-model.number="settings.wsPort"
            type="number"
            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div class="flex items-center gap-3">
          <input 
            v-model="settings.useWSS"
            type="checkbox"
            id="useWSS"
            class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500"
          />
          <label for="useWSS" class="text-sm text-gray-700 dark:text-gray-300">Use Secure WebSocket (WSS)</label>
        </div>

        <div class="flex items-center gap-3">
          <input 
            v-model="settings.autoReconnect"
            type="checkbox"
            id="autoReconnect"
            class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500"
          />
          <label for="autoReconnect" class="text-sm text-gray-700 dark:text-gray-300">Auto-reconnect on disconnect</label>
        </div>
      </div>

      <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span 
              class="w-3 h-3 rounded-full"
              :class="isConnected ? 'bg-green-500' : 'bg-red-500'"
            ></span>
            <span class="text-sm text-gray-600 dark:text-gray-400">
              {{ isConnected ? 'Connected' : 'Disconnected' }}
            </span>
          </div>
          <button 
            @click="toggleConnection"
            class="px-4 py-2 text-sm font-medium rounded-lg transition-colors"
            :class="isConnected 
              ? 'bg-red-100 text-red-700 hover:bg-red-200 dark:bg-red-900/50 dark:text-red-400' 
              : 'bg-green-100 text-green-700 hover:bg-green-200 dark:bg-green-900/50 dark:text-green-400'"
          >
            {{ isConnected ? 'Disconnect' : 'Connect' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Appearance -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
      <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Appearance</h3>
      
      <div class="flex items-center gap-3">
        <input 
          v-model="settings.darkMode"
          type="checkbox"
          id="darkMode"
          class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500"
          @change="document.documentElement.classList.toggle('dark', settings.darkMode)"
        />
        <label for="darkMode" class="text-sm text-gray-700 dark:text-gray-300">Dark Mode</label>
      </div>
    </div>

    <!-- About -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
      <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">About</h3>
      
      <div class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
        <p><span class="font-medium text-gray-900 dark:text-white">Application:</span> WebSocket SDK Manager</p>
        <p><span class="font-medium text-gray-900 dark:text-white">Version:</span> 1.0.0</p>
        <p><span class="font-medium text-gray-900 dark:text-white">Framework:</span> Vue.js 3 + Tailwind CSS</p>
        <p><span class="font-medium text-gray-900 dark:text-white">Backend:</span> PHP Workerman WebSocket</p>
      </div>
    </div>

    <!-- Save Button -->
    <div class="flex justify-end">
      <button 
        @click="saveSettings"
        class="px-6 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors"
      >
        Save Settings
      </button>
    </div>
  </div>
</template>
