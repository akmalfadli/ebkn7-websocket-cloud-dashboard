<script setup>
import { onMounted } from 'vue'
import { useWebSocket } from '@/composables/useWebSocket'
import { useDeviceStore } from '@/stores/devices'
import Sidebar from '@/components/layout/Sidebar.vue'
import Header from '@/components/layout/Header.vue'

const { connect, onMessage, getXmlValue, getXmlElements } = useWebSocket()
const deviceStore = useDeviceStore()

onMounted(() => {
  connect()

  onMessage('browserGetOnlineDevices', (xml) => {
    const deviceElements = getXmlElements(xml, 'Device')
    const devices = deviceElements.map(el => ({
      sn: getXmlValue(el, 'SN'),
      session: getXmlValue(el, 'Session'),
      cloudId: getXmlValue(el, 'CloudId'),
      isOnline: true
    }))
    deviceStore.setDevices(devices)
  })

  onMessage('browserGetDeviceEvents', (xml) => {
    const eventElements = getXmlElements(xml, 'Event')
    const events = eventElements.map(el => ({
      sn: getXmlValue(el, 'SN'),
      data: getXmlValue(el, 'Data')
    }))
    deviceStore.setEvents(events)
  })
})
</script>

<template>
  <div class="flex h-screen bg-gray-50 dark:bg-gray-900">
    <Sidebar />
    <div class="flex-1 flex flex-col overflow-hidden">
      <Header />
      <main class="flex-1 overflow-y-auto p-6">
        <router-view />
      </main>
    </div>
  </div>
</template>
