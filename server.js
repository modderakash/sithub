import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT) || 3000;
const HOST = '0.0.0.0';

const PUBLIC_FILES = new Map([
  ['/', 'index.html'],
  ['/index.html', 'index.html'],
  ['/appc419.js', 'appc419.js'],
  ['/configc419.js', 'configc419.js'],
  ['/styles8f8b.css', 'styles8f8b.css'],
  ['/theme.css', 'theme.css'],
]);

app.use(
  '/assets',
  express.static(path.join(__dirname, 'assets'), {
    dotfiles: 'ignore',
    fallthrough: false,
  })
);

for (const [route, file] of PUBLIC_FILES) {
  app.get(route, (_req, res) => {
    res.sendFile(path.join(__dirname, file));
  });
}

app.get('/{*splat}', (_req, res) => {
  res.sendFile(path.join(__dirname, 'index.html'));
});

app.listen(PORT, HOST, () => {
  console.log(`VIVI static server listening on http://${HOST}:${PORT}`);
});
