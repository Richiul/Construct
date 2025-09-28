<template>
  <div class="max-w-4xl mx-auto p-6">
    <div v-if="loading" class="flex justify-center items-center h-64">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>
    
    <div v-else-if="task" class="space-y-6">
      <!-- Header -->
      <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="flex justify-between items-start">
          <div>
            <h1 class="text-3xl font-bold text-gray-900">{{ task.title }}</h1>
            <p class="text-gray-600 mt-2">{{ task.description }}</p>
            <div class="flex items-center space-x-4 mt-4">
              <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                    :class="statusClasses[task.status]">
                {{ task.status.replace('_', ' ').toUpperCase() }}
              </span>
              <span v-if="task.priority" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                    :class="priorityClasses[task.priority]">
                {{ task.priority.toUpperCase() }}
              </span>
              <span class="text-sm text-gray-500">
                Created {{ formatDate(task.created_at) }}
              </span>
            </div>
          </div>
          <div class="text-right">
            <div class="space-y-2">
              <button
                v-if="task.status === 'pending'"
                @click="updateTaskStatus('in_progress')"
                class="btn-primary block"
              >
                Start Task
              </button>
              <button
                v-if="task.status === 'in_progress'"
                @click="updateTaskStatus('completed')"
                class="btn-success block"
              >
                Mark Complete
              </button>
              <router-link
                :to="`/tasks/${task.id}/edit`"
                class="btn-secondary block"
              >
                Edit Task
              </router-link>
            </div>
          </div>
        </div>
        
        <div class="mt-6 pt-6 border-t border-gray-200">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500">Project</h3>
              <p class="mt-1 text-sm text-gray-900">
                <router-link :to="`/projects/${task.project.id}`" class="text-blue-600 hover:text-blue-800">
                  {{ task.project.name }}
                </router-link>
              </p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500">Assigned To</h3>
              <p class="mt-1 text-sm text-gray-900">
                {{ task.assigned_worker ? task.assigned_worker.name : 'Unassigned' }}
              </p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500">Due Date</h3>
              <p class="mt-1 text-sm text-gray-900">
                {{ task.due_date ? formatDate(task.due_date) : 'Not set' }}
              </p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500">Estimated Hours</h3>
              <p class="mt-1 text-sm text-gray-900">
                {{ task.estimated_hours || 'Not set' }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Task Details -->
      <div class="bg-white rounded-lg shadow-sm p-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Task Details</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="space-y-4">
            <div>
              <h3 class="text-sm font-medium text-gray-700">Full Description</h3>
              <div class="mt-2 text-sm text-gray-900 whitespace-pre-wrap">
                {{ task.description || 'No detailed description provided.' }}
              </div>
            </div>
            
            <div v-if="task.notes">
              <h3 class="text-sm font-medium text-gray-700">Notes</h3>
              <div class="mt-2 text-sm text-gray-900 whitespace-pre-wrap">
                {{ task.notes }}
              </div>
            </div>
          </div>
          
          <div class="space-y-4">
            <div>
              <h3 class="text-sm font-medium text-gray-700">Progress</h3>
              <div class="mt-2">
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                  <span>Completion</span>
                  <span>{{ task.progress || 0 }}%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                  <div 
                    class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                    :style="{ width: `${task.progress || 0}%` }"
                  ></div>
                </div>
              </div>
            </div>
            
            <div v-if="task.actual_hours">
              <h3 class="text-sm font-medium text-gray-700">Time Tracking</h3>
              <div class="mt-2 text-sm text-gray-900">
                <div>Actual Hours: {{ task.actual_hours }}</div>
                <div v-if="task.estimated_hours">
                  Estimated Hours: {{ task.estimated_hours }}
                </div>
                <div v-if="task.estimated_hours" class="text-xs mt-1"
                     :class="task.actual_hours > task.estimated_hours ? 'text-red-600' : 'text-green-600'">
                  {{ task.actual_hours > task.estimated_hours ? 'Over' : 'Under' }} estimate by 
                  {{ Math.abs(task.actual_hours - task.estimated_hours) }} hours
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Time Logs -->
      <div v-if="timeLogs.length > 0" class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">Time Logs</h2>
        </div>
        
        <div class="divide-y divide-gray-200">
          <div v-for="log in timeLogs" :key="log.id" class="p-6">
            <div class="flex justify-between items-start">
              <div>
                <div class="text-sm font-medium text-gray-900">
                  {{ log.worker.name }}
                </div>
                <div class="text-sm text-gray-500 mt-1">
                  {{ formatDateTime(log.start_time) }} - 
                  {{ log.end_time ? formatDateTime(log.end_time) : 'In Progress' }}
                </div>
                <div v-if="log.description" class="text-sm text-gray-700 mt-2">
                  {{ log.description }}
                </div>
              </div>
              <div class="text-right">
                <div class="text-sm font-medium text-gray-900">
                  {{ calculateDuration(log) }} hours
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Subtasks -->
      <div v-if="subtasks.length > 0" class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">Subtasks</h2>
        </div>
        
        <div class="divide-y divide-gray-200">
          <div v-for="subtask in subtasks" :key="subtask.id" class="p-6">
            <div class="flex items-center space-x-3">
              <input
                type="checkbox"
                :checked="subtask.completed"
                @change="toggleSubtask(subtask.id)"
                class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
              />
              <div class="flex-1">
                <div class="text-sm font-medium text-gray-900"
                     :class="{ 'line-through text-gray-500': subtask.completed }">
                  {{ subtask.title }}
                </div>
                <div v-if="subtask.description" class="text-sm text-gray-500 mt-1">
                  {{ subtask.description }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Comments/Updates -->
      <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">Comments & Updates</h2>
        </div>
        
        <div class="p-6">
          <form @submit.prevent="addComment" class="mb-6">
            <textarea
              v-model="newComment"
              class="input-field"
              rows="3"
              placeholder="Add a comment or update..."
              required
            ></textarea>
            <div class="mt-3 flex justify-end">
              <button type="submit" class="btn-primary">
                Add Comment
              </button>
            </div>
          </form>
          
          <div class="space-y-4">
            <div v-for="comment in comments" :key="comment.id" class="border-l-4 border-blue-200 pl-4">
              <div class="flex justify-between items-start">
                <div class="text-sm font-medium text-gray-900">{{ comment.user.name }}</div>
                <div class="text-sm text-gray-500">{{ formatDateTime(comment.created_at) }}</div>
              </div>
              <div class="text-sm text-gray-700 mt-1 whitespace-pre-wrap">{{ comment.content }}</div>
            </div>
            
            <div v-if="comments.length === 0" class="text-center text-gray-500 py-4">
              No comments yet.
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <div v-else class="text-center py-8 text-gray-500">
      Task not found.
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'

const route = useRoute()
const loading = ref(true)
const task = ref(null)
const timeLogs = ref([])
const subtasks = ref([])
const comments = ref([])
const newComment = ref('')

const statusClasses = {
  pending: 'bg-gray-100 text-gray-800',
  in_progress: 'bg-blue-100 text-blue-800',
  completed: 'bg-green-100 text-green-800',
  cancelled: 'bg-red-100 text-red-800'
}

const priorityClasses = {
  low: 'bg-gray-100 text-gray-800',
  normal: 'bg-blue-100 text-blue-800',
  high: 'bg-yellow-100 text-yellow-800',
  urgent: 'bg-red-100 text-red-800'
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatDateTime = (datetime) => {
  return new Date(datetime).toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const calculateDuration = (log) => {
  if (!log.end_time) return '0.0'
  const start = new Date(log.start_time)
  const end = new Date(log.end_time)
  const hours = (end - start) / (1000 * 60 * 60)
  return hours.toFixed(1)
}

const fetchTask = async () => {
  try {
    const response = await api.get(`/api/tasks/${route.params.id}`)
    task.value = response.data
  } catch (error) {
    console.error('Error fetching task:', error)
  } finally {
    loading.value = false
  }
}

const fetchTimeLogs = async () => {
  try {
    const response = await api.get(`/api/tasks/${route.params.id}/time-logs`)
    timeLogs.value = response.data
  } catch (error) {
    console.error('Error fetching time logs:', error)
  }
}

const fetchComments = async () => {
  try {
    const response = await api.get(`/api/tasks/${route.params.id}/comments`)
    comments.value = response.data
  } catch (error) {
    console.error('Error fetching comments:', error)
  }
}

const updateTaskStatus = async (status) => {
  try {
    await api.put(`/api/tasks/${task.value.id}`, { status })
    task.value.status = status
    if (status === 'completed') {
      task.value.progress = 100
    }
  } catch (error) {
    console.error('Error updating task status:', error)
  }
}

const toggleSubtask = async (subtaskId) => {
  try {
    await api.put(`/api/subtasks/${subtaskId}/toggle`)
    const subtask = subtasks.value.find(s => s.id === subtaskId)
    if (subtask) subtask.completed = !subtask.completed
  } catch (error) {
    console.error('Error toggling subtask:', error)
  }
}

const addComment = async () => {
  try {
    const response = await api.post(`/api/tasks/${task.value.id}/comments`, {
      content: newComment.value
    })
    comments.value.unshift(response.data)
    newComment.value = ''
  } catch (error) {
    console.error('Error adding comment:', error)
  }
}

onMounted(async () => {
  await Promise.all([
    fetchTask(),
    fetchTimeLogs(),
    fetchComments()
  ])
})
</script>