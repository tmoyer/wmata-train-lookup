/**
 * main.ts
 *
 * Bootstraps Vuetify and other plugins then mounts the App`
 */

// Plugins
import { registerPlugins } from '@/plugins'

// Components
import App from './App.vue'

// Composables
import { createApp } from 'vue'
import StationsSelectComponent from '@/components/Stations.vue';

// Styles
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap';
import 'unfonts.css'

const app = createApp(App)

registerPlugins(app)

app.component('StationsSelectComponent', StationsSelectComponent)

app.mount('#app')
