const {test, expect} = require('playwright/test');

// Set QUIQQER_TEST_URL to a running test installation with the password authenticator enabled.
test.use({baseURL: process.env.QUIQQER_TEST_URL});

test('username and password have matching field styles on admin login and reauthentication', async ({page}) => {
    await page.goto('/admin/');
    const fieldStyle = input => {
        const {height, width, borderRadius, backgroundColor, paddingBlock} = getComputedStyle(input);
        return {height, width, borderRadius, backgroundColor, paddingBlock};
    };

    async function checkFields(login) {
        const username = login.locator('[data-name="username"]');
        const password = login.locator('[data-name="password"]');
        const toggle = login.locator('[data-name="password-toggle"]');
        await expect(toggle).toBeVisible();
        const expected = await username.evaluate(fieldStyle);
        expect(await password.evaluate(fieldStyle)).toEqual(expected);
        await toggle.click();
        await expect(password).toHaveAttribute('type', 'text');
        expect(await password.evaluate(fieldStyle)).toEqual(expected);
    }

    await checkFields(page.locator('.quiqqer-auth-login-container'));
    await page.evaluate(() => new Promise((resolve, reject) => {
        require(['controls/users/LoginWindow'], LoginWindow => {
            new LoginWindow().open();
            resolve();
        }, reject);
    }));
    await checkFields(page.locator('.quiqqer-loginWindow .quiqqer-auth-login-container'));
});

test('reauthentication reserves room for the pending form and keeps small spare height on cancel', async ({page}) => {
    await page.goto('/admin/');
    await expect(page.locator('.quiqqer-auth-login-container [data-name="password-toggle"]')).toBeVisible();

    await page.evaluate(async () => {
        const [LoginWindow, loginCheck] = await new Promise((resolve, reject) => {
            require(['controls/users/LoginWindow', 'utils/LoginCheck'], (...modules) => resolve(modules), reject);
        });
        const check = loginCheck.check;
        loginCheck.check = () => new Promise(resolve => {
            window.resumeLoginCheck = () => {
                loginCheck.check = check;
                resolve(loginCheck.check());
            };
        });
        new LoginWindow().open();
    });

    const dialog = page.locator('.quiqqer-loginWindow');
    const height = () => dialog.evaluate(el => el.getBoundingClientRect().height);
    await expect(dialog).toHaveCSS('opacity', '1');
    await expect(dialog.locator('[data-name="login-title"]')).toBeVisible();
    await expect(dialog.locator('[data-name="login-close"]')).toBeEnabled();
    await expect(dialog.locator('input[type="password"]')).toHaveCount(0);
    const estimate = await height();

    await page.evaluate(() => window.resumeLoginCheck());
    const ready = dialog.locator('.quiqqer-loginWindow-body--ready');
    await expect(ready).toBeVisible();
    const openingHeight = await height();
    expect(Math.abs(openingHeight - estimate)).toBeLessThanOrEqual(40);
    await expect(dialog.locator('[data-name="username"]')).toBeFocused();
    await dialog.locator('[data-name="password-reset-link"]').first().click();
    await expect(dialog.locator('input[name="email"]')).toBeFocused();
    await expect(ready).toBeVisible();
    const resetHeight = await height();
    await dialog.locator('[name="cancel"]').click();
    await expect(dialog.locator('input[name="email"]')).toBeHidden();
    await expect(ready).toBeVisible();
    expect(resetHeight - openingHeight).toBeLessThanOrEqual(40);
    expect(await height()).toBe(resetHeight);
});

test('Enter and Space toggle password visibility without changing the value or submitting', async ({page}) => {
    await page.goto('/admin/');
    const login = page.locator('.quiqqer-auth-login-container');
    const password = login.locator('[data-name="password"]');
    const toggle = login.locator('[data-name="password-toggle"]');
    const value = 'Test password 42!';

    await expect(toggle).toBeVisible();
    await page.evaluate(() => {
        window.loginSubmitted = false;
        document.addEventListener('submit', event => {
            window.loginSubmitted = true;
            event.preventDefault();
            event.stopImmediatePropagation();
        }, true);
    });

    // Fill both required fields so browser validation cannot mask an unintended submit.
    await login.locator('[data-name="username"]').fill('keyboard-test');
    await password.fill(value);
    await expect(password).toHaveAttribute('type', 'password');
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');

    await page.keyboard.press('Tab');
    await expect(toggle).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(password).toHaveAttribute('type', 'text');
    await expect(toggle).toHaveAttribute('aria-pressed', 'true');
    await expect(password).toHaveValue(value);

    await page.keyboard.press('Space');
    await expect(password).toHaveAttribute('type', 'password');
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');
    await expect(password).toHaveValue(value);
    expect(await page.evaluate(() => window.loginSubmitted)).toBe(false);
});

test('required password change exposes only the selected field and keeps its primary action', async ({page}) => {
    await page.goto('/admin/');
    await expect(page.locator('.quiqqer-auth-login-container [data-name="password-toggle"]')).toBeVisible();
    await page.evaluate(() => new Promise((resolve, reject) => {
        require(['controls/users/password/Window'], PasswordWindow => {
            new PasswordWindow({uid: 'ui-test', mustChange: true}).open().then(resolve, reject);
        }, reject);
    }));

    const dialog = page.getByRole('dialog');
    const inputs = dialog.locator('input');
    const eyes = dialog.locator('[data-name="password-toggle"]');
    await expect(eyes).toHaveCount(3);
    await expect(dialog.locator('button[name="submit"]')).toBeVisible();
    await expect(dialog.locator('button[name="close"], button[name="cancel"], input[type="checkbox"]')).toHaveCount(0);

    for (let index = 0; index < 3; index++) {
        const eye = eyes.nth(index);
        await eye.press('Space');
        await expect(eye).toHaveAttribute('aria-pressed', 'true');
        await expect(inputs.nth(index)).toHaveAttribute('type', 'text');
        await expect(dialog.locator('input[type="password"]')).toHaveCount(2);
        await eye.press('Enter');
        await expect(eye).toHaveAttribute('aria-pressed', 'false');
        await expect(dialog.locator('input[type="password"]')).toHaveCount(3);
    }

    await inputs.first().press('Escape');
    await expect(dialog).toBeVisible();

    await page.setViewportSize({width: 390, height: 600});
    await expect(dialog).toBeInViewport({ratio: 1});
    await expect(dialog.locator('button[name="submit"]')).toBeInViewport({ratio: 1});
});

test('closing and reopening the password dialog releases its fields and eye controls', async ({page}) => {
    await page.goto('/admin/');
    await expect(page.locator('.quiqqer-auth-login-container [data-name="password-toggle"]')).toBeVisible();
    const cycles = await page.evaluate(async () => {
        const [PasswordWindow, QUI] = await new Promise((resolve, reject) => {
            require(['controls/users/password/Window', 'qui/QUI'], (...modules) => resolve(modules), reject);
        });
        const eyeCount = () => QUI.Controls.getByType('controls/users/password/VisibilityToggle').length;
        const initial = eyeCount();
        const first = new PasswordWindow({uid: 'ui-test'});
        const second = new PasswordWindow({uid: 'ui-test'});
        async function cycle(win, closeImmediately = false) {
            const opening = win.open();
            if (!closeImmediately) {
                await opening;
            }
            const form = win.getContent().querySelector('form');
            const fields = Array.from(form.querySelectorAll('input'));
            const ids = [form, ...form.querySelectorAll('[data-name="password-toggle"]')].map(el => el.dataset.quiid);
            const opened = eyeCount() - initial;
            fields.forEach(input => { input.value = 'fixture'; });
            await win.close();
            await opening;
            return {
                opened,
                remaining: eyeCount() - initial,
                registered: ids.some(id => QUI.Controls.getById(id)),
                cleared: fields.every(input => input.value === '')
            };
        }
        return [await cycle(first, true), await cycle(first), await cycle(second)];
    });
    for (const cycle of cycles) {
        expect(cycle).toEqual({opened: 3, remaining: 0, registered: false, cleared: true});
    }
});

test('frontend password dialog opens at its final height and scrolls only for real overflow', async ({page}) => {
    await page.setViewportSize({width: 1100, height: 1000});
    await page.goto('/');
    const dialog = page.locator('.qui-controls-user-password-quiWindow');
    const scroll = dialog.locator('[data-name="scroll"]');

    const heights = await page.evaluate(async () => {
        await window.whenQuiLoaded();
        const PasswordWindow = await new Promise((resolve, reject) => {
            require(['controls/users/password/Window'], resolve, reject);
        });
        const win = new PasswordWindow({uid: 'ui-test', mustChange: true});
        const elm = win.getElm();
        const logo = elm.querySelector('[data-name="login-logo"]');
        logo.removeAttribute('src');
        const heights = [];
        let frame;
        const sampleOpening = () => {
            if (Number(getComputedStyle(elm).opacity) > 0) {
                heights.push(elm.getBoundingClientRect().height);
            }
            frame = requestAnimationFrame(sampleOpening);
        };
        frame = requestAnimationFrame(sampleOpening);
        await win.open();
        cancelAnimationFrame(frame);
        const before = elm.getBoundingClientRect().height;
        logo.src = 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="600" height="180"/>';
        await logo.decode();
        await new Promise(requestAnimationFrame);

        win.$Password.save = () => Promise.reject({getMessage: () => 'Passwords do not match.'});
        const scroll = elm.querySelector('[data-name="scroll"]');
        window.passwordResizeFrames = [];
        const record = () => window.passwordResizeFrames.push({
            overflow: scroll.scrollHeight > scroll.clientHeight,
            scrollable: ['auto', 'scroll'].includes(getComputedStyle(scroll).overflowY)
        });
        // ResizeObserver also sees the rendering opportunity before the animation starts.
        new ResizeObserver(record).observe(win.getContent());
        win.addEvent('resizeBegin', () => {
            const sample = () => {
                record();
                if (win.$autoResizeAnimating) {
                    requestAnimationFrame(sample);
                }
            };
            sample();
        });
        return [...heights, before, win.getOpeningHeight()];
    });

    expect(Math.max(...heights) - Math.min(...heights)).toBeLessThan(1);
    const before = await dialog.evaluate(el => el.getBoundingClientRect().height);
    for (const input of await dialog.getByRole('textbox').all()) {
        await input.fill('example');
    }
    await dialog.locator('button[name="submit"]').click();
    await expect(dialog.getByRole('alert')).toBeVisible();
    await expect.poll(() => dialog.evaluate(el => el.getBoundingClientRect().height)).toBeGreaterThan(before);
    await expect(scroll).toHaveCSS('overflow-y', 'auto');
    const frames = await page.evaluate(() => window.passwordResizeFrames);
    expect(frames.some(frame => frame.overflow)).toBe(true);
    expect(frames.some(frame => frame.overflow && frame.scrollable)).toBe(false);

    await page.setViewportSize({width: 390, height: 480});
    await expect.poll(() => scroll.evaluate(el => el.scrollHeight - el.clientHeight)).toBeGreaterThan(0);
    await expect(scroll).toHaveCSS('overflow-y', 'auto');
    await expect(dialog.locator('button[name="submit"]')).toBeInViewport({ratio: 1});
});
