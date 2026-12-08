import { createApp } from 'vue'
import CampusAtlas from './atlas/CampusAtlas.vue'

const host = document.getElementById('atlas')
const source = document.getElementById('atlas-data')?.textContent
if (host && source) {
    createApp(CampusAtlas, { data: JSON.parse(source) }).mount(host)
}
