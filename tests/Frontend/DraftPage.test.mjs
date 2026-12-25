import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';
import { computed, ref } from 'vue';
import { parse, compileScript, compileTemplate } from '@vue/compiler-sfc';
import { getPlayerRoleSlugs } from '../../resources/js/components/draft/playerRoles.js';

const filename = new URL('../../resources/js/pages/DraftPage.vue', import.meta.url);
const source = readFileSync(filename, 'utf8');
const { descriptor } = parse(source);

function createPage(responses = []) {
    const requests = [];
    const context = vm.createContext({
        ref, computed, console, getPlayerRoleSlugs,
        fetch: async (url, options) => {
            requests.push({ url, options });
            assert.ok(responses.length, `Unexpected request: ${url}`);
            return { ok: true, json: async () => responses.shift() };
        },
    });
    const script = descriptor.scriptSetup.content.replace(/^import [\s\S]*?;\r?$/gm, '');
    vm.runInContext(`${script}\nglobalThis.page = {
        draft, draftId, offer, slots, selectedPlayer, selectedSlot, rolling,
        pendingOffer, error, draftCompleted, startOfferRoll, finishOfferRoll, pickPlayer,
    };`, context);
    return { page: context.page, requests };
}

test('Vue script and template compile with the completion state bound', () => {
    const script = compileScript(descriptor, { id: 'draft-page' });
    assert.ok(script.bindings.draftCompleted);
    const template = compileTemplate({
        source: descriptor.template.content, filename: filename.pathname,
        id: 'draft-page', compilerOptions: { bindingMetadata: script.bindings },
    });
    assert.deepEqual(template.errors, []);
});

for (const animated of [false, true]) {
    test(`pick submits the displayed offer id (${animated ? 'animated' : 'immediate'})`, async () => {
        const coachDraft = { id: 7, status: 'active', phase: 'coach' };
        const { page, requests } = createPage([
            { draft: coachDraft }, { draft: coachDraft, slots: [] },
            { draft: coachDraft, offer: { id: 43 } },
        ]);
        page.draftId.value = 7;
        page.startOfferRoll({
            offer: { id: 42, event_team_id: 999 },
            roll_candidates: animated ? [{}, {}] : [],
        });
        if (animated) {
            assert.equal(page.offer.value, null);
            await page.pickPlayer();
            assert.equal(requests.length, 0);
            page.finishOfferRoll();
        }
        assert.equal(page.offer.value.id, 42);
        page.selectedPlayer.value = { event_team_player_id: 15 };
        page.selectedSlot.value = { id: 2 };
        await page.pickPlayer();

        assert.equal(requests[0].url, '/api/drafts/7/pick');
        assert.deepEqual(JSON.parse(requests[0].options.body), {
            draft_offer_id: 42, event_team_player_id: 15, draft_slot_id: 2,
        });
        assert.equal(requests[2].url, '/api/drafts/7/coach-offer');
        assert.equal(page.error.value, null);
        assert.equal(page.draftCompleted.value, false);
        assert.equal(page.offer.value, null);
    });
}

test('an offer without a persisted id is rejected before it can be selected', () => {
    const { page } = createPage();
    page.startOfferRoll({ offer: { id: 42 }, roll_candidates: [] });
    page.startOfferRoll({ offer: { event_team_id: 999 }, roll_candidates: [{}, {}] });
    assert.equal(page.offer.value, null);
    assert.equal(page.pendingOffer.value, null);
    assert.equal(page.rolling.value, false);
    assert.match(page.error.value, /invalid draft offer/i);
});

test('role eligibility combines explicit roles, top ratings and historical IGL', () => {
    assert.deepEqual(getPlayerRoleSlugs({
        eligible_roles: [{ slug: 'support' }],
        ratings: { entry: 90, flex: 85, support: 80, igl: 75 },
        historical_role: { is_igl: true },
    }), ['support', 'entry', 'flex', 'igl']);
    assert.deepEqual(getPlayerRoleSlugs({ ratings: { igl: 90, entry: 80 } }), ['igl', 'entry']);
    assert.deepEqual(getPlayerRoleSlugs(null), []);
});
