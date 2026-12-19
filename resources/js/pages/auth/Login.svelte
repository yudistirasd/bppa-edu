<script module lang="ts">
    export const layout = {
        title: 'Masuk sebagai Peserta',
        description: 'Masuk atau daftar menggunakan akun Google Anda',
    };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import GoogleAuthButton from '@/components/GoogleAuthButton.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { toUrl } from '@/lib/utils';
    import { home } from '@/routes';
    import { login as adminLogin } from '@/routes/admin';

    let {
        status = '',
    }: {
        status?: string;
    } = $props();
</script>

<AppHead title="Log in" />

{#if status}
    <div class="mb-4 text-center text-sm font-medium text-green-600">
        {status}
    </div>
{/if}

{#if page.props.errors?.email}
    <div class="mb-4 text-center text-sm font-medium text-destructive">
        {page.props.errors.email}
    </div>
{/if}

<div class="flex flex-col gap-6">
    <GoogleAuthButton label="Masuk / Daftar dengan Google" />

    <div class="space-y-3 text-center text-sm text-muted-foreground">
        <div>
            Anda administrator?
            <TextLink href={adminLogin()}>Login sebagai Admin</TextLink>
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
</div>
