<script setup>
const props = defineProps({
  summary: {
    type: Object,
    default: () => ({}),
  },
  modelValue: {
    type: String,
    default: 'All',
  },
})

const emit = defineEmits(['update:modelValue'])

const filters = [
  { label: 'All', key: 'total' },
  { label: 'Critical', key: 'critical' },
  { label: 'High', key: 'high' },
  { label: 'Medium', key: 'medium' },
  { label: 'Low', key: 'low' },
  { label: 'Unknown', key: 'unknown' },
]
</script>

<template>
  <div class="severity-bar" role="group" aria-label="Filter vulnerabilities by severity">
    <button
      v-for="filter in filters"
      :key="filter.label"
      type="button"
      class="filter-pill"
      :class="[
        `filter-${filter.label.toLowerCase()}`,
        { active: props.modelValue === filter.label },
      ]"
      :aria-pressed="props.modelValue === filter.label"
      @click="emit('update:modelValue', filter.label)"
    >
      {{ filter.label }} ({{ props.summary?.[filter.key] ?? 0 }})
    </button>
  </div>
</template>
