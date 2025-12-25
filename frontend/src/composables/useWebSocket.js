import { ref, onMounted, onUnmounted } from 'vue'

const ws = ref(null)
const isConnected = ref(false)
const messageHandlers = new Map()

export function useWebSocket() {
  const config = {
    port: 8080,
    useWSS: false
  }

  function connect() {
    if (ws.value && ws.value.readyState === WebSocket.OPEN) {
      return
    }

    const protocol = config.useWSS ? 'wss' : 'ws'
    const host = window.location.hostname
    const uri = `${protocol}://${host}:${config.port}`

    ws.value = new WebSocket(uri)

    ws.value.onopen = () => {
      isConnected.value = true
      console.log('WebSocket connected')
    }

    ws.value.onmessage = (event) => {
      const xml = parseXml(event.data)
      const response = getXmlValue(xml, 'Response')
      
      if (response && messageHandlers.has(response)) {
        messageHandlers.get(response)(xml, event.data)
      }
      
      // Global message handler
      if (messageHandlers.has('*')) {
        messageHandlers.get('*')(xml, event.data)
      }
    }

    ws.value.onclose = () => {
      isConnected.value = false
      console.log('WebSocket disconnected')
      // Reconnect after 3 seconds
      setTimeout(connect, 3000)
    }

    ws.value.onerror = (error) => {
      console.error('WebSocket error:', error)
    }
  }

  function disconnect() {
    if (ws.value) {
      ws.value.close()
      ws.value = null
    }
  }

  function send(xmlString) {
    if (ws.value && ws.value.readyState === WebSocket.OPEN) {
      ws.value.send(xmlString)
    }
  }

  function onMessage(responseType, handler) {
    messageHandlers.set(responseType, handler)
  }

  function offMessage(responseType) {
    messageHandlers.delete(responseType)
  }

  // XML Helpers
  function parseXml(xmlStr) {
    return new DOMParser().parseFromString(xmlStr, 'text/xml')
  }

  function getXmlValue(xml, tagName) {
    const elements = xml.getElementsByTagName(tagName)
    if (elements.length > 0 && elements[0].childNodes.length > 0) {
      return elements[0].childNodes[0].nodeValue
    }
    return null
  }

  function getXmlElements(xml, tagName) {
    return Array.from(xml.getElementsByTagName(tagName))
  }

  // Message builders
  function buildMessage(request, fields = {}) {
    const doc = document.implementation.createDocument('', '', null)
    const messageElem = doc.createElement('Message')
    
    const requestElem = doc.createElement('Request')
    requestElem.innerHTML = request
    messageElem.appendChild(requestElem)
    
    Object.entries(fields).forEach(([key, value]) => {
      const elem = doc.createElement(key)
      elem.innerHTML = value
      messageElem.appendChild(elem)
    })
    
    doc.appendChild(messageElem)
    return new XMLSerializer().serializeToString(doc)
  }

  function buildRelayMessage(session, request, fields = {}) {
    const doc = document.implementation.createDocument('', '', null)
    const relayElem = doc.createElement('RelayMessage')
    
    const sessionElem = doc.createElement('Session')
    sessionElem.innerHTML = session
    relayElem.appendChild(sessionElem)
    
    const messageElem = doc.createElement('Message')
    const requestElem = doc.createElement('Request')
    requestElem.innerHTML = request
    messageElem.appendChild(requestElem)
    
    Object.entries(fields).forEach(([key, value]) => {
      const elem = doc.createElement(key)
      elem.innerHTML = value
      messageElem.appendChild(elem)
    })
    
    relayElem.appendChild(messageElem)
    doc.appendChild(relayElem)
    return new XMLSerializer().serializeToString(doc)
  }

  // API Methods
  function getOnlineDevices() {
    send(buildMessage('browserGetOnlineDevices'))
  }

  function getDeviceEvents() {
    send(buildMessage('browserGetDeviceEvents'))
  }

  function clearDeviceEvents() {
    send(buildMessage('browserClearAllDeviceEvents'))
  }

  function getUpdatedUsers(deviceSession) {
    send(buildMessage('browserGetAllUpdatedUsers', { Device: deviceSession }))
  }

  function clearUpdatedUsers(deviceSession) {
    send(buildMessage('browserClearAllUpdatedUsers', { Device: deviceSession }))
  }

  // Device relay commands
  function getDeviceInfo(session, paramName) {
    send(buildRelayMessage(session, 'GetDeviceInfo', { ParamName: paramName }))
  }

  function getDeviceInfoAll(session) {
    send(buildRelayMessage(session, 'GetDeviceInfoAll'))
  }

  function getDeviceStatus(session, paramName) {
    send(buildRelayMessage(session, 'GetDeviceStatus', { ParamName: paramName }))
  }

  function getDeviceStatusAll(session) {
    send(buildRelayMessage(session, 'GetDeviceStatusAll'))
  }

  function setDeviceTime(session) {
    const now = new Date()
    const timeStr = `${now.getFullYear()}-${now.getMonth() + 1}-${now.getDate()}-T${now.getHours()}:${now.getMinutes()}:${now.getSeconds()}Z`
    send(buildRelayMessage(session, 'SetTime', { Time: timeStr }))
  }

  function enableDevice(session, enable) {
    send(buildRelayMessage(session, 'EnableDevice', { Enable: enable ? 'Yes' : 'No' }))
  }

  // User management
  function getUserData(session, userId) {
    send(buildRelayMessage(session, 'GetUserData', { UserID: userId }))
  }

  function getFirstUserData(session) {
    send(buildRelayMessage(session, 'GetFirstUserData'))
  }

  function getNextUserData(session, userId) {
    send(buildRelayMessage(session, 'GetNextUserDataExt', { UserID: userId }))
  }

  function setUserData(session, userData) {
    send(buildRelayMessage(session, 'SetUserData', {
      Type: 'Set',
      UserID: userData.userId,
      Name: btoa(utf16Encode(userData.name || '')),
      Privilege: userData.privilege || 'User',
      Depart: userData.department || '0',
      Enabled: userData.enabled ? 'Yes' : 'No',
      Card: userData.card ? btoa(convertFromInteger(parseInt(userData.card))) : '',
      PWD: userData.password || ''
    }))
  }

  function deleteUser(session, userId) {
    send(buildRelayMessage(session, 'SetUserData', { Type: 'Delete', UserID: userId }))
  }

  // Time logs
  function getFirstGlog(session, filters = {}) {
    const fields = { BeginLogPos: '0' }
    if (filters.userId) fields.UserID = filters.userId
    if (filters.startTime) fields.StartTime = filters.startTime
    if (filters.endTime) fields.EndTime = filters.endTime
    send(buildRelayMessage(session, 'GetFirstGlog', fields))
  }

  function getNextGlog(session, logPos) {
    send(buildRelayMessage(session, 'GetNextGlog', { BeginLogPos: logPos.toString() }))
  }

  // Lock control
  function lockControl(session, mode) {
    send(buildRelayMessage(session, 'LockControl', { Mode: mode.toString() }))
  }

  function getLockStatus(session) {
    send(buildRelayMessage(session, 'LockControlStatus'))
  }

  // UTF-16 helpers
  function utf16Encode(str) {
    let result = ''
    for (let i = 0; i < str.length; i++) {
      const code = str.charCodeAt(i)
      result += String.fromCharCode(code & 0xFF)
      result += String.fromCharCode((code >> 8) & 0xFF)
    }
    return result
  }

  function utf16Decode(bytes) {
    let result = ''
    for (let i = 0; i < bytes.length; i += 2) {
      const code = bytes.charCodeAt(i) + (bytes.charCodeAt(i + 1) << 8)
      if (code === 0) break
      result += String.fromCharCode(code)
    }
    return result
  }

  function convertFromInteger(val) {
    let result = ''
    for (let i = 0; i < 4; i++) {
      result += String.fromCharCode(val & 0xFF)
      val = Math.floor(val / 256)
    }
    return result
  }

  function convertToInteger(bytes) {
    let val = 0
    for (let i = bytes.length - 1; i >= 0; i--) {
      val = val * 256 + bytes.charCodeAt(i)
    }
    return val
  }

  // Webhook API methods
  function getWebhooks() {
    send(buildMessage('browserGetWebhooks'))
  }

  function createWebhook(webhookData) {
    const fields = {
      Name: webhookData.name,
      Url: webhookData.url,
      Method: webhookData.method || 'POST',
      Headers: JSON.stringify(webhookData.headers || {}),
      PayloadTemplate: JSON.stringify(webhookData.payloadTemplate || {}),
      SecretKey: webhookData.secretKey || '',
      IsActive: webhookData.isActive ? '1' : '0',
      RetryCount: (webhookData.retryCount || 3).toString(),
      Timeout: (webhookData.timeout || 30).toString(),
      EventTypes: (webhookData.eventTypes || []).join(','),
      FilterConditions: JSON.stringify(webhookData.filterConditions || {})
    }
    send(buildMessage('browserCreateWebhook', fields))
  }

  function updateWebhook(webhookId, webhookData) {
    const fields = { WebhookId: webhookId.toString() }
    if (webhookData.name) fields.Name = webhookData.name
    if (webhookData.url) fields.Url = webhookData.url
    if (webhookData.method) fields.Method = webhookData.method
    if (webhookData.headers) fields.Headers = JSON.stringify(webhookData.headers)
    if (webhookData.payloadTemplate) fields.PayloadTemplate = JSON.stringify(webhookData.payloadTemplate)
    if (webhookData.secretKey !== undefined) fields.SecretKey = webhookData.secretKey
    if (webhookData.isActive !== undefined) fields.IsActive = webhookData.isActive ? '1' : '0'
    if (webhookData.retryCount) fields.RetryCount = webhookData.retryCount.toString()
    if (webhookData.timeout) fields.Timeout = webhookData.timeout.toString()
    send(buildMessage('browserUpdateWebhook', fields))
  }

  function deleteWebhook(webhookId) {
    send(buildMessage('browserDeleteWebhook', { WebhookId: webhookId.toString() }))
  }

  function getWebhookLogs(webhookId = null, limit = 100, offset = 0) {
    const fields = { Limit: limit.toString(), Offset: offset.toString() }
    if (webhookId) fields.WebhookId = webhookId.toString()
    send(buildMessage('browserGetWebhookLogs', fields))
  }

  function testWebhook(webhookId) {
    send(buildMessage('browserTestWebhook', { WebhookId: webhookId.toString() }))
  }

  return {
    ws,
    isConnected,
    connect,
    disconnect,
    send,
    onMessage,
    offMessage,
    parseXml,
    getXmlValue,
    getXmlElements,
    buildMessage,
    buildRelayMessage,
    // API methods
    getOnlineDevices,
    getDeviceEvents,
    clearDeviceEvents,
    getUpdatedUsers,
    clearUpdatedUsers,
    getDeviceInfo,
    getDeviceInfoAll,
    getDeviceStatus,
    getDeviceStatusAll,
    setDeviceTime,
    enableDevice,
    getUserData,
    getFirstUserData,
    getNextUserData,
    setUserData,
    deleteUser,
    getFirstGlog,
    getNextGlog,
    lockControl,
    getLockStatus,
    // Webhook methods
    getWebhooks,
    createWebhook,
    updateWebhook,
    deleteWebhook,
    getWebhookLogs,
    testWebhook,
    // Helpers
    utf16Encode,
    utf16Decode,
    convertFromInteger,
    convertToInteger
  }
}
