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
