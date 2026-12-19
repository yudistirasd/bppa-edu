<script lang="ts">
    import { onMount } from 'svelte';
    import { themeState } from '@/lib/theme.svelte';

    interface TurnstileApi {
        render: (
            container: HTMLElement,
            options: {
                sitekey: string;
                theme?: 'light' | 'dark' | 'auto';
                callback?: (token: string) => void;
                'expired-callback'?: () => void;
                'error-callback'?: () => void;
            },
        ) => string;
        reset: (widgetId?: string) => void;
        remove: (widgetId?: string) => void;
    }

    type WindowWithTurnstile = Window & {
        turnstile?: TurnstileApi;
    };

    let {
        siteKey,
        token = $bindable(''),
        resetKey = 0,
    }: {
        siteKey: string;
        token?: string;
        resetKey?: number;
    } = $props();

    const theme = themeState();
    let containerEl: HTMLDivElement | undefined = $state();
    let widgetId: string | undefined = $state();

    function renderWidget(): void {
        const api = (window as WindowWithTurnstile).turnstile;
        if (!api || !containerEl || widgetId) {
            return;
        }

        const resolvedTheme =
            theme.resolvedAppearance() === 'dark' ? 'dark' : 'light';

        widgetId = api.render(containerEl, {
            sitekey: siteKey,
            theme: resolvedTheme,
            callback: (value: string) => {
                token = value;
            },
            'expired-callback': () => {
                token = '';
            },
            'error-callback': () => {
                token = '';
            },
        });
    }

    $effect(() => {
        if (resetKey > 0 && widgetId) {
            token = '';
            (window as WindowWithTurnstile).turnstile?.reset(widgetId);
        }
    });

    onMount(() => {
        const existingScript = document.querySelector<HTMLScriptElement>(
            'script[data-turnstile-script]',
        );

        if ((window as WindowWithTurnstile).turnstile) {
            renderWidget();
        } else if (existingScript) {
            existingScript.addEventListener('load', renderWidget, { once: true });
        } else {
            const script = document.createElement('script');
            script.src =
                'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
            script.async = true;
            script.defer = true;
            script.dataset.turnstileScript = 'true';
            script.addEventListener('load', renderWidget, { once: true });
            document.head.appendChild(script);
        }

        return () => {
            if (widgetId) {
                (window as WindowWithTurnstile).turnstile?.remove(widgetId);
                widgetId = undefined;
            }
        };
    });
</script>

<div class="flex flex-col items-center">
    <div bind:this={containerEl} class="min-h-16.25"></div>
</div>
