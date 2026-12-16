(() => {
    "use strict";

    function start({ interval = 4000, request, onData, onError }) {
        let timer = null;
        let stopped = false;
        let failures = 0;

        const schedule = (delay = interval) => {
            if (!stopped) timer = window.setTimeout(tick, delay);
        };
        const tick = async () => {
            if (document.hidden) {
                schedule(interval);
                return;
            }
            try {
                const result = await request();
                failures = 0;
                if (result !== undefined) onData(result);
                schedule(interval);
            } catch (error) {
                failures += 1;
                if (typeof onError === "function") onError(error);
                schedule(Math.min(interval * (2 ** failures), 30000));
            }
        };
        const onVisibility = () => { if (!document.hidden && !stopped) { window.clearTimeout(timer); tick(); } };
        document.addEventListener("visibilitychange", onVisibility);
        schedule();
        return () => { stopped = true; window.clearTimeout(timer); document.removeEventListener("visibilitychange", onVisibility); };
    }

    window.CafePoll = { start };
})();
