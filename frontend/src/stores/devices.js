import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useDeviceStore = defineStore('devices', () => {
  const devices = ref([])
  const events = ref([])
  const loading = ref(false)
  const selectedDevice = ref(null)

  const onlineDevices = computed(() => devices.value.filter(d => d.isOnline))
  const deviceCount = computed(() => devices.value.length)

  function setDevices(deviceList) {
    devices.value = deviceList.map(d => ({
      ...d,
      isOnline: true,
      lastSeen: new Date()
    }))
  }

  function addDevice(device) {
    const existing = devices.value.find(d => d.session === device.session)
    if (existing) {
      Object.assign(existing, device)
    } else {
      devices.value.push(device)
    }
  }

  function removeDevice(session) {
    const index = devices.value.findIndex(d => d.session === session)
    if (index > -1) {
      devices.value.splice(index, 1)
    }
  }

  function setEvents(eventList) {
    events.value = eventList
  }

  function addEvent(event) {
    events.value.unshift(event)
    if (events.value.length > 500) {
      events.value.pop()
    }
  }

  function clearEvents() {
    events.value = []
  }

  function selectDevice(session) {
    selectedDevice.value = devices.value.find(d => d.session === session) || null
  }

  return {
    devices,
    events,
    loading,
    selectedDevice,
    onlineDevices,
    deviceCount,
    setDevices,
    addDevice,
    removeDevice,
    setEvents,
    addEvent,
    clearEvents,
    selectDevice
  }
})
