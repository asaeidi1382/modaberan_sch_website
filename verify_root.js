const { chromium } = require('playwright');
const path = require('path');

(async () => {
  try {
    const browser = await chromium.launch();
    const page = await browser.newPage();

    console.log('Navigating to index.php...');
    await page.goto('http://localhost:8000/index.php');
    await page.screenshot({ path: 'final_index.png', fullPage: true });

    console.log('Navigating to news.php...');
    await page.goto('http://localhost:8000/news.php');
    await page.screenshot({ path: 'final_news.png', fullPage: true });

    await browser.close();
    console.log('Done.');
  } catch (err) {
    console.error(err);
    process.exit(1);
  }
})();
