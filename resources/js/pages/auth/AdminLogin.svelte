<script module lang="ts">
    export const layout = {
        title: 'Admin Login',
        description: 'Masukkan email dan password administrator untuk masuk',
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import TurnstileWidget from '@/components/TurnstileWidget.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { toUrl } from '@/lib/utils';
    import { home, login } from '@/routes';
    import { store } from '@/routes/login';
    import { request } from '@/routes/password';

    let {
        status = '',
        canResetPassword,
        turnstileSiteKey = null,
    }: {
        status?: string;
        canResetPassword: boolean;
        turnstileSiteKey?: string | null;
    } = $props();

    let turnstileToken = $state('');
    let turnstileResetKey = $state(0);
</script>

<AppHead title="Admin Login" />

{#if status}
    <div class="mb-4 text-center text-sm font-medium text-green-600">
        {status}
    </div>
{/if}

<Form
    {...store.form()}
    resetOnSuccess={['password']}
    onError={() => {
        turnstileResetKey += 1;
    }}
    class="flex flex-col gap-6"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                />
                <InputError message={errors.email} />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    {#if canResetPassword}
                        <TextLink href={request()} class="text-sm">
                            Forgot your password?
                        </TextLink>
                    {/if}
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Password"
                />
                <InputError message={errors.password} />
            </div>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" />
                    <span>Remember me</span>
                </Label>
            </div>

            {#if turnstileSiteKey}
                <div class="grid gap-2">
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
                class="mt-2 w-full"
                disabled={processing || (Boolean(turnstileSiteKey) && !turnstileToken)}
                data-test="login-button"
            >
                {#if processing}<Spinner />{/if}
                Log in
            </Button>
        </div>

        <div class="space-y-3 text-center text-sm text-muted-foreground">
            <div>
                Bukan admin?
                <TextLink href={login()}>Masuk dengan Google</TextLink>
            </div>
            <div>
                <Link
                    href={toUrl(home())}
                    class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-md px-3 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Kembali ke Beranda
                </Link>
            </div>
        </div>
    {/snippet}
</Form>
