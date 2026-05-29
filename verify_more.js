const { chromium } = require('playwright');

(async () => {
  try {
    const browser = await chromium.launch();
    const page = await browser.newPage();

    console.log('Navigating to news.php...');
    await page.goto('http://localhost:8000/news.php');
    await page.screenshot({ path: '/home/jules/news.png', fullPage: true });
    console.log('Saved news.png');

    console.log('Navigating to contact.php...');
    await page.goto('http://localhost:8000/contact.php');
    await page.screenshot({ path: '/home/jules/contact.png', fullPage: true });
    console.log('Saved contact.png');

    await browser.close();
  } catch (err) {
    console.error(err);
    process.exit(1);
  }
})();
