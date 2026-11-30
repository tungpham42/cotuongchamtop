{{-- Colours for the "download board" canvas, read at capture time from the active
     <html data-board-theme> tokens (full.css): --xq-notation-ink / --xq-notation-bg. --}}
<script>
    function xqCaptureTheme() {
        const styles = getComputedStyle(document.documentElement);
        const token = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;

        const ink = token('--xq-notation-ink', '#4a2615');
        const background = token('--xq-notation-bg', '#e0c088');

        // Canvas cannot take a CSS gradient string, so rebuild it from its hex stops
        // (same 145deg direction as the board frame).
        function backgroundFill(context, x, y, width, height) {
            const stops = Array.from(background.matchAll(/(#[0-9a-f]{3,8})(?:\s+([\d.]+)%)?/gi));
            if (stops.length < 2) {
                return stops.length ? stops[0][1] : background;
            }
            const angle = 145 * Math.PI / 180;
            const dx = Math.sin(angle);
            const dy = -Math.cos(angle);
            const half = (Math.abs(width * dx) + Math.abs(height * dy)) / 2;
            const cx = x + width / 2;
            const cy = y + height / 2;
            const gradient = context.createLinearGradient(cx - dx * half, cy - dy * half, cx + dx * half, cy + dy * half);
            stops.forEach(function (stop, i) {
                gradient.addColorStop(stop[2] !== undefined ? stop[2] / 100 : i / (stops.length - 1), stop[1]);
            });
            return gradient;
        }

        return { ink: ink, backgroundFill: backgroundFill };
    }
</script>
