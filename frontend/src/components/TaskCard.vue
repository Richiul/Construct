<template>
  <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
    <div class="flex justify-between items-start mb-3">
      <div class="flex-1">
        <h4 class="font-medium text-gray-900 text-sm">
          <router-link
            :to="`/tasks/${task.id}`"
            class="hover:text-blue-600"
          >
            {{ task.title }}
          </router-link>
        </h4>
        <p class="text-xs text-gray-600 mt-1">{{ task.description }}</p>
      </div>
      
      <div class="ml-3">
        <button
          @click="showActions = !showActions"
          class="text-gray-400 hover:text-gray-600"
        >
          <EllipsisVerticalIcon class="h-4 w-4" />
        </button>
        
        <div v-if="showActions" class="absolute right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-10">
          <button
            v-if="task.status === 'pending'"
            @click="updateTaskStatus('in_progress')"
            class="block w-full text-left px-3 py-1 text-sm text-gray-700 hover:bg-gray-100"
          >
            Start Task
          </button>
          <button
            v-if="task.status === 'in_progress'"
            @click="updateTaskStatus('completed')"
            class="block w-full text-left px-3 py-1 text-sm text-gray-700 hover:bg-gray-100"
          >
            Mark Complete
          </button>
          <router-link
            :to="`/tasks/${task.id}/edit`"
            class="block w-full text-left px-3 py-1 text-sm text-gray-700 hover:bg-gray-100"
          >
            Edit Task
          </router-link>
        </div>
      </div>
    </div>

    <div class="space-y-2">
      <div v-if="task.project" class="flex items-center text-xs text-gray-500">
        <FolderIcon class="h-3 w-3 mr-1" />
        {{ task.project.name }}
      </div>
      
      <div v-if="task.assigned_worker" class="flex items-center text-xs text-gray-500">
        <UserIcon class="h-3 w-3 mr-1" />
        {{ task.assigned_worker.name }}
      </div>
      
      <div v-if="task.due_date" class="flex items-center text-xs text-gray-500">
        <CalendarIcon class="h-3 w-3 mr-1" />
        Due {{ formatDate(task.due_date) }}
      </div>
    </div>

    <div class="flex justify-between items-center mt-3">
      <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
            :class="statusClasses[task.status]">
        {{ task.status.replace('_', ' ').toUpperCase() }}
      </span>
      
      <div v-if="task.priority" class="flex items-center text-xs">
        <span
          class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
          :class="priorityClasses[task.priority]"
        >
          {{ task.priority.toUpperCase() }}
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import api from '@/services/api'
import {
  EllipsisVerticalIcon,
  FolderIcon,
  UserIcon,
  CalendarIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({
  task: {
    type: Object,
    required: true
  }
})

const emit = defineEmits(['update'])

const showActions = ref(false)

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
    month: 'short',
    day: 'numeric'
  })
}

const updateTaskStatus = async (status) => {
  try {
    await api.put(`/api/tasks/${props.task.id}`, { status })
    emit('update')
    showActions.value = false
  } catch (error) {
    console.error('Error updating task status:', error)
  }
}
</script>