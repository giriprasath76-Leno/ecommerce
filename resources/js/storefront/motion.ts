const preferenceKey = 'jewellery-reduce-motion';

function readPreference(): boolean {
    try {
        return localStorage.getItem(preferenceKey) === 'yes';
    } catch {
        return false;
    }
}

function savePreference(reduce: boolean) {
    try {
        localStorage.setItem(preferenceKey, reduce ? 'yes' : 'no');
    } catch {
        // The preference still works for this page when browser storage is unavailable.
    }
}

export function enhanceMotion(signal: AbortSignal) {
    const os = matchMedia('(prefers-reduced-motion: reduce)');
    const wide = matchMedia('(min-width: 1024px)');
    const controls = [...document.querySelectorAll<HTMLButtonElement>('[data-motion-toggle]')];
    const hasScenes = Boolean(document.querySelector('[data-motion-hero], [data-motion-reveal], [data-motion-story]'));
    let preference = readPreference();
    let revision = 0;
    let revert: (() => void) | undefined;

    const sync = async () => {
        const current = ++revision;
        revert?.();
        revert = undefined;
        const reduce = os.matches || preference;
        document.documentElement.dataset.motion = reduce ? 'reduced' : 'allowed';
        const replay = document.querySelector<HTMLButtonElement>('[data-motion-hero-replay]');
        const pause = document.querySelector<HTMLButtonElement>('[data-motion-hero-pause]');
        for (const button of controls) {
            button.hidden = false;
            button.setAttribute('aria-pressed', String(reduce));
            button.setAttribute('aria-disabled', String(os.matches));
        }

        if (reduce || !hasScenes) return;
        try {
            const [{ gsap }, { ScrollTrigger }] = await Promise.all([
                import('gsap'),
                import('gsap/ScrollTrigger'),
            ]);
            if (signal.aborted || current !== revision) return;
            gsap.registerPlugin(ScrollTrigger);

            let removeReplay: (() => void) | undefined;
            const context = gsap.context(() => {
                const hero = document.querySelector('[data-motion-hero]');
                const heroItems = hero?.querySelectorAll('[data-motion-hero-item]');
                const heroMedia = hero?.querySelector('[data-motion-hero-media]');
                const heroPieces = hero?.querySelectorAll('[data-motion-hero-piece]');
                if (heroItems?.length) {
                    gsap.timeline({ defaults: { ease: 'power2.out' } })
                        .from(heroItems, { opacity: 0.82, y: wide.matches ? 16 : 8, duration: 0.65, stagger: 0.09 });
                }
                if (hero && heroPieces?.length && replay && pause) {
                    let inView = false;
                    let paused = false;
                    const syncRotation = () => {
                        hero.toggleAttribute('data-hero-spinning', inView && !paused && hero.hasAttribute('data-hero-spin-ready'));
                        pause.textContent = paused ? 'Resume rotation' : 'Pause rotation';
                    };
                    const reveal = gsap.timeline({
                        paused: true,
                        defaults: { transformPerspective: 700, force3D: true },
                        onComplete: () => {
                            hero.setAttribute('data-hero-spin-ready', '');
                            syncRotation();
                        },
                    });
                    const angles = [-20, 18, -12, 22];
                    heroPieces.forEach((piece, index) => {
                        const tilt = angles[index % angles.length];
                        const start = index * 0.43;
                        reveal
                            .fromTo(piece, { scale: 0.83, rotationX: 32, rotationY: tilt }, {
                                x: tilt > 0 ? 6 : -6,
                                y: wide.matches ? -37 : -24,
                                scale: 1.12,
                                rotationX: -13,
                                rotationY: -tilt / 2,
                                duration: 0.62,
                                ease: 'power2.out',
                                immediateRender: false,
                            }, start)
                            .to(piece, {
                                x: 0, y: 0, scale: 1, rotationX: 0, rotationY: 0,
                                duration: 0.72, ease: 'power3.out',
                            }, start + 0.62);
                    });
                    const imagesReady = Promise.all([...heroPieces].map((piece) => (
                        piece instanceof HTMLImageElement ? piece.decode().catch(() => {}) : undefined
                    )));
                    const play = () => {
                        void imagesReady.then(() => {
                            if (signal.aborted || current !== revision || !inView) return;
                            hero.removeAttribute('data-hero-spin-ready');
                            syncRotation();
                            reveal.restart();
                        });
                    };
                    const trigger = ScrollTrigger.create({
                        trigger: hero,
                        start: 'top 85%',
                        end: () => {
                            const nextSection = hero.nextElementSibling;
                            const offset = nextSection ? parseFloat(getComputedStyle(nextSection).scrollMarginTop) || 0 : 0;
                            return `bottom ${offset + 1}px`;
                        },
                        onToggle: ({ isActive }) => {
                            inView = isActive;
                            syncRotation();
                            if (!isActive) reveal.pause();
                            else if (!hero.hasAttribute('data-hero-spin-ready')) play();
                        },
                    });
                    inView = trigger.isActive;
                    if (inView) play();
                    const togglePause = () => {
                        paused = !paused;
                        syncRotation();
                    };
                    replay.hidden = false;
                    pause.hidden = false;
                    replay.addEventListener('click', play);
                    pause.addEventListener('click', togglePause);
                    removeReplay = () => {
                        replay.removeEventListener('click', play);
                        pause.removeEventListener('click', togglePause);
                        replay.hidden = true;
                        pause.hidden = true;
                        pause.textContent = 'Pause rotation';
                        hero.removeAttribute('data-hero-spin-ready');
                        hero.removeAttribute('data-hero-spinning');
                    };
                }
                if (hero && heroMedia && wide.matches) {
                    gsap.fromTo(heroMedia, { scale: 1.02 }, {
                        scale: 1.09,
                        transformOrigin: '50% 45%',
                        ease: 'none',
                        scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: 0.5 },
                    });
                }

                for (const section of document.querySelectorAll('[data-motion-reveal]')) {
                    const items = [...section.querySelectorAll('[data-motion-item]')];
                    gsap.from(items.length ? items : section, {
                        opacity: 0.85, y: wide.matches ? 20 : 10, duration: 0.55, stagger: 0.07,
                        ease: 'power2.out',
                        scrollTrigger: { trigger: section, start: 'top 88%', once: true },
                    });
                }

                for (const story of document.querySelectorAll('[data-motion-story]')) {
                    const image = story.querySelector('[data-motion-story-image]');
                    if (image && wide.matches) {
                        gsap.fromTo(image, { scale: 1.06 }, {
                            scale: 1.16,
                            ease: 'none',
                            scrollTrigger: { trigger: story, start: 'top bottom', end: 'bottom top', scrub: 0.7 },
                        });
                    }
                    for (const chapter of story.querySelectorAll('[data-motion-story-chapter]')) {
                        gsap.from(chapter, {
                            opacity: 0.82, y: 12, duration: 0.5, ease: 'power2.out',
                            scrollTrigger: { trigger: chapter, start: 'top 82%', once: true },
                        });
                    }
                }
            });
            revert = () => {
                removeReplay?.();
                context.revert();
            };
            void document.fonts.ready.then(() => {
                if (!signal.aborted && current === revision) ScrollTrigger.refresh();
            });
        } catch {
            // The server-rendered layout remains usable if the motion bundle fails to load.
        }
    };

    for (const button of controls) {
        button.addEventListener('click', () => {
            if (os.matches) return;
            preference = !preference;
            savePreference(preference);
            void sync();
        }, { signal });
    }
    os.addEventListener('change', () => { void sync(); }, { signal });
    wide.addEventListener('change', () => { void sync(); }, { signal });
    signal.addEventListener('abort', () => revert?.(), { once: true });
    void sync();
}
