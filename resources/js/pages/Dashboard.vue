<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check, Copy } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

defineProps<{
    handoutCount: number;
    starshipCount: number;
    paddUrl: string;
    paddQrCode: string;
}>();

const { copy, copied } = useClipboard({ legacy: true });
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col items-start gap-4 p-4">
        <div class="grid w-full max-w-xl gap-4 sm:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Handouts</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-3xl font-semibold">{{ handoutCount }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Starships</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-3xl font-semibold">{{ starshipCount }}</p>
                </CardContent>
            </Card>
        </div>

        <Button size="lg" as-child>
            <a :href="paddUrl" target="_blank" rel="noopener noreferrer">
                Start PADD
            </a>
        </Button>

        <div class="grid w-full max-w-xl gap-2">
            <Label for="padd-url">Link for player devices</Label>
            <div class="flex gap-2">
                <Input
                    id="padd-url"
                    :model-value="paddUrl"
                    readonly
                    aria-describedby="padd-url-hint"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :aria-label="copied ? 'Link copied' : 'Copy link'"
                    @click="copy(paddUrl)"
                >
                    <Check v-if="copied" />
                    <Copy v-else />
                </Button>
            </div>
            <p id="padd-url-hint" class="text-sm text-muted-foreground">
                The link works without login. Anyone who knows it can see the
                handout shown on the PADD.
            </p>
            <img
                :src="paddQrCode"
                alt="QR code with the link for player devices"
                width="256"
                height="256"
                class="rounded-lg border bg-white"
            />
        </div>
    </div>
</template>
