<script setup>
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <div class="app-shell">
    <header class="navbar">
      <div class="navbar-inner">
        <RouterLink to="/" class="brand">
          <span class="brand-mark" aria-hidden="true">
            <svg
              viewBox="0 0 24 24"
              width="17"
              height="17"
              fill="none"
              stroke="currentColor"
              stroke-width="2.2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z" />
              <path d="M9 12l2 2 4-4" />
            </svg>
          </span>
          <span>ThreatScope</span>
        </RouterLink>

        <nav class="nav-links" aria-label="Main navigation">
          <RouterLink to="/" class="nav-link">
            <svg aria-hidden="true" viewBox="0 0 16 16">
              <rect x="2" y="2" width="4" height="4" rx="0.7" />
              <rect x="10" y="2" width="4" height="4" rx="0.7" />
              <rect x="2" y="10" width="4" height="4" rx="0.7" />
              <rect x="10" y="10" width="4" height="4" rx="0.7" />
            </svg>
            Dashboard
          </RouterLink>
          <RouterLink to="/assets" class="nav-link">
            <svg aria-hidden="true" viewBox="0 0 16 16">
              <path d="M6 3h8M6 8h8M6 13h8" />
              <path d="m2 3 .8.8L4.5 2M2 8l.8.8L4.5 7M2 13l.8.8L4.5 12" />
            </svg>
            Asset Watchlist
          </RouterLink>
        </nav>

        <div class="api-status">
          <span class="api-status-dot" aria-hidden="true"></span>
          <span>CIRCL API Ready</span>
        </div>
      </div>
    </header>

    <main class="main-container">
      <RouterView />
    </main>

    <footer class="app-footer">
      Vulnerability data provided by the CIRCL Vulnerability-Lookup API.
    </footer>
  </div>
</template>
