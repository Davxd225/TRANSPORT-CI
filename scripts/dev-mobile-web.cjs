const { spawn } = require('node:child_process');
const path = require('node:path');

const isWindows = process.platform === 'win32';
const child = spawn(
  isWindows ? 'npm.cmd' : 'npm',
  ['run', 'web', '--', '--port', '8081'],
  {
    cwd: path.resolve(__dirname, '..', 'TransportCI-Mobile'),
    env: { ...process.env, BROWSER: 'none' },
    shell: isWindows,
    stdio: 'inherit',
  },
);

child.on('error', (error) => {
  console.error('Impossible de lancer l’application mobile :', error.message);
  process.exitCode = 1;
});

child.on('exit', (code, signal) => {
  process.exitCode = code ?? (signal ? 1 : 0);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, () => child.kill(signal));
}
