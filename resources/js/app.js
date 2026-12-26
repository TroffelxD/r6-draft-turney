import './bootstrap';

import { createApp } from 'vue';
import DraftPage from './pages/DraftPage.vue';

import TournamentPage from './pages/TournamentPage.vue';
import MapAtlas from './pages/MapAtlas.vue';

const params=new URLSearchParams(location.search);
const draftId = params.get('tournament');
const app = params.has('maps') ? createApp(MapAtlas,{initial:params.get('maps'),draftId})
    : draftId ? createApp(TournamentPage, { draftId }) : createApp(DraftPage);
app.mount('#app');
