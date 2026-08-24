import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const target = env.VITE_MOODLE_PROXY_TARGET || 'http://127.0.0.1:8080';
  return {
    plugins: [react()],
    server: {
      host: '0.0.0.0',
      port: Number(env.VITE_FRONTEND_PORT || 5173),
      allowedHosts: true,
      proxy: {
        '/moodle': {
          target,
          changeOrigin: true,
          rewrite: (path) => path.replace(/^\/moodle/, ''),
        },
      },
    },
  };
});
