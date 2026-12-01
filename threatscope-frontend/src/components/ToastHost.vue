<script setup>
defineProps({
  toasts: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['dismiss'])
</script>

<template>
  <div class="toast-stack" aria-live="polite" aria-relevant="additions">
    <article
      v-for="toast in toasts"
      :key="toast.id"
      class="toast"
      :class="`toast-${toast.tone}`"
      role="status"
    >
      <span>{{ toast.message }}</span>
      <button
        type="button"
        class="toast-dismiss"
        :aria-label="`Dismiss notification: ${toast.message}`"
        @click="emit('dismiss', toast.id)"
      >
        &times;
      </button>
    </article>
  </div>
</template>
