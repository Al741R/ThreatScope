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
    const matchesQuery =
      !query ||
      [asset.vendor, asset.product, asset.version].some((value) =>
        String(value).toLowerCase().includes(query)
      )
    const matchesStatus = statusFilter.value === 'All' || asset.status === statusFilter.value

    return matchesQuery && matchesStatus
  })
})
</script>

<template>
  <section class="panel">
    <div class="panel-header">
      <h2>Tracked Software Assets</h2>
      <span class="count-pill">{{ assets.length }} total</span>
    </div>

    <div v-if="assets.length > 0" class="asset-toolbar">
      <label class="asset-search">
        <span>Search assets</span>
        <input v-model="searchQuery" type="search" placeholder="Vendor, product, or version">
      </label>
      <label class="asset-filter">
        <span>Status</span>
        <select v-model="statusFilter">
          <option value="All">All statuses</option>
          <option value="Active">Active</option>
          <option value="Retired">Retired</option>
        </select>
      </label>
    </div>

    <div v-if="loading" class="state-box">Loading asset watchlist...</div>

    <div v-else-if="assets.length === 0" class="state-box">
      No software assets tracked yet. Add your first asset above.
    </div>

    <div v-else-if="filteredAssets.length === 0" class="state-box state-empty">
      No assets match the current search or status filter.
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
            <td data-label="Vendor"><code>{{ asset.vendor }}</code></td>
            <td data-label="Product"><code>{{ asset.product }}</code></td>
            <td data-label="Version">{{ asset.version }}</td>
            <td data-label="Status">
              <span
                class="badge"
                :class="asset.status === 'Active' ? 'badge-active' : 'badge-retired'"
              >
                {{ asset.status }}
              </span>
            </td>
            <td class="actions-cell" data-label="Actions">
              <button type="button" class="btn btn-sm btn-primary" @click="emit('scan', asset)">
                Scan
              </button>
              <button type="button" class="btn btn-sm btn-secondary" @click="emit('edit', asset)">
                Edit
              </button>
              <button type="button" class="btn btn-sm btn-danger" @click="emit('delete', asset)">
                Delete
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
