import { sveltekit } from '@sveltejs/kit/vite';
import adapter from '@sveltejs/adapter-static';
import { defineConfig } from 'vite';
const basePath = process.env.BASE_PATH || '';
if (!/^(?:\/[A-Za-z0-9_-]+)*$/.test(basePath)) throw new Error('BASE_PATH must be empty or a safe path without a trailing slash');
export default defineConfig({plugins:[sveltekit({paths:{base:basePath as '' | `/${string}`},adapter:adapter({fallback:'index.html'})})],server:{proxy:{'/api':'http://127.0.0.1:8080','/mcp':'http://127.0.0.1:8080'}}});
