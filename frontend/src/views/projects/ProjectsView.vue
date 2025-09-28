<script setup>
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import {
  FolderIcon,
  PlusIcon,
  MagnifyingGlassIcon,
  FunnelIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const loading = ref(true)
const projects = ref([])
const searchQuery = ref('')
const statusFilter = ref('')

const statusOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'planned', label: 'Planned' },
  { value: 'active', label: 'Active' },
  { value: 'on_hold', label: 'On Hold' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' }
]

onMounted(async () => {
  await loadProjects()
})

const loadProjects = async () => {
  try {
    loading.value = true
    const params = {}
    if (statusFilter.value) {
      params.status = statusFilter.value
    }
    
    const response = await api.get('/projects', { params })
    projects.value = response.data.data || response.data
  } catch (error) {
    console.error('Failed to load projects:', error)
  } finally {
    loading.value = false
  }
}

const filteredProjects = computed(() => {
  if (!searchQuery.value) return projects.value
  
  return projects.value.filter(project =>
    project.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
    project.description?.toLowerCase().includes(searchQuery.value.toLowerCase())
  )
})

const getProjectStatusColor = (status) => {
  switch (status) {
    case 'active':
      return 'bg-green-100 text-green-800'
    case 'planned':
      return 'bg-blue-100 text-blue-800'
    case 'on_hold':
      return 'bg-yellow-100 text-yellow-800'
    case 'completed':
      return 'bg-gray-100 text-gray-800'
    case 'cancelled':
      return 'bg-red-100 text-red-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD'
  }).format(amount || 0)
}

const formatDate = (date) => {
  if (!date) return ''
  return new Date(date).toLocaleDateString()
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Projects</h1>
        <p class="mt-1 text-sm text-gray-500">
          Manage your construction projects
        </p>
      </div>
      <router-link
        v-if="authStore.isManager"
        to="/projects/create"
        class="btn-primary"
      >
        <PlusIcon class="h-5 w-5 mr-2" />
        New Project
      </router-link>
    </div>

    <!-- Filters -->
    <div class="mb-6 flex flex-col sm:flex-row gap-4">
      <div class="relative flex-1">
        <MagnifyingGlassIcon class="absolute left-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search projects..."
          class="pl-10 form-input"
        />
      </div>
      <div class="flex items-center gap-4">
        <div class="flex items-center">
          <FunnelIcon class="h-5 w-5 text-gray-400 mr-2" />
          <select
            v-model="statusFilter"
            @change="loadProjects"
            class="form-input min-w-0"
          >
            <option
              v-for="option in statusOptions"
              :key="option.value"
              :value="option.value"
            >
              {{ option.label }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- Loading state -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
    </div>

    <!-- Projects grid -->
    <div v-else>
      <div v-if="filteredProjects.length === 0" class="card">
        <div class="card-body text-center py-12">
          <FolderIcon class="mx-auto h-12 w-12 text-gray-400" />
          <h3 class="mt-2 text-sm font-medium text-gray-900">No projects</h3>
          <p class="mt-1 text-sm text-gray-500">
            {{ searchQuery ? 'No projects match your search.' : 'Get started by creating a new project.' }}
          </p>
          <div v-if="authStore.isManager && !searchQuery" class="mt-6">
            <router-link to="/projects/create" class="btn-primary">
              <PlusIcon class="h-5 w-5 mr-2" />
              New Project
            </router-link>
          </div>
        </div>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div
          v-for="project in filteredProjects"
          :key="project.id"
          class="card hover:shadow-md transition-shadow cursor-pointer"
        >
          <router-link :to="`/projects/${project.id}`">
            <div class="card-body">
              <div class="flex items-start justify-between">
                <div class="flex-1">
                  <h3 class="text-lg font-medium text-gray-900 mb-2">
                    {{ project.name }}
                  </h3>
                  <span
                    :class="[
                      'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mb-3',
                      getProjectStatusColor(project.status)
                    ]"
                  >
                    {{ project.status.replace('_', ' ') }}
                  </span>
                </div>
              </div>

              <p class="text-sm text-gray-600 mb-4 line-clamp-2">
                {{ project.description }}
              </p>

              <div class="space-y-2">
                <div class="flex justify-between text-sm">
                  <span class="text-gray-500">Budget:</span>
                  <span class="font-medium">{{ formatCurrency(project.total_budget) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                  <span class="text-gray-500">Spent:</span>
                  <span class="font-medium" :class="project.is_over_budget ? 'text-red-600' : 'text-gray-900'">
                    {{ formatCurrency(project.total_spent) }}
                  </span>
                </div>
                <div class="flex justify-between text-sm">
                  <span class="text-gray-500">Progress:</span>
                  <span class="font-medium">{{ project.progress_percentage || 0 }}%</span>
                </div>
              </div>

              <!-- Progress bar -->
              <div class="mt-4">
                <div class="w-full bg-gray-200 rounded-full h-2">
                  <div
                    class="bg-primary-600 h-2 rounded-full transition-all"
                    :style="{ width: `${project.progress_percentage || 0}%` }"
                  ></div>
                </div>
              </div>

              <div class="mt-4 flex justify-between items-center text-xs text-gray-500">
                <span v-if="project.client">
                  Client: {{ project.client.name }}
                </span>
                <span v-if="project.estimated_end_date">
                  Due: {{ formatDate(project.estimated_end_date) }}
                </span>
              </div>
            </div>
          </router-link>
        </div>
      </div>
    </div>
  </div>
</template>