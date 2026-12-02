<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  assets: {
    type: Array,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['scan', 'edit', 'delete'])
const searchQuery = ref('')
const statusFilter = ref('All')

const filteredAssets = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()

  return props.assets.filter((asset) => {
    const matchesStatus = statusFilter.value === 'All' || asset.status === statusFilter.value
    const matchesQuery =
      !query ||
      [asset.vendor, asset.product, asset.version, asset.status].some((value) =>
        String(value ?? '')
          .toLowerCase()
          .includes(query)
      )

    return matchesStatus && matchesQuery
  })
})

const statusOptions = ['All', 'Active', 'Retired']
</script>

<template>
  <section class="panel asset-list-panel">
    <div class="panel-header asset-list-header">
      <div class="asset-list-title">
        <h2>Tracked Software Assets</h2>
        <span class="count-pill">{{ assets.length }}</span>
      </div>

      <div class="asset-list-controls">
        <label class="asset-search">
          <svg aria-hidden="true" viewBox="0 0 16 16">
            <circle cx="7" cy="7" r="4.5" />
            <path d="m10.5 10.5 3 3" />
          </svg>
          <input v-model="searchQuery" type="search" placeholder="Search assets" aria-label="Search assets" />
        </label>

        <select
          v-model="statusFilter"
          class="asset-status-select"
          aria-label="Filter assets by status"
        >
          <option
            v-for="status in statusOptions"
            :key="status"
            :value="status"
          >
            {{ status }}
          </option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="state-box">Loading asset watchlist...</div>

    <div v-else-if="assets.length === 0" class="state-box">
      No software assets tracked yet. Add your first asset above.
    </div>

    <div v-else-if="filteredAssets.length === 0" class="state-box">
      No assets match your search or status filter.
    </div>

    <div v-else class="table-wrapper">
      <table class="asset-table">
        <thead>
          <tr>
            <th>Vendor</th>
            <th>Product</th>
            <th>Version</th>
            <th>Status</th>
            <th class="actions-col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="asset in filteredAssets" :key="asset.id">
            <td><code>{{ asset.vendor }}</code></td>
            <td><code>{{ asset.product }}</code></td>
            <td>{{ asset.version }}</td>
            <td>
              <span
                class="badge"
                :class="asset.status === 'Active' ? 'badge-active' : 'badge-retired'"
              >
                {{ asset.status }}
              </span>
            </td>
            <td class="actions-cell">
              <button type="button" class="btn btn-sm btn-primary" @click="emit('scan', asset)">
                <svg aria-hidden="true" viewBox="0 0 16 16">
                  <circle cx="8" cy="8" r="6" />
                  <circle cx="8" cy="8" r="2.5" />
                  <path d="M8 2v3.5M14 8h-3.5" />
                </svg>
                Scan
              </button>
              <button type="button" class="btn btn-sm btn-secondary" @click="emit('edit', asset)">
                <svg aria-hidden="true" viewBox="0 0 16 16">
                  <path d="m10.8 2.2 3 3L5.2 13.8l-3.5.7.7-3.5zM9.3 3.7l3 3" />
                </svg>
                Edit
              </button>
              <button type="button" class="btn btn-sm btn-danger" @click="emit('delete', asset)">
                <svg aria-hidden="true" viewBox="0 0 16 16">
                  <path d="M3.5 5h9l-.6 9h-7.8zM2.5 3h11M6 3V1.8h4V3M6.5 7v4M9.5 7v4" />
                </svg>
                Delete
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
