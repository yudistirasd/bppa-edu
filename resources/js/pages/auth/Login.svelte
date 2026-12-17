<script module lang="ts">
    export const layout = {
        title: 'Masuk sebagai Peserta',
        description: 'Masuk atau daftar menggunakan akun Google Anda',
    };
</script>

<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import GoogleAuthButton from '@/components/GoogleAuthButton.svelte';
    import TextLink from '@/components/TextLink.svelte';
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

    <div class="text-center text-sm text-muted-foreground">
        Anda administrator?
        <TextLink href={adminLogin()}>Login sebagai Admin</TextLink>
    </div>
</div>
