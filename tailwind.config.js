/** @type {import('tailwindcss').Config} */
module.exports = {
    content: ['./resources/views/**/*.blade.php', './app/**/*.php'],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
            },
            colors: {
                // Hijau tabung LPG 3 Kg
                gas: { 50: '#effaf3', 100: '#d8f3e2', 200: '#b3e6c8', 300: '#80d2a6', 400: '#48b97f', 500: '#239e62', 600: '#16804e', 700: '#136641', 800: '#135137', 900: '#10432f' },
                tanah: { 50: '#faf8f4', 100: '#f3efe6', 200: '#e6dfcf', 300: '#d3c8b0', 700: '#5b5240', 900: '#2a251b' },
            },
        },
    },
    plugins: [],
};
