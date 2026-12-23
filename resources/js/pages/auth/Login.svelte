<script module lang="ts">
    export const layout = {
        title: 'Masuk ke Akun',
        description: 'Silakan masuk untuk melanjutkan ke akun Anda.',
        panelTitle: 'Portal Belajar & Pendaftaran',
        panelDescription:
            'Akses jadwal gelombang, berkas pendaftaran, dan informasi kelas dalam satu tempat.',
        accentMode: 'participant' as const,
    };
</script>

<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import GoogleAuthButton from '@/components/GoogleAuthButton.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TurnstileWidget from '@/components/TurnstileWidget.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { toUrl } from '@/lib/utils';
    import { home } from '@/routes';
    import { store } from '@/routes/login';

    let {
        status = '',
        turnstileSiteKey = null,
    }: {
        status?: string;
        turnstileSiteKey?: string | null;
    } = $props();

    let turnstileToken = $state('');
    let turnstileResetKey = $state(0);

    const appName = $derived(String(page.props.name || 'BBP Academy'));
</script>

<svelte:head>
    <title>Masuk - {appName}</title>
</svelte:head>

<div class="space-y-3">
    {#if status}
        <div
            role="status"
            class="rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200"
        >
            {status}
        </div>
    {/if}

    <div>
        <GoogleAuthButton label="Masuk / Daftar dengan Google" />
    </div>

    <div class="relative">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <span class="w-full border-t border-(--bbp-border)"></span>
        </div>
        <div class="relative flex justify-center text-xs">
            <span class="bg-(--bbp-bg) px-2.5 text-(--bbp-muted)">
                atau masuk dengan email
            </span>
        </div>
    </div>

    <div
        class="rounded-xl border border-(--bbp-border) bg-(--bbp-surface) p-4"
    >
        <Form
            {...store.form()}
            resetOnSuccess={['password']}
            onError={() => {
                turnstileResetKey += 1;
            }}
            class="flex flex-col gap-3"
        >
            {#snippet children({ errors, processing })}
                <div class="grid gap-3">
                    <div class="grid gap-1">
                        <Label
                            for="email"
                            class="text-xs font-medium text-(--bbp-text)"
                        >
                            Alamat Email
                        </Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autocomplete="email"
                            placeholder="nama@email.com"
                            class="h-10 border-(--bbp-border) bg-(--bbp-bg) focus-visible:border-(--bbp-blue) focus-visible:ring-(--bbp-blue)/30"
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div class="grid gap-1">
                        <Label
                            for="password"
                            class="text-xs font-medium text-(--bbp-text)"
                        >
                            Password
                        </Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="h-10 border-(--bbp-border) bg-(--bbp-bg) focus-visible:border-(--bbp-blue) focus-visible:ring-(--bbp-blue)/30"
                        />
                        <InputError message={errors.password} />
                    </div>

                    <Label
                        for="remember"
                        class="flex w-fit cursor-pointer items-center gap-2 text-xs font-normal text-(--bbp-muted)"
                    >
                        <Checkbox id="remember" name="remember" />
                        <span>Ingat sesi saya</span>
                    </Label>

                    {#if turnstileSiteKey}
                        <div class="grid gap-1">
                            <TurnstileWidget
                                siteKey={turnstileSiteKey}
                                bind:token={turnstileToken}
                                resetKey={turnstileResetKey}
                            />
                            <input
                                type="hidden"
                                name="cf-turnstile-response"
                                value={turnstileToken}
                            />
                            <InputError message={errors.turnstile} />
                        </div>
                    {/if}

                    <Button
                        type="submit"
                        class="h-10 w-full bg-[#0B3D91] font-semibold text-white hover:bg-[#082E70] focus-visible:ring-(--bbp-blue)"
                        disabled={processing ||
                            (Boolean(turnstileSiteKey) && !turnstileToken)}
                        data-test="login-button"
                    >
                        {#if processing}<Spinner />{/if}
                        Masuk
                    </Button>
                </div>
            {/snippet}
        </Form>
    </div>

    <div class="flex justify-center">
        <Link
            href={toUrl(home())}
            class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-md px-3 text-xs font-medium text-(--bbp-muted) transition-colors hover:bg-(--bbp-surface) hover:text-(--bbp-navy) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--bbp-blue)"
        >
            <ArrowLeft class="size-3.5" aria-hidden="true" />
            Kembali ke Beranda
        </Link>
    </div>
</div>
