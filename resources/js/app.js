import './bootstrap';

import { createApp } from 'vue';
import DraftPage from './pages/DraftPage.vue';

import TournamentPage from './pages/TournamentPage.vue';

const draftId = new URLSearchParams(location.search).get('tournament');
const app = draftId ? createApp(TournamentPage, { draftId }) : createApp(DraftPage);
app.mount('#app');