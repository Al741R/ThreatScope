<script setup>
defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: '',
  },
  message: {
    type: String,
    default: '',
  },
  confirmLabel: {
    type: String,
    default: 'Confirm',
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['confirm', 'cancel'])
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="modal-backdrop" @click.self="emit('cancel')">
      <section
        class="modal-dialog"
        role="dialog"
        aria-modal="true"
        :aria-label="title || 'Confirmation'"
      >
        <h2>{{ title }}</h2>
        <p>{{ message }}</p>
        <div class="modal-actions">
          <button
            type="button"
            class="btn btn-secondary"
            :disabled="loading"
            @click="emit('cancel')"
          >
            Cancel
          </button>
          <button
            type="button"
            class="btn btn-danger"
            :disabled="loading"
            @click="emit('confirm')"
          >
            {{ loading ? 'Working...' : confirmLabel }}
          </button>
        </div>
      </section>
    </div>
  </Teleport>
</template>
