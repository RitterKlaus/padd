<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Starship } from '@/types';

defineProps<{
    starship?: Starship;
    errors: Partial<Record<string, string>>;
}>();

const stats = [
    { name: 'scale', label: 'Scale', min: 1, max: 10 },
    { name: 'power', label: 'Power', min: 0, max: 50 },
    { name: 'shields', label: 'Shields', min: 0, max: 30 },
] as const;
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input
                id="name"
                name="name"
                :default-value="starship?.name"
                required
                maxlength="255"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="space_frame">Space frame</Label>
            <Input
                id="space_frame"
                name="space_frame"
                :default-value="starship?.space_frame"
                required
                maxlength="255"
            />
            <InputError :message="errors.space_frame" />
        </div>

        <div class="grid gap-6 sm:grid-cols-3">
            <div v-for="stat in stats" :key="stat.name" class="grid gap-2">
                <Label :for="stat.name">{{ stat.label }}</Label>
                <Input
                    :id="stat.name"
                    :name="stat.name"
                    type="number"
                    inputmode="numeric"
                    :default-value="starship?.[stat.name]"
                    required
                    :min="stat.min"
                    :max="stat.max"
                    step="1"
                />
                <InputError :message="errors[stat.name]" />
            </div>
        </div>
    </div>
</template>
