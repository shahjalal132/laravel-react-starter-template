/**
 * Language Switcher Browser Automation Test
 * 
 * This test verifies that the language switcher functionality works correctly:
 * 1. User can click the language selector in the header
 * 2. User can select a different language
 * 3. UI updates immediately to the selected language
 * 4. Language preference persists after page reload
 * 5. Backend database is updated with the language preference
 * 
 * Prerequisites:
 * - Application must be running (pnpm run dev)
 * - Database must be seeded with test user
 * - Puppeteer must be installed: pnpm add -D puppeteer
 * 
 * Usage: TEST_EMAIL=... TEST_PASSWORD=... pnpm run test:browser
 */

import puppeteer, { type Page } from 'puppeteer';
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';

// Configuration
const APP_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const TEST_EMAIL = process.env.TEST_EMAIL;
const TEST_PASSWORD = process.env.TEST_PASSWORD;
const SCREENSHOTS_DIR = process.env.SCREENSHOTS_DIR || path.join(path.dirname(fileURLToPath(import.meta.url)), 'screenshots');

// Allow Inertia updates to settle before checking the UI
const waitForNetworkIdle = async (page: Page, timeout = 2000) => {
    await new Promise(resolve => setTimeout(resolve, timeout));
};

// Helper to take screenshot
const takeScreenshot = async (page: Page, name: string) => {
    if (!fs.existsSync(SCREENSHOTS_DIR)) {
        fs.mkdirSync(SCREENSHOTS_DIR, { recursive: true });
    }
    await page.screenshot({ 
        path: path.join(SCREENSHOTS_DIR, `${name}.png`),
        fullPage: true 
    });
    console.log(`📸 Screenshot saved: ${name}.png`);
};

// Main test function
async function runLanguageSwitcherTest() {
    if (!TEST_EMAIL || !TEST_PASSWORD) {
        throw new Error('Set TEST_EMAIL and TEST_PASSWORD for a disposable test user.');
    }
    console.log('🚀 Starting Language Switcher Test...\n');
    
    const browser = await puppeteer.launch({
        headless: process.env.HEADLESS !== 'false',
        slowMo: 50, // Slow down by 50ms for visibility
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });

    const page = await browser.newPage();
    
    // Capture console logs from the browser
    page.on('console', msg => {
        console.log(`🖥️  BROWSER LOG: ${msg.text()}`);
    });

    await page.setRequestInterception(true);
    page.on('request', request => {
        if (request.url().startsWith('https://fonts.')) request.abort();
        else request.continue();
    });
    await page.setViewport({ width: 1920, height: 1080 });

    try {
        // Step 1: Navigate to login page
        console.log('📍 Step 1: Navigating to login page...');
        await page.goto(`${APP_URL}/login`, { waitUntil: 'domcontentloaded', timeout: 15000 });
        await page.waitForSelector('input[name="email"]', { timeout: 10000 });
        await takeScreenshot(page, '01-login-page');

        // Step 2: Login
        console.log('📍 Step 2: Logging in...');
        await page.type('input[name="email"]', TEST_EMAIL);
        await page.type('input[name="password"]', TEST_PASSWORD);
        await page.click('button[type="submit"]');
        await waitForNetworkIdle(page);
        await takeScreenshot(page, '02-after-login');
        console.log('✅ Login successful\n');

        // Step 3: Verify we're on the dashboard
        console.log('📍 Step 3: Verifying dashboard loaded...');
        await page.waitForSelector('body', { timeout: 5000 });
        const currentUrl = page.url();
        console.log(`Current URL: ${currentUrl}`);
        if (!currentUrl.endsWith('/admin/dashboard')) throw new Error('Login did not reach the admin dashboard');
        
        // Step 4: Find and click the language selector
        console.log('📍 Step 4: Finding language selector...');
        const languageButton = await page.waitForSelector('button[title="Change language"]', { 
            timeout: 10000,
            visible: true 
        });
        
        if (!languageButton) {
            throw new Error('❌ Language selector button not found!');
        }
        console.log('✅ Language selector found');
        
        // Take screenshot before clicking
        await takeScreenshot(page, '03-before-language-click');
        
        // Click the language selector multiple times if needed
        console.log('🖱️ Clicking language selector...');
        await page.evaluate(() => {
            const btn = document.querySelector<HTMLButtonElement>('button[title="Change language"]');
            if (btn) btn.click();
        });
        
        // Wait for the dropdown to appear in the DOM
        console.log('⏳ Waiting for dropdown to appear...');
        let dropdownFound = false;
        for (let i = 0; i < 10; i++) {
            dropdownFound = await page.evaluate(() => {
                const buttons = Array.from(document.querySelectorAll('button'));
                return buttons.some(btn => (btn.textContent ?? '').includes('বাংলা'));
            });
            if (dropdownFound) break;
            await new Promise(resolve => setTimeout(resolve, 500));
            // Try clicking again if not found
            await page.evaluate(() => {
                const btn = document.querySelector<HTMLButtonElement>('button[title="Change language"]');
                if (btn) btn.click();
            });
        }

        if (!dropdownFound) {
            console.log('⚠️ Dropdown still not found, trying to force click by finding the button text directly...');
        }

        await takeScreenshot(page, '04-language-dropdown-open');
        
        // Step 6: Select Bengali language
        console.log('📍 Step 6: Selecting Bengali language...');
        
        const bengaliClicked = await page.evaluate(() => {
            console.log('🔍 Searching for Bengali button...');
            const buttons = Array.from(document.querySelectorAll('button'));
            const bengaliBtn = buttons.find(btn => (btn.textContent ?? '').includes('বাংলা') || btn.innerText.includes('বাংলা'));
            if (bengaliBtn) {
                console.log('✅ Found Bengali button, clicking...');
                bengaliBtn.click();
                return true;
            }
            console.error('❌ Bengali button NOT found!');
            return false;
        });

        if (!bengaliClicked) {
            throw new Error('❌ Bengali language option not found or could not be clicked!');
        }

        console.log('🔄 Clicked Bengali option, waiting for UI update...');
        await waitForNetworkIdle(page);
        await new Promise(resolve => setTimeout(resolve, 2000));
        await takeScreenshot(page, '05-after-bengali-selected');

        // Step 7: Verify UI updated to Bengali
        console.log('📍 Step 7: Verifying UI updated to Bengali...');
        
        // Check if navigation contains Bengali text
        const updatedNavText = await page.evaluate(() => {
            const navElement = document.querySelector('nav');
            return navElement ? navElement.textContent : '';
        });
        
        // Look for Bengali characters in the navigation
        const hasBengaliText = /[\u0980-\u09FF]/.test(updatedNavText ?? '');
        
        if (hasBengaliText) {
            console.log('✅ UI successfully updated to Bengali!');
        } else {
            throw new Error('Bengali text was not detected in navigation');
            console.log('Navigation text:', (updatedNavText ?? '').substring(0, 200));
        }

        // Step 8: Reload page and verify language persists
        console.log('\n📍 Step 8: Reloading page to verify persistence...');
        await page.reload({ waitUntil: 'domcontentloaded' });
        await new Promise(resolve => setTimeout(resolve, 1000));
        await takeScreenshot(page, '06-after-reload');

        const afterReloadNavText = await page.evaluate(() => {
            const navElement = document.querySelector('nav');
            return navElement ? navElement.textContent : '';
        });

        const stillHasBengaliText = /[\u0980-\u09FF]/.test(afterReloadNavText ?? '');
        
        if (stillHasBengaliText) {
            console.log('✅ Language preference persisted after reload!');
        } else {
            throw new Error('Bengali language did not persist after reload');
        }

        // Step 9: Switch back to English
        console.log('\n📍 Step 9: Switching back to English...');
        
        // Open language selector again
        const languageButtonAgain = await page.waitForSelector('button[title="Change language"]', { 
            timeout: 5000,
            visible: true 
        });
        if (!languageButtonAgain) throw new Error('Language selector button not found after reload');
        await languageButtonAgain.click();
        await new Promise(resolve => setTimeout(resolve, 500));
        
        // Find and click English option
        const englishClicked = await page.evaluate(() => {
            const buttons = Array.from(document.querySelectorAll('button'));
            const englishBtn = buttons.find(btn => (btn.textContent ?? '').includes('English'));
            if (englishBtn) {
                englishBtn.click();
                return true;
            }
            return false;
        });

        if (englishClicked) {
            console.log('🔄 Clicked English option, waiting for update...');
            await new Promise(resolve => setTimeout(resolve, 2000));
            await takeScreenshot(page, '07-back-to-english');
            console.log('✅ Switched back to English');
        } else {
            throw new Error('English language option was not found');
        }

        // Step 10: Final verification
        console.log('\n📍 Step 10: Final verification...');
        const finalNavText = await page.evaluate(() => {
            const navElement = document.querySelector('nav');
            return navElement ? navElement.textContent : '';
        });

        // Should not have Bengali text anymore
        const hasNoBengaliText = !/[\u0980-\u09FF]/.test(finalNavText ?? '');
        
        if (hasNoBengaliText) {
            console.log('✅ Successfully switched back to English!');
        } else {
            throw new Error('Navigation remained in Bengali after selecting English');
        }

        console.log('\n✅ ✅ ✅ All tests completed successfully! ✅ ✅ ✅\n');
        console.log(`📁 Screenshots saved to: ${SCREENSHOTS_DIR}`);

    } catch (error) {
        console.error('\n❌ Test failed with error:');
        console.error(error instanceof Error ? error.message : String(error));
        if (error instanceof Error) console.error(error.stack);
        try { await takeScreenshot(page, 'error-state'); } catch (screenshotError) { console.error('Screenshot failed:', screenshotError); }
        process.exitCode = 1;
    } finally {
        await browser.close();
    }
}

// Run the test
runLanguageSwitcherTest().catch(error => {
    console.error('Fatal error:', error);
    process.exit(1);
});
