<script setup lang="ts">
import { computed } from 'vue';

export type AiUsage = {
    kind: 'requests' | 'credits';
    used: number;
    limit: number;
    remaining: number;
    resetsAt: string | null;
};

const props = defineProps<{
    usage: AiUsage;
}>();

const percentLeft = computed(() =>
    Math.min(
        100,
        Math.max(0, (props.usage.remaining / props.usage.limit) * 100),
    ),
);

const barColor = computed(() => {
    if (props.usage.remaining <= 0) {
        return 'bg-destructive';
    }

    return percentLeft.value < 20 ? 'bg-amber-500' : 'bg-primary';
});

const dollars = (amount: number) =>
    amount.toLocaleString('en-US', { style: 'currency', currency: 'USD' });

const label = computed(() => {
    if (props.usage.kind === 'requests') {
        return `${props.usage.remaining} of ${props.usage.limit} free AI requests left today`;
    }

    const resets = props.usage.resetsAt
        ? `, resets ${new Date(props.usage.resetsAt).toLocaleDateString()}`
        : '';

    return `${dollars(props.usage.remaining)} of ${dollars(props.usage.limit)} AI budget left${resets}`;
});
</script>

<template>
    <div class="grid gap-1">
        <div
            role="progressbar"
            :aria-valuenow="usage.remaining"
            aria-valuemin="0"
            :aria-valuemax="usage.limit"
            :aria-valuetext="label"
            class="h-2 w-full overflow-hidden rounded-full bg-primary/10"
        >
            <div
                class="h-full rounded-full transition-all"
                :class="barColor"
                :style="{ width: `${percentLeft}%` }"
            />
        </div>
        <p class="text-xs text-muted-foreground">{{ label }}</p>
    </div>
</template>
