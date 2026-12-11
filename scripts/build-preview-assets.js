const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const files = [
  ['node_modules/mammoth/mammoth.browser.min.js', 'public/js/vendor/mammoth.browser.min.js'],
  ['node_modules/dompurify/dist/purify.min.js', 'public/js/vendor/purify.min.js'],
  ['node_modules/mammoth/LICENSE', 'public/js/vendor/mammoth.LICENSE'],
  ['node_modules/dompurify/LICENSE', 'public/js/vendor/dompurify.LICENSE'],
  ['node_modules/dompurify/LICENSE-MPL', 'public/js/vendor/dompurify.LICENSE-MPL'],
];

for (const [source, destination] of files) {
  const sourcePath = path.join(root, source);
  const destinationPath = path.join(root, destination);

  if (!fs.existsSync(sourcePath)) {
    throw new Error(`Missing preview dependency file: ${source}`);
  }

  fs.mkdirSync(path.dirname(destinationPath), { recursive: true });
  fs.copyFileSync(sourcePath, destinationPath);
}
