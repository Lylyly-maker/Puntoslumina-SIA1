import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";

// Makes /api work while using npm run dev (localhost:5173),
// so the PHP session cookie stays same-origin.
// Change the target to your XAMPP folder name.
export default defineConfig({
plugins: [react()],
server: {
proxy: {
"/api": {
target: "http://localhost/it304-3b-antaboc-jeanlynos",
changeOrigin: true,
},
},
},
});