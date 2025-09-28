<template>
  <div class="max-w-4xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Tasks</h1>
      <div class="flex space-x-3">
        <router-link
          to="/tasks/create"
          class="btn-primary"
        >
          <PlusIcon class="h-4 w-4 mr-2" />
          New Task
        </router-link>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
      <div class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-64">
          <div class="relative">
            <MagnifyingGlassIcon class="h-5 w-5 absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400" />
            <input
              v-model="searchTerm"
              type="text"
              placeholder="Search tasks..."
              class="input-field pl-10"
            />
          </div>
        </div>
        
        <select v-model="selectedStatus" class="input-field min-w-32">
          <option value="">All Status</option>
          <option value="pending">Pending</option>
          <option value="in_progress">In Progress</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
        
        <select v-model="selectedProject" class="input-field min-w-48">
          <option value="">All Projects</option>
          <option v-for="project in projects" :key="project.id" :value="project.id">
            {{ project.name }}
          </option>
        </select>
        
        <select v-model="selectedAssignee" class="input-field min-w-48">
          <option value="">All Workers</option>
          <option v-for="worker in workers" :key="worker.id" :value="worker.id">
            {{ worker.name }}
          </option>
        </select>
      </div>
    </div>

    <!-- Task Board -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Pending Tasks -->
      <div class="bg-gray-50 rounded-lg p-4">
        <h3 class="font-medium text-gray-900 mb-4 flex items-center">
          <ClockIcon class="h-5 w-5 text-gray-500 mr-2" />
          Pending ({{ getTasksByStatus('pending').length }})
        </h3>
        <div class="space-y-3">
          <TaskCard
            v-for="task in getTasksByStatus('pending')"
            :key="task.id"
            :task="task"
            @update="fetchTasks"
          />
        </div>
      </div>

      <!-- In Progress Tasks -->
      <div class="bg-blue-50 rounded-lg p-4">
        <h3 class="font-medium text-gray-900 mb-4 flex items-center">
          <PlayIcon class="h-5 w-5 text-blue-500 mr-2" />
          In Progress ({{ getTasksByStatus('in_progress').length }})
        </h3>
        <div class="space-y-3">
          <TaskCard
            v-for="task in getTasksByStatus('in_progress')"
            :key="task.id"
            :task="task"
            @update="fetchTasks"
          />
        </div>
      </div>

      <!-- Completed Tasks -->
      <div class="bg-green-50 rounded-lg p-4">
        <h3 class="font-medium text-gray-900 mb-4 flex items-center">
          <CheckCircleIcon class="h-5 w-5 text-green-500 mr-2" />
          Completed ({{ getTasksByStatus('completed').length }})
        </h3>
        <div class="space-y-3">
          <TaskCard
            v-for="task in getTasksByStatus('completed')"
            :key="task.id"
            :task="task"
            @update="fetchTasks"
          />
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center h-32 mt-8">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
    </div>

    <!-- Empty State -->
    <div v-if="!loading && filteredTasks.length === 0" class="text-center py-12 text-gray-500 mt-8">
      <ClipboardDocumentListIcon class="h-12 w-12 mx-auto text-gray-300 mb-4" />
      <p class="text-lg">No tasks found</p>
      <p class="text-sm">
        {{ searchTerm || selectedStatus || selectedProject || selectedAssignee ? 'Try adjusting your filters' : 'Create your first task to get started' }}
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import TaskCard from '@/components/TaskCard.vue'
import {
  PlusIcon,
  MagnifyingGlassIcon,
  ClockIcon,
  PlayIcon,
  CheckCircleIcon,
  ClipboardDocumentListIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const loading = ref(true)
const tasks = ref([])
const projects = ref([])
const workers = ref([])
const searchTerm = ref('')
const selectedStatus = ref('')
const selectedProject = ref('')
const selectedAssignee = ref('')

const filteredTasks = computed(() => {
  let filtered = tasks.value

  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase()
    filtered = filtered.filter(task =>
      task.title.toLowerCase().includes(term) ||
      task.description?.toLowerCase().includes(term) ||
      task.project?.name.toLowerCase().includes(term) ||
      task.assigned_worker?.name.toLowerCase().includes(term)
    )
  }

  if (selectedStatus.value) {
    filtered = filtered.filter(task => task.status === selectedStatus.value)
  }

  if (selectedProject.value) {
    filtered = filtered.filter(task => task.project_id == selectedProject.value)
  }

  if (selectedAssignee.value) {
    filtered = filtered.filter(task => task.assigned_worker_id == selectedAssignee.value)
  }

  return filtered
})

const getTasksByStatus = (status) => {
  return filteredTasks.value.filter(task => task.status === status)
}

const fetchTasks = async () => {
  try {
    loading.value = true
    const response = await api.get('/api/tasks')
    tasks.value = response.data
  } catch (error) {
    console.error('Error fetching tasks:', error)
  } finally {
    loading.value = false
  }
}

const fetchProjects = async () => {
  try {
    const response = await api.get('/api/projects')
    projects.value = response.data
  } catch (error) {
    console.error('Error fetching projects:', error)
  }
}

const fetchWorkers = async () => {
  try {
    const response = await api.get('/api/users?role=worker')
    workers.value = response.data
  } catch (error) {
    console.error('Error fetching workers:', error)
  }
}

onMounted(async () => {
  await Promise.all([
    fetchTasks(),
    fetchProjects(),
    fetchWorkers()
  ])
})
</script>