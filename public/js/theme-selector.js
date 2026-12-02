/*
 * Theme selector FX: feeds the cursor position to each .theme-bundle card as
 * CSS variables (--mx/--my spotlight, --rx/--ry 3D tilt). All visuals live in
 * public/css/theme-selector-fx.css; this file only writes variables.
 * Skipped for touch-only devices and for users who prefer reduced motion.
 */
(function () {
    "use strict";

    var canHover =
        window.matchMedia && window.matchMedia("(hover: hover)").matches;
    var reduced =
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (!canHover || reduced) return;

    var MAX_TILT = 9; // degrees

    function bind(card) {
        var frame = 0;

        card.addEventListener("pointermove", function (e) {
            if (frame) return;
            frame = requestAnimationFrame(function () {
                frame = 0;
                var r = card.getBoundingClientRect();
                if (!r.width || !r.height) return;
                var px = (e.clientX - r.left) / r.width; // 0..1
                var py = (e.clientY - r.top) / r.height; // 0..1
                card.style.setProperty("--mx", (px * 100).toFixed(1) + "%");
                card.style.setProperty("--my", (py * 100).toFixed(1) + "%");
                card.style.setProperty(
                    "--rx",
                    ((px - 0.5) * 2 * MAX_TILT).toFixed(2) + "deg",
                );
                card.style.setProperty(
                    "--ry",
                    ((0.5 - py) * 2 * MAX_TILT).toFixed(2) + "deg",
                );
            });
        });

        card.addEventListener("pointerleave", function () {
            if (frame) {
                cancelAnimationFrame(frame);
                frame = 0;
            }
            card.style.removeProperty("--rx");
            card.style.removeProperty("--ry");
            card.style.removeProperty("--mx");
            card.style.removeProperty("--my");
        });
    }

    function init() {
        document.querySelectorAll(".theme-bundle").forEach(bind);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
