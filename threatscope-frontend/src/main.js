import './assets/styles/tokens.css'
import './assets/styles/base.css'
import './assets/styles/shell.css'
import './assets/styles/controls.css'
import './assets/styles/assets.css'
import './assets/styles/dashboard.css'
import './assets/styles/states.css'
import './assets/styles/vuln-card.css'
import './assets/styles/overlay.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
