/** Manage live CIRCL API scans,
 * ad-hoc lookups, and client-side caching */

import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useScannerStore = defineStore('scanner', () => {
  const activeScan = ref(null)
  const activeAssetId = ref(null)
  const scanning = ref(false)
  const error = ref(null)
  const isCached = ref(false)
  const fetchedAt = ref(null)
  const apiHealth = ref('ready')
  const lastTarget = ref(null)
  const cache = ref({})

  function clearError() {
    error.value = null
  }

  async function scanAsset(assetId, forceRefresh = false) {
    const cacheKey = `asset-${assetId}`
    lastTarget.value = {
      type: 'asset',
      assetId,
      vendor: '',
      product: '',
    }
    activeAssetId.value = assetId
    clearError()

    const cachedEntry = cache.value[cacheKey]
    if (!forceRefresh && cachedEntry) {
      activeScan.value = cachedEntry.data
      isCached.value = true
      fetchedAt.value = cachedEntry.fetchedAt
      apiHealth.value = 'ready'
      lastTarget.value = {
        ...lastTarget.value,
        vendor: cachedEntry.data.query?.vendor || '',
        product: cachedEntry.data.query?.product || '',
      }
      return { ok: true, cached: true }
    }

    scanning.value = true
    isCached.value = false
    fetchedAt.value = null
    apiHealth.value = 'busy'
    try {
      const { data } = await api.get(`/assets/${assetId}/scan`)
      const timestamp = new Date().toISOString()
      activeScan.value = data
      isCached.value = false
      fetchedAt.value = timestamp
      apiHealth.value = 'ready'
      lastTarget.value = {
        ...lastTarget.value,
        vendor: data.query?.vendor || '',
        product: data.query?.product || '',
      }
      cache.value[cacheKey] = { data, fetchedAt: timestamp }
      return { ok: true, cached: false }
    } catch (err) {
      activeScan.value = null
      isCached.value = false
      fetchedAt.value = null
      apiHealth.value = 'degraded'
      error.value =
        err.response?.data?.message ||
        'Unable to reach the vulnerability scanner. Check that Laravel is running.'
      return { ok: false }
    } finally {
      scanning.value = false
    }
  }

  async function quickLookup(vendor, product) {
    const cleanVendor = vendor.trim().toLowerCase()
    const cleanProduct = product.trim().toLowerCase()

    if (!cleanVendor || !cleanProduct) {
      error.value = 'Both vendor and product are required for a quick lookup.'
      return { ok: false }
    }

    activeAssetId.value = null
    clearError()
    lastTarget.value = {
      type: 'lookup',
      assetId: null,
      vendor: cleanVendor,
      product: cleanProduct,
    }
    scanning.value = true
    isCached.value = false
    fetchedAt.value = null
    apiHealth.value = 'busy'

    try {
      const { data } = await api.get('/scan', {
        params: {
          vendor: cleanVendor,
          product: cleanProduct,
        },
      })
      activeScan.value = data
      fetchedAt.value = new Date().toISOString()
      apiHealth.value = 'ready'
      return { ok: true }
    } catch (err) {
      activeScan.value = null
      apiHealth.value = 'degraded'
      error.value =
        err.response?.data?.message ||
        'Lookup failed. Verify the vendor/product names or try again.'
      return { ok: false }
    } finally {
      scanning.value = false
    }
  }

  async function retryLastTarget() {
    if (!lastTarget.value) {
      error.value = 'No previous scan is available to retry.'
      return { ok: false }
    }

    if (lastTarget.value.type === 'asset') {
      return scanAsset(lastTarget.value.assetId, true)
    }

    return quickLookup(lastTarget.value.vendor, lastTarget.value.product)
  }

  function clearScan() {
    activeScan.value = null
    activeAssetId.value = null
    error.value = null
    isCached.value = false
    fetchedAt.value = null
    apiHealth.value = 'ready'
  }

  return {
    activeScan,
    activeAssetId,
    scanning,
    error,
    isCached,
    fetchedAt,
    apiHealth,
    lastTarget,
    scanAsset,
    quickLookup,
    retryLastTarget,
    clearScan,
  }
})
