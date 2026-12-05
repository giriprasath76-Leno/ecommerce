# Phase 3 local performance

Measured the compiled homepage through Apache in Docker Desktop on the Windows development machine. The Vite server was stopped. The browser was Chromium 149.0.7827.55 from Playwright, using a 390×844 viewport, DPR 2, 4× CPU slowdown, 150 ms added latency, 1.6 Mbps down and 0.75 Mbps up. Each run used a new browser context and disabled cache.

| Run | LCP | CLS | Longest observed menu interaction | Transfer bytes |
|---|---:|---:|---:|---:|
| 1 | 700 ms | 0.0017 | 24 ms | 418,675 |
| 2 | 712 ms | 0.0017 | 24 ms | 418,675 |
| 3 | 744 ms | 0.0017 | 16 ms | 418,675 |

The observed LCP and CLS are within the baseline targets in this local profile. The transfer sample is within the 1.5 MB budget and includes resources loaded up to the sampled menu action. The interaction values are Event Timing samples, and field INP and field Core Web Vitals remain pending. Production values require retailer content, GoDaddy staging and real-user data.

Priority WebP hero, responsive crops, reserved image dimensions, deferred below-fold media, Latin-only WOFF2 artifacts, and preference-aware animation chunks reduce render and transfer cost. The production CSS and JS are served with the existing Apache/PHP image. Raw measurements are in artifacts/phase-03/performance/mobile-lab.json. The Docker command and reproduction script are in Phase-03-Completion-Report.md.

