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
  getFirstUserData, getNextUserData, setUserData, deleteUser, utf16Decode 
} = useWebSocket()

const loading = ref(false)
const users = ref([])
const currentUserId = ref('')
const hasMore = ref(true)
const result = ref('')
const showModal = ref(false)
const editingUser = ref(null)

const formData = ref({
  userId: '',
  name: '',
  privilege: 'User',
  department: '0',
  enabled: true,
  card: '',
  password: ''
})

const privileges = ['User', 'Manager', 'Administrator']

onMounted(() => {
  onMessage('GetFirstUserData', handleUserData)
  onMessage('GetNextUserData', handleUserData)
  onMessage('GetNextUserDataExt', handleUserData)
  onMessage('GetUserData', handleUserData)
  onMessage('SetUserData', handleSetUserResult)
  onMessage('ErrorReport', (xml) => {
    result.value = 'Error: ' + getXmlValue(xml, 'Error')
    loading.value = false
  })
})

onUnmounted(() => {
  offMessage('GetFirstUserData')
  offMessage('GetNextUserData')
  offMessage('GetNextUserDataExt')
  offMessage('GetUserData')
  offMessage('SetUserData')
  offMessage('ErrorReport')
})

const handleUserData = (xml) => {
  const resultVal = getXmlValue(xml, 'Result')
  if (resultVal !== 'OK') {
    loading.value = false
    hasMore.value = false
    return
  }

  const userId = getXmlValue(xml, 'UserID')
  const nameEncoded = getXmlValue(xml, 'Name')
  const name = nameEncoded ? utf16Decode(atob(nameEncoded)) : ''
  const privilege = getXmlValue(xml, 'Privilege') || 'User'
  const depart = getXmlValue(xml, 'Depart') || '0'
  const enabled = getXmlValue(xml, 'Enabled') === 'Yes'
  const faceEnrolled = getXmlValue(xml, 'FaceEnrolled') === 'Yes'
  const fingers = parseInt(getXmlValue(xml, 'Fingers') || '0')

  const user = {
    userId,
    name,
    privilege,
    department: depart,
    enabled,
    faceEnrolled,
    fingerprintCount: countBits(fingers)
  }

  const existingIndex = users.value.findIndex(u => u.userId === userId)
  if (existingIndex >= 0) {
    users.value[existingIndex] = user
  } else {
    users.value.push(user)
  }

  currentUserId.value = userId
  hasMore.value = getXmlValue(xml, 'More') === 'Yes'
  loading.value = false
}

const handleSetUserResult = (xml) => {
  const resultVal = getXmlValue(xml, 'Result')
  const type = getXmlValue(xml, 'Type')
  
  if (resultVal === 'OK') {
    result.value = `User ${type === 'Delete' ? 'deleted' : 'saved'} successfully`
    if (type === 'Delete') {
      users.value = users.value.filter(u => u.userId !== formData.value.userId)
    }
    showModal.value = false
    resetForm()
  } else {
    result.value = `Failed: ${getXmlValue(xml, 'Error') || resultVal}`
  }
}

const countBits = (n) => {
  let count = 0
  while (n) {
    count += n & 1
    n >>= 1
  }
  return Math.floor(count / 2)
}

const loadUsers = () => {
  users.value = []
  loading.value = true
  hasMore.value = true
  getFirstUserData(props.session)
}

const loadMore = () => {
  if (!hasMore.value || loading.value) return
  loading.value = true
  getNextUserData(props.session, currentUserId.value)
}

const openAddModal = () => {
  editingUser.value = null
  resetForm()
  showModal.value = true
}

const openEditModal = (user) => {
  editingUser.value = user
  formData.value = {
    userId: user.userId,
    name: user.name,
    privilege: user.privilege,
    department: user.department,
    enabled: user.enabled,
    card: '',
    password: ''
  }
  showModal.value = true
}

const resetForm = () => {
  formData.value = {
    userId: '',
    name: '',
    privilege: 'User',
    department: '0',
    enabled: true,
    card: '',
    password: ''
  }
}

const saveUser = () => {
  if (!formData.value.userId) {
    result.value = 'User ID is required'
    return
  }
  setUserData(props.session, formData.value)
}

const confirmDelete = (user) => {
  if (confirm(`Delete user ${user.userId}?`)) {
    deleteUser(props.session, user.userId)
    formData.value.userId = user.userId
  }
}

const goBack = () => {
  router.push('/devices')
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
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
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white">User Management</h2>
          <p class="text-sm text-gray-500 dark:text-gray-400">Manage users on this device</p>
        </div>
      </div>
      <div class="flex gap-3">
        <button 
          @click="loadUsers"
          :disabled="loading"
          class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
        >
          <svg class="w-4 h-4" :class="{ 'animate-spin': loading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Load Users
        </button>
        <button 
          @click="openAddModal"
          class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Add User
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

    <!-- Users Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 dark:bg-gray-700">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">User ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Privilege</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Biometrics</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            <tr v-if="users.length === 0 && !loading">
              <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <p>No users loaded. Click "Load Users" to fetch from device.</p>
              </td>
            </tr>
            <tr v-for="user in users" :key="user.userId" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
              <td class="px-6 py-4 whitespace-nowrap">
                <span class="font-medium text-gray-900 dark:text-white">{{ user.userId }}</span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-gray-700 dark:text-gray-300">
                {{ user.name || '-' }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span 
                  class="px-2 py-1 text-xs font-medium rounded-full"
                  :class="{
                    'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-400': user.privilege === 'Administrator',
                    'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400': user.privilege === 'Manager',
                    'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300': user.privilege === 'User'
                  }"
                >
                  {{ user.privilege }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center gap-2">
                  <span v-if="user.faceEnrolled" class="inline-flex items-center gap-1 px-2 py-0.5 bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-400 text-xs rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Face
                  </span>
                  <span v-if="user.fingerprintCount > 0" class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-400 text-xs rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                    </svg>
                    {{ user.fingerprintCount }} FP
                  </span>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span 
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full"
                  :class="user.enabled 
                    ? 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400' 
                    : 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-400'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="user.enabled ? 'bg-green-500' : 'bg-red-500'"></span>
                  {{ user.enabled ? 'Enabled' : 'Disabled' }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right">
                <button 
                  @click="openEditModal(user)"
                  class="text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 mr-3"
                >
                  Edit
                </button>
                <button 
                  @click="confirmDelete(user)"
                  class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                >
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Load More -->
      <div v-if="hasMore && users.length > 0" class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
        <button 
          @click="loadMore"
          :disabled="loading"
          class="w-full py-2 text-sm text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300"
        >
          {{ loading ? 'Loading...' : 'Load More Users' }}
        </button>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-black/50" @click="showModal = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-md p-6">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
            {{ editingUser ? 'Edit User' : 'Add User' }}
          </h3>
          
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">User ID</label>
              <input 
                v-model="formData.userId"
                :disabled="!!editingUser"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name</label>
              <input 
                v-model="formData.name"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Privilege</label>
              <select 
                v-model="formData.privilege"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
              >
                <option v-for="p in privileges" :key="p" :value="p">{{ p }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Department</label>
              <input 
                v-model="formData.department"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password (6 digits)</label>
              <input 
                v-model="formData.password"
                type="text"
                maxlength="6"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div class="flex items-center gap-2">
              <input 
                v-model="formData.enabled"
                type="checkbox"
                id="enabled"
                class="w-4 h-4 text-blue-600 rounded border-gray-300"
              />
              <label for="enabled" class="text-sm text-gray-700 dark:text-gray-300">Enabled</label>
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
              @click="saveUser"
              class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
            >
              Save
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
