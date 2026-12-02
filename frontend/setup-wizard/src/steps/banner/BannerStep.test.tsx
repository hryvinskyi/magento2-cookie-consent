/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/preact';
import { fakePreviewHost, type FakePreviewHost, type PreviewNote } from '../../test/fake-preview-host.ts';
import { createRuntime, StepPage, type RuntimeOptions } from '../../test/harness.tsx';
import { BANNER_STEP, TEXTS_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const optionsOf = (value: unknown): Readonly<Record<string, unknown>> =>
    (typeof value === 'object' && value !== null ? Object.fromEntries(Object.entries(value)) : {});

const pending = (): string => screen.getByTestId('pending').textContent ?? '';

/** The step drawn with a host that notes calls, once its preview is open. */
async function open(options: RuntimeOptions = {}, step = BANNER_STEP): Promise<{ host: FakePreviewHost; preview: PreviewNote; unmount: () => void }> {
    const host = fakePreviewHost();
    const { unmount } = render(<StepPage runtime={createRuntime({ ...options, loadModule: host.load })} step={step} />);
    await waitFor(() => assert.equal(host.previews.length, 1));
    const preview = host.previews[0];
    assert.ok(preview !== undefined);
    return { host, preview, unmount };
}

const lastUpdate = (preview: PreviewNote): Readonly<Record<string, unknown>> => optionsOf(preview.updates.at(-1));

describe('the Banner step', () => {
    it('opens the preview once with the scope\'s values, the first view, a desktop, a light page and the skeleton', async () => {
        const { host, preview } = await open();
        assert.deepEqual(host.loaded, ['@hryvinskyi/cookie-consent-banner-preview']);
        const params = preview.params;
        assert.deepEqual(
            [params['view'], params['device'], params['shop'], params['backdrop']],
            ['banner', 'desktop', 'light', 'skeleton'],
        );
        const options = optionsOf(params['options']);
        assert.deepEqual([options['look'], options['layout'], options['corners'], options['accent']], ['ink', 'box', 'soft', '#8c4a2b']);
        assert.equal(options['textTitle'], 'We use cookies');
        assert.equal(options['textRenewalTitle'], 'We have updated our cookie settings', 'the built-in wording of a text the step does not edit');
        assert.match(String(params['templates']), /hryvinskyi-cookie-consent-banner/);
        assert.equal(params['failureText'], 'The preview could not be drawn. The settings work as usual.');
    });

    it('draws a store view with what it inherits, in its own language', async () => {
        const { preview } = await open({ initialScope: 'store:2', values: { banner_look: { 'website:1': 'paper' } } });
        assert.equal(optionsOf(preview.params['options'])['look'], 'paper');
        assert.match(String(preview.params['templates']), /Cookie-Einstellungen/);
    });

    it('hands every edit to the preview, and shows the warning of the centred dialog', async () => {
        const { preview } = await open();
        assert.equal(screen.queryByText('The page cannot be used until the visitor chooses.'), null);

        fireEvent.click(screen.getByRole('radio', { name: /Centred dialog/ }));

        await waitFor(() => assert.equal(lastUpdate(preview)['layout'], 'dialog'));
        assert.ok(screen.getByText('The page cannot be used until the visitor chooses.'));
        assert.match(pending(), /default:banner_layout=dialog/);
    });

    it('shows another view, device, page or backdrop through the host, without opening it again', async () => {
        const { host, preview } = await open();
        fireEvent.click(screen.getByRole('button', { name: 'After a choice' }));
        await waitFor(() => assert.equal(preview.shows.length, 1));
        fireEvent.click(screen.getByRole('button', { name: 'Phone' }));
        await waitFor(() => assert.equal(preview.shows.length, 2));
        assert.deepEqual(preview.shows.at(-1), { view: 'after', device: 'phone', shop: 'light', backdrop: 'skeleton' });
        fireEvent.click(screen.getByRole('button', { name: 'Dark page' }));
        fireEvent.click(screen.getByRole('button', { name: 'Sample shop' }));
        await waitFor(() => assert.deepEqual(preview.shows.at(-1), { view: 'after', device: 'phone', shop: 'dark', backdrop: 'shop' }));
        assert.equal(host.previews.length, 1);
    });

    it('destroys the preview when the step goes', async () => {
        const { preview, unmount } = await open();
        unmount();
        assert.equal(preview.destroyed, true);
    });

    it('picking Contrast sets round corners, and fixes the buttons by the look', async () => {
        const { preview } = await open();
        fireEvent.click(screen.getByRole('radio', { name: /Contrast/ }));

        await waitFor(() => assert.match(pending(), /default:banner_look=contrast/));
        assert.match(pending(), /default:banner_corners=round/);
        assert.equal(lastUpdate(preview)['corners'], 'round');
        assert.ok(screen.getByText('Set by the look'));
        assert.equal(screen.queryByRole('radiogroup', { name: 'Buttons' }), null);
        assert.equal(screen.queryByRole('textbox', { name: /^(Accent|Button) colour$/ }), null);
        assert.ok(screen.getByText('With Contrast this is your shop’s scheme; the banner takes the opposite.'));
    });

    it('Paper asks only for the accent colour, refuses one that is not six-digit hex, and keeps it when hidden again', async () => {
        await open();
        fireEvent.click(screen.getByRole('radio', { name: /Paper/ }));
        const accent = await waitFor(() => screen.getByLabelText<HTMLInputElement>('Accent colour'));
        assert.equal(accent.value, '#8c4a2b');
        assert.equal(screen.queryByRole('radiogroup', { name: 'Buttons' }), null);

        fireEvent.input(accent, { target: { value: '#12345' } });
        await waitFor(() => assert.ok(screen.getByText('kit.colour.invalid')));
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.equal(screen.getByTestId('current').textContent, 'banner'));

        fireEvent.click(screen.getByRole('radio', { name: /Ink/ }));
        await waitFor(() => assert.equal(screen.queryByLabelText('Accent colour'), null));
        assert.match(pending(), /default:banner_accent=#12345/, 'the hidden accent keeps what was typed');
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.equal(screen.getByTestId('current').textContent, 'texts', 'a hidden accent holds nothing back'));
    });

    it('Ink with "Your colour" asks for the button colour under the choice', async () => {
        await open();
        const buttons = screen.getByRole('radiogroup', { name: 'Buttons' });
        assert.ok(within(buttons).getByText('Recommended'));
        fireEvent.click(within(buttons).getByRole('radio', { name: /Your colour/ }));
        await waitFor(() => assert.ok(screen.getByLabelText('Button colour')));
    });

    it('asks for the banner\'s own colours with every look, an empty one taking the look\'s colour', async () => {
        await open();
        for (const look of [/Ink/, /Contrast/, /Paper/]) {
            fireEvent.click(screen.getByRole('radio', { name: look }));
            for (const label of ['Banner background', 'Text colour', 'Button text colour']) {
                const input = await waitFor(() => screen.getByLabelText<HTMLInputElement>(label));
                assert.equal(input.value, '');
                assert.equal(input.placeholder, 'From the look');
            }
        }
    });

    it('names each colour picker for the field it picks a colour for', async () => {
        await open();
        for (const label of ['Banner background', 'Text colour', 'Button text colour']) {
            assert.ok(screen.getByRole('button', { name: `kit.colour.pickFor ${label}` }));
        }
        fireEvent.click(screen.getByRole('radio', { name: /Paper/ }));
        await waitFor(() => assert.ok(screen.getByRole('button', { name: 'kit.colour.pickFor Accent colour' })));
        fireEvent.click(screen.getByRole('radio', { name: /Ink/ }));
        fireEvent.click(within(screen.getByRole('radiogroup', { name: 'Buttons' })).getByRole('radio', { name: /Your colour/ }));
        await waitFor(() => assert.ok(screen.getByRole('button', { name: 'kit.colour.pickFor Button colour' })));
    });

    it('accepts an empty own colour, and holds the step back on one that is not six-digit hex', async () => {
        await open();
        const text = screen.getByLabelText<HTMLInputElement>('Text colour');

        fireEvent.input(text, { target: { value: '#12' } });
        await waitFor(() => assert.ok(screen.getByText('kit.colour.invalid')));
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.equal(screen.getByTestId('current').textContent, 'banner'));

        fireEvent.input(text, { target: { value: '' } });
        await waitFor(() => assert.equal(screen.queryByText('kit.colour.invalid'), null));
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.equal(screen.getByTestId('current').textContent, 'texts'));
    });

    it('redraws the preview with the own colours as they are typed', async () => {
        const { preview } = await open();
        fireEvent.input(screen.getByLabelText('Banner background'), { target: { value: '#231A2C' } });
        fireEvent.input(screen.getByLabelText('Text colour'), { target: { value: '#eeeeee' } });
        fireEvent.input(screen.getByLabelText('Button text colour'), { target: { value: '#ffffff' } });

        await waitFor(() => assert.deepEqual(
            [lastUpdate(preview)['backgroundColour'], lastUpdate(preview)['textColour'], lastUpdate(preview)['buttonTextColour']],
            ['#231a2c', '#eeeeee', '#ffffff'],
        ));
    });

    it('warns of an own colour the preview had to replace, and takes the warning away once nothing gave way', async () => {
        const host = fakePreviewHost();
        host.answerIssues([{ pair: 'text', ratio: 1.1, used: '#151515', schemes: ['dark'] }]);
        render(<StepPage runtime={createRuntime({ loadModule: host.load })} step={BANNER_STEP} />);
        const warning = 'In the dark colour scheme: Text on this background is hard to read (1.1:1, needs 4.5:1). The banner shows it in #151515.';

        await waitFor(() => assert.ok(screen.getByText(warning)));

        host.answerIssues([]);
        fireEvent.input(screen.getByLabelText('Text colour'), { target: { value: '#151515' } });
        await waitFor(() => assert.equal(screen.queryByText(warning), null));
    });

    it('offers the bar position for the bar only, and words the choices as the server labels them', async () => {
        await open();
        assert.equal(screen.queryByRole('group', { name: 'Bar position' }), null);
        fireEvent.click(screen.getByRole('radio', { name: /^Bar/ }));
        await waitFor(() => assert.ok(screen.getByRole('group', { name: 'Bar position' })));
        assert.ok(within(screen.getByRole('group', { name: 'Colour scheme' })).getByRole('button', { name: 'Follow the device' }));
        assert.ok(screen.getByRole('radio', { name: /Floating button/ }));
        assert.ok(screen.getByRole('radio', { name: /Link in the footer/ }));
        assert.ok(screen.getByText('A visitor can always change the choice, so one of the two is on.'));
    });

    it('sums the step up as the look and the layout', async () => {
        await open();
        fireEvent.click(screen.getByRole('radio', { name: /^Bar/ }));
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.match(screen.getByTestId('summaries').textContent ?? '', /banner=Ink, bar\|/));
    });

    it('at a website the card is inherited until "Override here"', async () => {
        await open({ initialScope: 'website:1' });
        assert.equal(screen.getByRole<HTMLInputElement>('radio', { name: /Paper/ }).disabled, true);
        fireEvent.click(screen.getByRole('button', { name: 'frame.action.override' }));
        await waitFor(() => assert.equal(screen.getByRole<HTMLInputElement>('radio', { name: /Paper/ }).disabled, false));
    });
});

describe('the Texts step\'s preview at real size', () => {
    it('draws the banner of the scope as a phone shows the corner box, and follows the texts as they are typed', async () => {
        const { preview } = await open({ values: { banner_layout: { default: 'bar' }, banner_look: { default: 'paper' } } }, TEXTS_STEP);
        assert.equal(preview.params['device'], 'phone');
        const options = optionsOf(preview.params['options']);
        assert.equal(options['layout'], 'box', 'the narrowest layout, whatever the banner is set to');
        assert.equal(options['look'], 'paper');
        assert.ok(screen.getByText('The corner box is the narrowest layout. A text that fits here fits the bar and the dialog.'));

        fireEvent.input(screen.getByLabelText('Title'), { target: { value: 'Cookies, briefly' } });

        await waitFor(() => assert.equal(lastUpdate(preview)['textTitle'], 'Cookies, briefly'));
        assert.equal(lastUpdate(preview)['layout'], 'box');
    });

    it('leaves the warnings of own colours to the Banner step', async () => {
        const host = fakePreviewHost();
        host.answerIssues([{ pair: 'text', ratio: 1.1, used: '#151515', schemes: ['light', 'dark'] }]);
        render(<StepPage runtime={createRuntime({ loadModule: host.load })} step={TEXTS_STEP} />);
        const warning = 'Text on this background is hard to read (1.1:1, needs 4.5:1). The banner shows it in #151515.';
        await waitFor(() => assert.equal(host.previews.length, 1));
        fireEvent.input(screen.getByLabelText('Title'), { target: { value: 'Cookies, briefly' } });
        await waitFor(() => assert.equal(optionsOf(host.previews[0]?.updates.at(-1))['textTitle'], 'Cookies, briefly'));
        assert.equal(screen.queryByText(warning), null);

        fireEvent.click(screen.getByTestId(`visit-${BANNER_STEP}`));
        await waitFor(() => assert.ok(screen.getByText(warning)));
    });
});
